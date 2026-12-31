<?php

namespace App\Livewire\Staf;

use App\Models\ArsipJudul as Arsip;
use App\Support\BacaCsv;
use App\Support\FormatData;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

/** Staf: impor judul skripsi lama (sebelum SIMTAMA) agar ikut dibandingkan saat cek kemiripan judul. */
#[Title('Arsip judul lama')]
class ArsipJudul extends Component
{
    use WithFileUploads, WithPagination;

    #[Url(as: 'q')]
    public string $cari = '';

    public $csv;

    public ?array $hasilImpor = null;

    public function updatedCari(): void
    {
        $this->resetPage();
    }

    public function impor(): void
    {
        $this->validate(['csv' => ['required', 'file', 'mimes:csv,txt', 'max:5120']], [], ['csv' => 'berkas CSV']);
        $hasil = ['dibuat' => 0, 'diperbarui' => 0, 'galat' => []];
        foreach (BacaCsv::baca($this->csv->getRealPath()) as $i => $r) {
            $judul = trim(preg_replace('/\s+/', ' ', $r['judul'] ?? ''));
            if ($judul === '') {
                $hasil['galat'][] = 'Baris '.($i + 2).': judul kosong.';

                continue;
            }
            $npm = isset($r['npm']) && $r['npm'] !== '' ? FormatData::npm($r['npm']) : null;
            $tahun = (int) ($r['tahun'] ?? 0);
            $data = ['judul' => $judul, 'nama' => ($r['nama'] ?? '') !== '' ? FormatData::nama($r['nama']) : null, 'npm' => $npm, 'tahun' => $tahun >= 1990 && $tahun <= 2100 ? $tahun : null];
            $ada = Arsip::query()->when($npm, fn ($q) => $q->where('npm', $npm), fn ($q) => $q->where('judul', $judul))->first();
            if ($ada) {
                $ada->update($data);
                $hasil['diperbarui']++;
            } else {
                Arsip::query()->create($data);
                $hasil['dibuat']++;
            }
        }
        $this->hasilImpor = $hasil;
        $this->reset('csv');
    }

    public function hapus(int $id): void
    {
        Arsip::query()->whereKey($id)->delete();
    }

    public function render()
    {
        return view('livewire.staf.arsip-judul', [
            'rows' => Arsip::query()->when($this->cari, fn ($q) => $q->where(fn ($w) => $w->where('judul', 'like', "%{$this->cari}%")
                ->orWhere('nama', 'like', "%{$this->cari}%")->orWhere('npm', 'like', "%{$this->cari}%")))
                ->orderByDesc('tahun')->orderBy('judul')->paginate(25),
            'jumlah' => Arsip::query()->count(),
        ]);
    }
}
