<?php

namespace App\Livewire\Akun;

use App\Enums\Izin;
use App\Enums\Peran;
use App\Models\Dosen;
use App\Models\LogSistem;
use App\Models\Mahasiswa;
use App\Models\User;
use App\Services\AkunOtomatis;
use App\Support\AkunTerdata;
use App\Support\FormatData;
use App\Support\KartuAkun;
use App\Support\SandiReset;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Title('Akun pengguna')]
class Index extends Component
{
    use WithPagination;

    #[Url(as: 'q')]
    public string $cari = '';

    #[Url]
    public string $peran = '';

    /** Saring akun berperan Mahasiswa/Dosen yang belum punya data master. */
    #[Url(as: 'terdata')]
    public bool $belumTerdata = false;

    public ?int $editId = null;

    public bool $form = false;

    public string $name = '';

    public string $username = '';

    public string $email = '';

    public string $phone = '';

    public bool $is_active = true;

    /** @var list<string> */
    public array $roles = [];

    // Data master mahasiswa (peran Mahasiswa): NPM = username.
    public ?int $mAngkatan = null;

    public ?int $mPa = null;

    public string $mLahir = '';

    // Data master dosen (peran Dosen).
    public string $dNip = '';

    public string $dNidn = '';

    public string $dGelarDepan = '';

    public string $dGelarBelakang = '';

    public bool $dHomebase = true;

    public string $dInstansi = '';

    public string $dJabatan = '';

    public string $dPendidikan = '';

    /** Sandi sementara yang baru dibuat; tampil sekali. */
    public ?string $sandiBaru = null;

    public ?string $sandiUntuk = null;

    public function updating($field): void
    {
        if (in_array($field, ['cari', 'peran', 'belumTerdata'], true)) {
            $this->resetPage();
        }
    }

    protected function bolehKelolaAdmin(): bool
    {
        return auth()->user()->can(Izin::KelolaAkunAdmin->value);
    }

    /** Peran yang boleh diberikan oleh pengguna saat ini. */
    public function peranTersedia(): array
    {
        $opsi = Peran::options();
        if (! $this->bolehKelolaAdmin()) {
            unset($opsi[Peran::Admin->value]);
        }

        return $opsi;
    }

    public const ISIAN_MASTER = ['mAngkatan', 'mPa', 'mLahir', 'dNip', 'dNidn', 'dGelarDepan', 'dGelarBelakang', 'dHomebase', 'dInstansi', 'dJabatan', 'dPendidikan'];

    public function baru(): void
    {
        $this->reset(['editId', 'name', 'username', 'email', 'phone', 'roles', 'sandiBaru', ...self::ISIAN_MASTER]);
        $this->resetValidation();
        $this->is_active = true;
        $this->form = true;
    }

    /** Angkatan (dari NPM) dan NIP (dari username angka) terisi otomatis selama belum diisi. */
    public function updatedUsername(): void
    {
        if (in_array(Peran::Mahasiswa->value, $this->roles, true) && ! $this->mAngkatan) {
            $this->mAngkatan = FormatData::angkatan(FormatData::npm($this->username));
        }
        if (in_array(Peran::Dosen->value, $this->roles, true) && $this->dNip === '' && $this->dNidn === '' && ctype_digit($this->username)) {
            $this->dNip = $this->username;
        }
    }

    public function updatedRoles(): void
    {
        $this->updatedUsername();
    }

    /** Dosen aktif homebase untuk pilihan Dosen PA. */
    public function dosenPa()
    {
        return Dosen::query()->aktif()->homebase()->orderBy('nama')->get(['id', 'nama', 'gelar_depan', 'gelar_belakang']);
    }

    public function edit(int $id): void
    {
        $u = User::query()->findOrFail($id);
        $this->pastikanBolehUbah($u);
        $this->editId = $u->id;
        $this->name = $u->name;
        $this->username = $u->username;
        $this->email = $u->email;
        $this->phone = (string) $u->phone;
        $this->is_active = $u->is_active;
        $this->roles = $u->getRoleNames()->all();
        $this->sandiBaru = null;
        $this->reset(self::ISIAN_MASTER);
        $this->resetValidation();
        if ($m = $u->mahasiswa) {
            $this->name = $m->nama;
            $this->mAngkatan = $m->angkatan;
            $this->mPa = $m->dosen_pa_id;
            $this->mLahir = (string) $m->tgl_lahir?->format('Y-m-d');
        }
        if ($d = $u->dosen) {
            $this->name = $d->nama;
            $this->dNip = (string) $d->nip;
            $this->dNidn = (string) $d->nidn;
            $this->dGelarDepan = (string) $d->gelar_depan;
            $this->dGelarBelakang = (string) $d->gelar_belakang;
            $this->dHomebase = (bool) $d->homebase;
            $this->dInstansi = (string) $d->instansi;
            $this->dJabatan = (string) $d->jabatan;
            $this->dPendidikan = (string) $d->pendidikan;
        }
        $this->updatedRoles();
        $this->form = true;
    }

