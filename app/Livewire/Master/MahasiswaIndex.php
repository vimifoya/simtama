<?php

namespace App\Livewire\Master;

use App\Enums\Izin;
use App\Enums\Peran;
use App\Models\Dosen;
use App\Models\Mahasiswa;
use App\Services\AkunOtomatis;
use App\Support\BacaCsv;
use App\Support\FormatData;
use App\Support\KartuAkun;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

#[Title('Data mahasiswa')]
class MahasiswaIndex extends Component
{
    use WithFileUploads, WithPagination;

    #[Url(as: 'q')]
    public string $cari = '';

    #[Url]
    public string $status = 'aktif';

    #[Url]
    public string $angkatan = '';

    public bool $form = false;

    public ?int $editId = null;

    public string $nim = '';

    public string $nama = '';

    public ?int $angkatanForm = null;

    public ?int $dosen_pa_id = null;

    public int $sks_lulus = 0;

    public ?string $ipk = null;

    public string $statusForm = 'aktif';

    public string $email = '';

    public string $phone = '';

    public string $tgl_lahir = '';

    public string $nik4 = '';

    /** Impor CSV ikut membuat akun (matikan bila mahasiswa mengaktifkan sendiri lewat QR). */
    public bool $akunSaatImpor = true;

    public bool $buatAkun = true;

    public $csv;

    /** @var array{dibuat: int, diperbarui: int, galat: list<string>}|null */
    public ?array $hasilImpor = null;

    /** @var list<array{0: string, 1: string}> */
    public array $sandiBaru = [];

    public function updating($f): void
    {
        if (in_array($f, ['cari', 'status', 'angkatan'], true)) {
            $this->resetPage();
        }
    }

    protected function bolehKelola(): bool
    {
        return auth()->user()->can(Izin::KelolaMaster->value);
    }

    public function baru(): void
    {
        abort_unless($this->bolehKelola(), 403);
        $this->reset(['editId', 'nim', 'nama', 'dosen_pa_id', 'sks_lulus', 'ipk', 'email', 'phone', 'tgl_lahir', 'nik4']);
        $this->angkatanForm = (int) date('Y');
        $this->statusForm = 'aktif';
        $this->buatAkun = true;
        $this->form = true;
    }

    public function edit(int $id): void
    {
        abort_unless($this->bolehKelola(), 403);
        $m = Mahasiswa::query()->findOrFail($id);
        $this->editId = $m->id;
        $this->nim = $m->nim;
        $this->nama = $m->nama;
        $this->angkatanForm = $m->angkatan;
        $this->dosen_pa_id = $m->dosen_pa_id;
        $this->sks_lulus = $m->sks_lulus;
        $this->ipk = $m->ipk;
        $this->statusForm = $m->status;
        $this->email = (string) $m->email;
        $this->phone = (string) $m->phone;
        $this->tgl_lahir = (string) $m->tgl_lahir?->toDateString();
        $this->nik4 = (string) $m->nik4;
        $this->buatAkun = ! $m->user_id;
        $this->form = true;
    }

    public function simpan(AkunOtomatis $akun): void
    {
        abort_unless($this->bolehKelola(), 403);
        $d = $this->validate([
            'nim' => ['required', 'string', 'max:20', 'regex:/^[A-Za-z0-9]+$/', Rule::unique('mahasiswa', 'nim')->ignore($this->editId)],
            'nama' => ['required', 'string', 'max:255'],
            'angkatanForm' => ['required', 'integer', 'between:2000,2100'],
            'dosen_pa_id' => ['nullable', 'exists:dosen,id'],
            'sks_lulus' => ['required', 'integer', 'between:0,200'],
            'ipk' => ['nullable', 'numeric', 'between:0,4'],
            'statusForm' => ['required', Rule::in(array_keys(Mahasiswa::STATUS))],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:20'],
            'tgl_lahir' => ['nullable', 'date', 'before:today'],
            'nik4' => ['nullable', 'digits:4'],
        ], [], ['tgl_lahir' => 'tanggal lahir', 'nik4' => '4 digit terakhir NIK', 'angkatanForm' => 'angkatan', 'statusForm' => 'status', 'sks_lulus' => 'SKS lulus', 'dosen_pa_id' => 'dosen PA']);

        $data = [
            'nim' => FormatData::npm($d['nim']), 'nama' => FormatData::nama($d['nama']), 'angkatan' => $d['angkatanForm'],
            'dosen_pa_id' => $d['dosen_pa_id'], 'sks_lulus' => $d['sks_lulus'], 'ipk' => $d['ipk'] !== '' ? $d['ipk'] : null,
            'status' => $d['statusForm'], 'email' => $d['email'] ?: null, 'phone' => $d['phone'] ?: null,
            'tgl_lahir' => $d['tgl_lahir'] ?: null, 'nik4' => $d['nik4'] ?: null,
        ];

        DB::transaction(function () use ($data, $akun) {
            $m = Mahasiswa::query()->updateOrCreate(['id' => $this->editId], $data);
            if ($this->buatAkun && ! $m->user_id) {
                [$user, $sandi] = $akun->pastikan($m->nim, $m->nama, $m->email, Peran::Mahasiswa);
                $m->update(['user_id' => $user->id]);
                if ($sandi) {
                    $this->sandiBaru[] = [$m->nim, $sandi];
                    KartuAkun::tambah($m->nim, $sandi, $m->nama, 'Mahasiswa');
                }
            }
            if ($m->user) {
                $m->user->update(['name' => $m->nama, 'is_active' => $m->status !== 'keluar']);
            }
        });

        session()->flash('status', 'Data mahasiswa disimpan.');
        $this->form = false;
    }

