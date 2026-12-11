<?php

namespace App\Livewire\Staf;

use App\Enums\TahapSkripsi;
use App\Models\Skripsi;
use App\Services\ImporMigrasi;
use App\Support\BacaCsv;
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
        ]);
    }
}
