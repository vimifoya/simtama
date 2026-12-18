<?php

namespace App\Livewire\Master;

use App\Enums\Izin;
use App\Enums\Peran;
use App\Models\Dosen;
use App\Services\AkunOtomatis;
use App\Support\BacaCsv;
use App\Support\KartuAkun;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Title('Data dosen')]
class DosenIndex extends Component
{
    use WithFileUploads;

    #[Url(as: 'q')]
    public string $cari = '';

    #[Url]
    public string $jenis = '';

    public bool $form = false;

    public ?int $editId = null;

    public string $nip = '';

    public string $nidn = '';

    public string $nama = '';

    public string $gelar_depan = '';

    public string $gelar_belakang = '';

    public bool $homebase = true;

    public string $instansi = '';

    public string $kbk = '';

    public string $jabatan = '';

    public string $pendidikan = '';

    public string $email = '';

    public string $phone = '';

    public bool $aktif = true;

    public bool $buatAkun = true;

    public $csv;

    public ?array $hasilImpor = null;

    public array $sandiBaru = [];

    protected function bolehKelola(): bool
    {
        return auth()->user()->can(Izin::KelolaMaster->value);
    }

    public function baru(): void
    {
        abort_unless($this->bolehKelola(), 403);
        $this->reset(['editId', 'nip', 'nidn', 'nama', 'gelar_depan', 'gelar_belakang', 'instansi', 'kbk', 'jabatan', 'pendidikan', 'email', 'phone']);
        $this->homebase = $this->aktif = $this->buatAkun = true;
        $this->form = true;
    }

    public function edit(int $id): void
    {
        abort_unless($this->bolehKelola(), 403);
        $d = Dosen::query()->findOrFail($id);
        $this->editId = $d->id;
        foreach (['nip', 'nidn', 'nama', 'gelar_depan', 'gelar_belakang', 'instansi', 'kbk', 'jabatan', 'pendidikan', 'email', 'phone'] as $f) {
            $this->{$f} = (string) $d->{$f};
        }
        $this->homebase = $d->homebase;
        $this->aktif = $d->aktif;
        $this->buatAkun = ! $d->user_id;
        $this->form = true;
    }

    public function simpan(AkunOtomatis $akun): void
    {
        abort_unless($this->bolehKelola(), 403);
        $d = $this->validate([
            'nip' => ['nullable', 'string', 'max:30', 'regex:/^[0-9A-Za-z]+$/', Rule::unique('dosen', 'nip')->ignore($this->editId), Rule::requiredIf($this->homebase)],
            'nidn' => ['nullable', 'string', 'max:20', Rule::unique('dosen', 'nidn')->ignore($this->editId)],
            'nama' => ['required', 'string', 'max:255'],
            'gelar_depan' => ['nullable', 'string', 'max:30'],
            'gelar_belakang' => ['nullable', 'string', 'max:60'],
            'homebase' => ['boolean'],
            'instansi' => ['nullable', 'string', 'max:255', Rule::requiredIf(! $this->homebase)],
            'kbk' => ['nullable', 'string', 'max:255'],
            'jabatan' => ['nullable', Rule::in(array_keys(config('simtama.jabatan')))],
            'pendidikan' => ['nullable', Rule::in(array_keys(config('simtama.pendidikan')))],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:20'],
            'aktif' => ['boolean'],
        ], [], ['nip' => 'NIP', 'nidn' => 'NIDN', 'kbk' => 'KBK', 'jabatan' => 'jabatan akademik']);

        $d = array_map(fn ($v) => $v === '' ? null : $v, $d);

        DB::transaction(function () use ($d, $akun) {
            $dosen = Dosen::query()->updateOrCreate(['id' => $this->editId], $d);
            $login = $dosen->nip ?: $dosen->nidn;
            if ($this->buatAkun && ! $dosen->user_id && $login) {
                [$user, $sandi] = $akun->pastikan($login, $dosen->nama_lengkap, $dosen->email, Peran::Dosen);
                $dosen->update(['user_id' => $user->id]);
                if ($sandi) {
                    $this->sandiBaru[] = [$login, $sandi];
                    KartuAkun::tambah($login, $sandi, $dosen->nama_lengkap, 'Dosen');
                }
            }
            $dosen->user?->update(['name' => $dosen->nama_lengkap, 'is_active' => $dosen->aktif]);
        });

        session()->flash('status', 'Data dosen disimpan.');
        $this->form = false;
    }