    /**
     * Kolom CSV: nim, nama, angkatan, nip_pa, sks_lulus, ipk, status, email, hp.
     * Baris dengan NIM yang sudah ada akan diperbarui.
     */
    public function impor(AkunOtomatis $akun): void
    {
        abort_unless($this->bolehKelola(), 403);
        $this->validate(['csv' => ['required', 'file', 'mimes:csv,txt', 'max:2048']]);

        $hasil = ['dibuat' => 0, 'diperbarui' => 0, 'galat' => []];
        $dosenByNip = Dosen::query()->whereNotNull('nip')->pluck('id', 'nip');

        foreach (BacaCsv::baca($this->csv->getRealPath()) as $i => $r) {
            $baris = $i + 2;
            if (isset($r['ipk'])) {
                $r['ipk'] = str_replace(',', '.', $r['ipk']); // desimal gaya Indonesia
            }
            $v = Validator::make($r, [
                'nim' => ['required', 'regex:/^[A-Za-z0-9]+$/', 'max:20'],
                'nama' => ['required', 'max:255'],
                'angkatan' => ['required', 'integer', 'between:2000,2100'],
                'sks_lulus' => ['nullable', 'integer', 'between:0,200'],
                'ipk' => ['nullable', 'numeric', 'between:0,4'],
                'status' => ['nullable', Rule::in(array_keys(Mahasiswa::STATUS))],
                'email' => ['nullable', 'email'],
                'tgl_lahir' => ['nullable', 'string', 'max:20'],
                'nik' => ['nullable', 'regex:/^[0-9 .]*$/'],
            ]);
            if ($v->fails()) {
                $hasil['galat'][] = "Baris $baris: ".implode(' ', $v->errors()->all());

                continue;
            }

            $nim = FormatData::npm($r['nim']);
            $ada = Mahasiswa::query()->where('nim', $nim)->first();
            $m = Mahasiswa::query()->updateOrCreate(['nim' => $nim], array_filter([
                'nama' => FormatData::nama($r['nama']),
                'angkatan' => (int) $r['angkatan'],
                'dosen_pa_id' => isset($r['nip_pa']) && $r['nip_pa'] !== '' ? ($dosenByNip[$r['nip_pa']] ?? null) : null,
                'sks_lulus' => ($r['sks_lulus'] ?? '') !== '' ? (int) $r['sks_lulus'] : null,
                'ipk' => ($r['ipk'] ?? '') !== '' ? $r['ipk'] : null,
                'status' => ($r['status'] ?? '') ?: null,
                'email' => ($r['email'] ?? '') ?: null,
                'phone' => ($r['hp'] ?? '') ?: null,
                'tgl_lahir' => ($r['tgl_lahir'] ?? '') !== '' ? $this->tanggalCsv($r['tgl_lahir']) : null,
                'nik4' => ($n = preg_replace('/\D/', '', (string) ($r['nik'] ?? $r['nik4'] ?? ''))) !== '' && strlen($n) >= 4 ? substr($n, -4) : null,
            ], fn ($x) => $x !== null));
            if (isset($r['nip_pa']) && $r['nip_pa'] !== '' && ! isset($dosenByNip[$r['nip_pa']])) {
                $hasil['galat'][] = "Baris $baris: NIP dosen PA {$r['nip_pa']} tidak ditemukan (data lain tetap disimpan).";
            }

            if (! $m->user_id && $this->akunSaatImpor) {
                [$user, $sandi] = $akun->pastikan($m->nim, $m->nama, $m->email, Peran::Mahasiswa);
                $m->update(['user_id' => $user->id]);
                if ($sandi) {
                    $this->sandiBaru[] = [$m->nim, $sandi];
                    KartuAkun::tambah($m->nim, $sandi, $m->nama, 'Mahasiswa');
                }
            }
            $ada ? $hasil['diperbarui']++ : $hasil['dibuat']++;
        }

        $this->hasilImpor = $hasil;
        $this->reset('csv');
    }

    /** Tanggal di CSV: 2004-05-17, 17/05/2004, atau 17-05-2004. */
    private function tanggalCsv(string $t): ?string
    {
        $t = trim($t);
        foreach (['Y-m-d', 'd/m/Y', 'd-m-Y', 'd.m.Y'] as $f) {
            $d = \DateTime::createFromFormat('!'.$f, $t);
            if ($d && $d->format($f) === $t) {
                return $d->format('Y-m-d');
            }
        }

        return null;
    }

    public function render()
    {
        $rows = Mahasiswa::query()->with('dosenPa', 'user:id,name,username,is_active,must_change_password,foto_id', 'user.foto:id,uuid')
            ->when($this->cari, fn ($q) => $q->where(fn ($w) => $w->where('nim', 'like', "%{$this->cari}%")->orWhere('nama', 'like', "%{$this->cari}%")))
            ->when($this->status, fn ($q) => $q->where('status', $this->status))
            ->when($this->angkatan, fn ($q) => $q->where('angkatan', $this->angkatan))
            ->orderByDesc('angkatan')->orderBy('nim')->paginate(30);

        return view('livewire.master.mahasiswa', [
            'rows' => $rows,
            'dosen' => Dosen::query()->aktif()->orderBy('nama')->get(['id', 'nama', 'gelar_depan', 'gelar_belakang']),
            'daftarAngkatan' => Mahasiswa::query()->distinct()->orderByDesc('angkatan')->pluck('angkatan'),
            'bolehKelola' => $this->bolehKelola(),
        ]);
    }
}
