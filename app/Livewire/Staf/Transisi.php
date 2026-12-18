<?php

namespace App\Livewire\Staf;

use App\Enums\TahapSkripsi;
use App\Models\Dosen;
use App\Models\RiwayatTransisi;
use App\Models\Skripsi;
use App\Services\ImporMigrasi;
use App\Services\LayananTransisi;
use App\Support\BacaCsv;
use App\Support\KartuAkun;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Staf: mahasiswa transisi (skripsi sudah berjalan sebelum aturan Kompre-sebelum-Sempro) dan impor data migrasi.
 * Mahasiswa transisi wajib lulus Kompre sebelum daftar Sidang; Sempro/Semhas lama tetap sah.
 */
#[Title('Mahasiswa transisi')]
class Transisi extends Component
{
    use WithFileUploads;

    #[Url]
    public string $filter = 'belum';

    #[Url]
    public string $cari = '';

    public $csv;

    public ?array $hasilImpor = null;

    /** Form akun mahasiswa transisi yang tidak hadir sosialisasi (dibuat staf). */
    public bool $formAkun = false;

    public array $akun = ['nim' => '', 'nama' => '', 'tgl_lahir' => '', 'email' => '', 'phone' => '', 'dosen_pa_id' => ''];

    public function buatAkun(LayananTransisi $l): void
    {
        $d = $this->validate([
            'akun.nim' => ['required', 'string', 'max:20'],
            'akun.nama' => ['required', 'string', 'min:3', 'max:120'],
            'akun.tgl_lahir' => ['required', 'date', 'before:today'],
            'akun.email' => ['nullable', 'email', 'max:120'],
            'akun.phone' => ['nullable', 'string', 'max:20'],
            'akun.dosen_pa_id' => ['required', 'integer', 'exists:dosen,id'],
        ], [], ['akun.nim' => 'NPM', 'akun.nama' => 'nama', 'akun.tgl_lahir' => 'tanggal lahir', 'akun.email' => 'email', 'akun.phone' => 'nomor HP', 'akun.dosen_pa_id' => 'dosen PA'])['akun'];
        [$m, $sandi] = $l->buatOlehStaf($d, auth()->user());
        if ($sandi) {
            KartuAkun::tambah($m->nim, $sandi, $m->nama, 'Mahasiswa');
        }
        $this->reset('akun', 'formAkun');
        session()->flash('status', $sandi
            ? "Akun {$m->nim} dibuat. Cetak kartu akun untuk sandi sementara; mahasiswa melengkapi riwayat skripsi setelah masuk."
            : "Formulir riwayat transisi dibuka untuk {$m->nim} (akun sudah ada).");
    }

    public function impor(ImporMigrasi $impor): void
    {
        $this->validate(['csv' => ['required', 'file', 'mimes:csv,txt', 'max:2048']]);
        $this->hasilImpor = $impor->impor(BacaCsv::baca($this->csv->getRealPath()), auth()->user());
        $this->reset('csv');
        session()->flash('status', 'Impor data migrasi selesai. Lihat ringkasannya di bawah.');
    }

    /** Ubah penanda transisi: otomatis (null), ya, atau tidak. */
    public function atur(int $id, string $nilai): void
    {
        abort_unless(in_array($nilai, ['otomatis', 'ya', 'tidak'], true), 422);
        Skripsi::query()->aktif()->findOrFail($id)->update(['transisi' => ['otomatis' => null, 'ya' => true, 'tidak' => false][$nilai]]);
        session()->flash('status', 'Penanda transisi diperbarui.');
    }

    public function render()
    {
        $semua = Skripsi::query()->aktif()->where('tahap', '!=', TahapSkripsi::Lulus->value)
            ->with(['mahasiswa.kompre' => fn ($q) => $q->where('status', 'lulus'), 'pembimbingAktif.dosen'])
            ->when($this->cari, fn ($q) => $q->whereHas('mahasiswa', fn ($w) => $w->where('nama', 'like', "%{$this->cari}%")->orWhere('nim', 'like', "%{$this->cari}%")))
            ->get()->sortBy('mahasiswa.nim')->values();
        $transisi = $semua->filter(fn (Skripsi $s) => $s->isTransisi());
        $belum = $transisi->filter(fn (Skripsi $s) => $s->mahasiswa->kompre->isEmpty());

        return view('livewire.staf.transisi', [
            'rows' => match ($this->filter) {
                'transisi' => $transisi,
                'semua' => $semua,
                default => $belum,
            },
            'jumlah' => ['belum' => $belum->count(), 'transisi' => $transisi->count(), 'semua' => $semua->count()],
            'batas' => pengaturan('kompre.transisi_sebelum'),
            'kolom' => ImporMigrasi::KOLOM,
            'riwayat' => RiwayatTransisi::query()->selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status'),
            'dosenPa' => $this->formAkun ? Dosen::query()->aktif()->homebase()->orderBy('nama')->get(['id', 'nama', 'gelar_depan', 'gelar_belakang']) : collect(),
            'kartu' => KartuAkun::jumlah(),
        ]);
    }
}