    /** Kolom CSV: nip, nidn, nama, gelar_depan, gelar_belakang, homebase (1/0), instansi, kbk, jabatan, pendidikan, email, hp */
    public function impor(AkunOtomatis $akun): void
    {
        abort_unless($this->bolehKelola(), 403);
        $this->validate(['csv' => ['required', 'file', 'mimes:csv,txt', 'max:2048']]);
        $hasil = ['dibuat' => 0, 'diperbarui' => 0, 'galat' => []];

        foreach (BacaCsv::baca($this->csv->getRealPath()) as $i => $r) {
            $baris = $i + 2;
            $homebase = ! in_array(strtolower($r['homebase'] ?? '1'), ['0', 'tidak', 'no', 'false', 'luar'], true);
            $v = Validator::make($r, [
                'nama' => ['required', 'max:255'],
                'nip' => [Rule::requiredIf($homebase), 'nullable', 'regex:/^[0-9A-Za-z]+$/', 'max:30'],
                'nidn' => ['nullable', 'max:20'],
                'email' => ['nullable', 'email'],
            ]);
            if ($v->fails()) {
                $hasil['galat'][] = "Baris $baris: ".implode(' ', $v->errors()->all());

                continue;
            }

            $kunci = ($r['nip'] ?? '') !== '' ? ['nip' => $r['nip']] : (($r['nidn'] ?? '') !== '' ? ['nidn' => $r['nidn']] : ['nama' => $r['nama']]);
            $ada = Dosen::query()->where($kunci)->exists();
            $dosen = Dosen::query()->updateOrCreate($kunci, array_filter([
                'nip' => ($r['nip'] ?? '') ?: null,
                'nidn' => ($r['nidn'] ?? '') ?: null,
                'nama' => $r['nama'],
                'gelar_depan' => ($r['gelar_depan'] ?? '') ?: null,
                'gelar_belakang' => ($r['gelar_belakang'] ?? '') ?: null,
                'homebase' => $homebase,
                'instansi' => ($r['instansi'] ?? '') ?: null,
                'kbk' => ($r['kbk'] ?? '') ?: null,
                'jabatan' => self::kodeJabatan($r['jabatan'] ?? ''),
                'pendidikan' => in_array(strtolower($r['pendidikan'] ?? ''), ['s2', 's3'], true) ? strtolower($r['pendidikan']) : null,
                'email' => ($r['email'] ?? '') ?: null,
                'phone' => ($r['hp'] ?? '') ?: null,
            ], fn ($x) => $x !== null));

            $login = $dosen->nip ?: $dosen->nidn;
            if (! $dosen->user_id && $login) {
                [$user, $sandi] = $akun->pastikan($login, $dosen->nama_lengkap, $dosen->email, Peran::Dosen);
                $dosen->update(['user_id' => $user->id]);
                if ($sandi) {
                    $this->sandiBaru[] = [$login, $sandi];
                    KartuAkun::tambah($login, $sandi, $dosen->nama_lengkap, 'Dosen');
                }
            }
            $ada ? $hasil['diperbarui']++ : $hasil['dibuat']++;
        }

        $this->hasilImpor = $hasil;
        $this->reset('csv');
    }

    /** Terima kode (aa/lektor/lk/gb) atau nama jabatan ("Lektor Kepala"). */
    public static function kodeJabatan(string $v): ?string
    {
        $v = strtolower(trim($v));
        if ($v === '') {
            return null;
        }
        $peta = ['asisten ahli' => 'aa', 'lektor kepala' => 'lk', 'guru besar' => 'gb', 'profesor' => 'gb', 'lektor' => 'lektor'];

        return array_key_exists($v, config('simtama.jabatan')) ? $v : ($peta[$v] ?? null);
    }

    public function render()
    {
        $rows = Dosen::query()->with('user:id,name,username,is_active,foto_id', 'user.foto:id,uuid')->withCount(['mahasiswaBimbinganAkademik as jumlah_pa' => fn ($q) => $q->aktif()])
            ->when($this->cari, fn ($q) => $q->where(fn ($w) => $w->where('nama', 'like', "%{$this->cari}%")->orWhere('nip', 'like', "%{$this->cari}%")->orWhere('nidn', 'like', "%{$this->cari}%")))
            ->when($this->jenis === 'homebase', fn ($q) => $q->where('homebase', true))
            ->when($this->jenis === 'luar', fn ($q) => $q->where('homebase', false))
            ->orderByDesc('homebase')->orderBy('nama')->get();

        return view('livewire.master.dosen', ['rows' => $rows, 'bolehKelola' => $this->bolehKelola()]);
    }
}
