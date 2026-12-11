<?php

namespace App\Livewire\Akun;

use App\Enums\Izin;
use App\Enums\Peran;
use App\Models\User;
use App\Services\AkunOtomatis;
use App\Support\KartuAkun;
use App\Support\SandiReset;
use Illuminate\Validation\Rule;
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

    public ?int $editId = null;

    public bool $form = false;

    public string $name = '';

    public string $username = '';

    public string $email = '';

    public string $phone = '';

    public bool $is_active = true;

    /** @var list<string> */
    public array $roles = [];

    /** Sandi sementara yang baru dibuat; tampil sekali. */
    public ?string $sandiBaru = null;

    public ?string $sandiUntuk = null;

    public function updating($field): void
    {
        if (in_array($field, ['cari', 'peran'], true)) {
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

    public function baru(): void
    {
        $this->reset(['editId', 'name', 'username', 'email', 'phone', 'roles', 'sandiBaru']);
        $this->is_active = true;
        $this->form = true;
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
        $this->form = true;
    }

    public function simpan(): void
    {
        $data = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:40', 'regex:/^[A-Za-z0-9._-]+$/', Rule::unique('users')->ignore($this->editId)],
            'email' => ['nullable', 'email', 'max:255', Rule::unique('users')->ignore($this->editId)],
            'phone' => ['nullable', 'string', 'max:20'],
            'is_active' => ['boolean'],
            'roles' => ['required', 'array', 'min:1'],
            'roles.*' => [Rule::in(array_keys($this->peranTersedia()))],
        ], [], ['username' => 'NIM/NIP', 'roles' => 'peran']);

        if ($this->editId) {
            $u = User::query()->findOrFail($this->editId);
            $this->pastikanBolehUbah($u);
            if ($u->id === auth()->id() && ! $data['is_active']) {
                $this->addError('is_active', 'Anda tidak bisa menonaktifkan akun sendiri.');

                return;
            }
            $u->update(collect($data)->except('roles')->all() + ['email' => $data['email'] ?: null]);
            // Pertahankan peran admin bila pengubah bukan admin.
            $roles = $data['roles'];
            if (! $this->bolehKelolaAdmin() && $u->hasRole(Peran::Admin->value)) {
                $roles[] = Peran::Admin->value;
            }
            $u->syncRoles($roles);
            session()->flash('status', "Akun {$u->name} diperbarui.");
        } else {
            $sandi = $this->sandiAcak();
            $data['email'] = $data['email'] ?: null;
            $u = User::query()->create(collect($data)->except('roles')->all() + [
                'password' => $sandi,
                'must_change_password' => true,
            ]);
            $u->syncRoles($data['roles']);
            app(AkunOtomatis::class)->antrekanUndangan($u);
            $this->sandiBaru = $sandi;
            $this->sandiUntuk = $u->username;
            KartuAkun::tambah($u->username, $sandi, $u->name, $u->getRoleNames()->map(fn ($r) => Peran::from($r)->label())->join(', '));
            session()->flash('status', "Akun {$u->name} dibuat.");
        }

        $this->form = false;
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
            ->orderBy('name')->paginate(25);

        $belum = AkunOtomatis::belumAktif()->whereDoesntHave('roles', fn ($r) => $r->where('name', Peran::Admin->value));

        return view('livewire.akun.index', ['users' => $users, 'aktivasi' => [
            'belum' => (clone $belum)->count(),
            'email' => (clone $belum)->whereNotNull('email')->where('email', '!=', '')->whereNull('undangan_antri_at')->count(),
            'tanpaEmail' => (clone $belum)->where(fn ($w) => $w->whereNull('email')->orWhere('email', ''))->when($this->peran, fn ($w) => $w->role($this->peran))->count(),
            'antre' => User::query()->whereNotNull('undangan_antri_at')->count(),
            'kartu' => KartuAkun::jumlah(),
        ]]);
    }
}