    /** Buka formulir akun belum terdata langsung di bagian data master. */
    public function lengkapi(int $id): void
    {
        $this->edit($id);
        $this->js("setTimeout(() => document.getElementById('data-master')?.scrollIntoView({behavior: 'smooth', block: 'center'}), 80)");
    }

    public function simpan(): void
    {
        $mhs = in_array(Peran::Mahasiswa->value, $this->roles, true);
        $dsn = in_array(Peran::Dosen->value, $this->roles, true);
        if ($mhs) {
            $this->username = FormatData::npm($this->username);
        }

        $data = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:40', 'regex:/^[A-Za-z0-9._-]+$/', Rule::unique('users')->ignore($this->editId)],
            'email' => ['nullable', 'email', 'max:255', Rule::unique('users')->ignore($this->editId)],
            'phone' => ['nullable', 'string', 'max:20'],
            'is_active' => ['boolean'],
            'roles' => ['required', 'array', 'min:1'],
            'roles.*' => [Rule::in(array_keys($this->peranTersedia()))],
        ] + ($mhs ? [
            'username' => ['required', 'string', 'max:20', 'regex:/^[A-Za-z0-9]+$/', Rule::unique('users')->ignore($this->editId)],
            'mAngkatan' => ['required', 'integer', 'between:2000,2100'],
            'mPa' => ['nullable', 'exists:dosen,id'],
            'mLahir' => ['nullable', 'date', 'before:today'],
        ] : []) + ($dsn ? [
            'dNip' => ['nullable', 'string', 'max:30', 'regex:/^[0-9A-Za-z]+$/', Rule::requiredIf($this->dHomebase || $this->dNidn === '')],
            'dNidn' => ['nullable', 'string', 'max:20'],
            'dGelarDepan' => ['nullable', 'string', 'max:30'],
            'dGelarBelakang' => ['nullable', 'string', 'max:60'],
            'dHomebase' => ['boolean'],
            'dInstansi' => ['nullable', 'string', 'max:255', Rule::requiredIf(! $this->dHomebase)],
            'dJabatan' => ['nullable', Rule::in(array_keys(config('simtama.jabatan')))],
            'dPendidikan' => ['nullable', Rule::in(array_keys(config('simtama.pendidikan')))],
        ] : []), [], [
            'username' => $mhs ? 'NPM' : 'NIM/NIP', 'roles' => 'peran', 'mAngkatan' => 'angkatan', 'mPa' => 'dosen PA', 'mLahir' => 'tanggal lahir',
            'dNip' => 'NIP', 'dNidn' => 'NIDN', 'dInstansi' => 'instansi', 'dJabatan' => 'jabatan', 'dPendidikan' => 'pendidikan',
        ]);
        $akun = collect($data)->only(['name', 'username', 'email', 'phone', 'is_active'])->all();
        $akun['email'] = $akun['email'] ?: null;

        $u = $this->editId ? User::query()->findOrFail($this->editId) : null;
        if ($u) {
            $this->pastikanBolehUbah($u);
            if ($u->id === auth()->id() && ! $data['is_active']) {
                $this->addError('is_active', 'Anda tidak bisa menonaktifkan akun sendiri.');

                return;
            }
        }

        // Cari baris master yang akan dipakai: milik akun ini, atau baris tanpa akun dengan NPM/NIP sama.
        $barisMhs = $mhs ? $this->barisMahasiswa($u, $data['username']) : null;
        $barisDosen = $dsn ? $this->barisDosen($u) : null;

        $sandi = null;
        DB::transaction(function () use (&$u, &$sandi, $data, $akun, $mhs, $dsn, $barisMhs, $barisDosen) {
            if ($u) {
                $u->update($akun);
                // Pertahankan peran admin bila pengubah bukan admin.
                $roles = $data['roles'];
                if (! $this->bolehKelolaAdmin() && $u->hasRole(Peran::Admin->value)) {
                    $roles[] = Peran::Admin->value;
                }
                $u->syncRoles($roles);
            } else {
                $sandi = $this->sandiAcak();
                $u = User::query()->create($akun + ['password' => $sandi, 'must_change_password' => true]);
                $u->syncRoles($data['roles']);
            }

            if ($mhs) {
                $baru = ! $barisMhs || ! $barisMhs->user_id;
                $m = $barisMhs ?? new Mahasiswa(['status' => 'aktif', 'sks_lulus' => 0]);
                $m->fill([
                    'user_id' => $u->id, 'nim' => $data['username'], 'nama' => FormatData::nama($data['name']), 'angkatan' => $data['mAngkatan'],
                    'dosen_pa_id' => $data['mPa'] ?: null, 'tgl_lahir' => $data['mLahir'] ?: null,
                    'email' => $akun['email'] ?? $m->email, 'phone' => $akun['phone'] ?: $m->phone,
                ])->save();
                $u->update(['name' => $m->nama]);
                if ($baru) {
                    LogSistem::catat('akun', 'tautkan_master', "Akun {$u->username} ditautkan ke data mahasiswa {$m->nim}", $u, [], ['mahasiswa_id' => $m->id]);
                }
            }
            if ($dsn) {
                $baru = ! $barisDosen || ! $barisDosen->user_id;
                $d = $barisDosen ?? new Dosen(['aktif' => true]);
                $d->fill([
                    'user_id' => $u->id, 'nama' => $data['name'], 'nip' => $data['dNip'] ?: null, 'nidn' => $data['dNidn'] ?: null,
                    'gelar_depan' => $data['dGelarDepan'] ?: null, 'gelar_belakang' => $data['dGelarBelakang'] ?: null,
                    'homebase' => $data['dHomebase'], 'instansi' => $data['dHomebase'] ? null : ($data['dInstansi'] ?: null),
                    'jabatan' => $data['dJabatan'] ?: null, 'pendidikan' => $data['dPendidikan'] ?: null,
                    'email' => $akun['email'] ?? $d->email, 'phone' => $akun['phone'] ?: $d->phone,
                ])->save();
                $u->update(['name' => $d->nama_lengkap]);
                if ($baru) {
                    LogSistem::catat('akun', 'tautkan_master', "Akun {$u->username} ditautkan ke data dosen {$d->nama_lengkap}", $u, [], ['dosen_id' => $d->id]);
                }
            }
        });

        if ($sandi) {
            app(AkunOtomatis::class)->antrekanUndangan($u);
            $this->sandiBaru = $sandi;
            $this->sandiUntuk = $u->username;
            KartuAkun::tambah($u->username, $sandi, $u->name, $u->getRoleNames()->map(fn ($r) => Peran::from($r)->label())->join(', '));
            session()->flash('status', "Akun {$u->name} dibuat.");
        } else {
            session()->flash('status', "Akun {$u->name} diperbarui.");
        }

        $this->form = false;
    }

    /** Baris mahasiswa untuk akun ini; NPM yang sudah tertaut ke akun lain ditolak. */
    protected function barisMahasiswa(?User $u, string $npm): ?Mahasiswa
    {
        $milik = $u?->mahasiswa;
        $sama = Mahasiswa::query()->where('nim', $npm)->first();
        if ($sama && $sama->id !== $milik?->id) {
            if ($sama->user_id && $sama->user_id !== $u?->id) {
                throw ValidationException::withMessages(['username' => "NPM {$npm} sudah dipakai akun ".($sama->user?->name ?? 'lain').'.']);
            }
            if ($milik) {
                throw ValidationException::withMessages(['username' => "NPM {$npm} sudah ada di data mahasiswa lain ({$sama->nama})."]);
            }

            return $sama; // data master tanpa akun → ditautkan
        }

        return $milik;
    }

    /** Baris dosen untuk akun ini; NIP/NIDN yang sudah tertaut ke akun lain ditolak. */
    protected function barisDosen(?User $u): ?Dosen
    {
        $milik = $u?->dosen;
        foreach (['nip' => $this->dNip, 'nidn' => $this->dNidn] as $kolom => $nilai) {
            if ($nilai === '') {
                continue;
            }
            $sama = Dosen::query()->where($kolom, $nilai)->first();
            if (! $sama || $sama->id === $milik?->id) {
                continue;
            }
            $isian = $kolom === 'nip' ? 'dNip' : 'dNidn';
            $label = strtoupper($kolom);
            if ($sama->user_id && $sama->user_id !== $u?->id) {
                throw ValidationException::withMessages([$isian => "{$label} {$nilai} sudah dipakai akun ".($sama->user?->name ?? 'lain').'.']);
            }
            if ($milik) {
                throw ValidationException::withMessages([$isian => "{$label} {$nilai} sudah ada di data dosen lain ({$sama->nama_lengkap})."]);
            }

            return $sama;
        }

        return $milik;
    }

    public function resetSandi(int $id): void
    {
        $u = User::query()->findOrFail($id);
        $this->pastikanBolehUbah($u);
        $r = SandiReset::terapkan($u);
        $tampil = $r['lahir'] ? SandiReset::KETERANGAN : $r['sandi'];
        $this->sandiBaru = $tampil;
        $this->sandiUntuk = $u->username;
        KartuAkun::tambah($u->username, $tampil, $u->name, $u->getRoleNames()->map(fn ($r) => Peran::from($r)->label())->join(', '));
        session()->flash('status', $r['lahir']
            ? "Sandi {$u->name} direset ke tanggal lahir (ddmmyyyy), segera ganti setelah login."
            : "Tanggal lahir {$u->name} belum tercatat, sandi direset ke kode acak di atas. Lengkapi tanggal lahir di data master agar reset berikutnya memakai tanggal lahir.");
    }

    public function toggleAktif(int $id): void
    {
        $u = User::query()->findOrFail($id);
        $this->pastikanBolehUbah($u);
        abort_if($u->id === auth()->id(), 422, 'Tidak bisa menonaktifkan akun sendiri.');
        $u->update(['is_active' => ! $u->is_active]);
    }

    /** Antrekan email undangan untuk semua akun ber-email yang belum pernah masuk. */
    public function undangMassal(AkunOtomatis $akun): void
    {
        $n = $akun->undangMassal();
        session()->flash('status', $n ? "{$n} undangan masuk antrean, dikirim bertahap maks ".pengaturan('email.undangan_per_jam').' email/jam.' : 'Tidak ada akun ber-email yang perlu diundang.');
    }

    /**
     * Akun belum pernah masuk tanpa email (bisa disaring peran): buat sandi sementara baru
     * lalu buka halaman kartu akun untuk dicetak / diunduh CSV.
     */
    public function sandiMassal()
    {
        $q = AkunOtomatis::belumAktif()->where(fn ($w) => $w->whereNull('email')->orWhere('email', ''))
            ->whereDoesntHave('roles', fn ($r) => $r->where('name', Peran::Admin->value))
            ->when($this->peran, fn ($w) => $w->role($this->peran));
        $n = 0;
        $q->orderBy('username')->each(function (User $u) use (&$n) {
            $r = SandiReset::terapkan($u);
            KartuAkun::tambah($u->username, $r['lahir'] ? SandiReset::KETERANGAN : $r['sandi'], $u->name, $u->getRoleNames()->map(fn ($r) => Peran::from($r)->label())->join(', '));
            $n++;
        });
        if (! $n) {
            session()->flash('status', 'Tidak ada akun tanpa email yang belum pernah masuk.');

            return null;
        }

        return $this->redirectRoute('akun.kartu');
    }

    protected function pastikanBolehUbah(User $u): void
    {
        abort_if($u->hasRole(Peran::Admin->value) && ! $this->bolehKelolaAdmin(), 403, 'Hanya admin yang dapat mengubah akun admin.');
    }

    protected function sandiAcak(): string
    {
        return SandiReset::acak();
    }

    public function render()
    {
        $users = User::query()->with('roles', 'foto:id,uuid')
            ->when($this->cari, fn ($q) => $q->where(fn ($w) => $w
                ->where('name', 'like', "%{$this->cari}%")
                ->orWhere('username', 'like', "%{$this->cari}%")
                ->orWhere('email', 'like', "%{$this->cari}%")))
            ->when($this->peran, fn ($q) => $q->role($this->peran))
            ->when($this->belumTerdata, fn ($q) => AkunTerdata::saring($q))
            ->withExists(['mahasiswa', 'dosen'])
            ->orderBy('name')->paginate(25);

        $belum = AkunOtomatis::belumAktif()->whereDoesntHave('roles', fn ($r) => $r->where('name', Peran::Admin->value));

        return view('livewire.akun.index', ['users' => $users, 'jumlahBelumTerdata' => AkunTerdata::jumlah(), 'aktivasi' => [
            'belum' => (clone $belum)->count(),
            'email' => (clone $belum)->whereNotNull('email')->where('email', '!=', '')->whereNull('undangan_antri_at')->count(),
            'tanpaEmail' => (clone $belum)->where(fn ($w) => $w->whereNull('email')->orWhere('email', ''))->when($this->peran, fn ($w) => $w->role($this->peran))->count(),
            'antre' => User::query()->whereNotNull('undangan_antri_at')->count(),
            'kartu' => KartuAkun::jumlah(),
        ]]);
    }
}
