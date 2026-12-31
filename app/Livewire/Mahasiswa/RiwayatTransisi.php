<?php

namespace App\Livewire\Mahasiswa;

use App\Livewire\Concerns\IsiRiwayatTransisi;
use App\Models\Mahasiswa;
use App\Models\RiwayatTransisi as Riwayat;
use App\Services\LayananTransisi;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

/** Wizard riwayat skripsi mahasiswa transisi (langkah 2–5; langkah 1 = akun lewat QR transisi / staf). */
#[Title('Riwayat skripsi (transisi)')]
class RiwayatTransisi extends Component
{
    use IsiRiwayatTransisi, WithFileUploads;

    public int $langkah = 2;

    public bool $pernyataan = false;

    protected function mahasiswa(): Mahasiswa
    {
        return auth()->user()->mahasiswa()->firstOr(fn () => abort(403, 'Akun ini tidak terhubung ke data mahasiswa.'));
    }

    protected function riwayat(): Riwayat
    {
        return $this->mahasiswa()->riwayatTransisi()->with('mahasiswa')->firstOr(fn () => abort(404, 'Formulir riwayat transisi belum dibuka untuk akun ini. Hubungi Staf Prodi.'));
    }

    public function mount(): void
    {
        $r = $this->riwayat();
        $this->muatIsi($r);
        $this->langkah = $r->bisaDiubahMahasiswa() ? max(2, min(5, $r->langkah)) : 5;
    }

    public function ke(int $langkah): void
    {
        $r = $this->riwayat();
        abort_unless($r->bisaDiubahMahasiswa(), 422);
        if ($langkah >= 2 && $langkah <= $r->langkah) {
            $this->langkah = $langkah;
        }
    }

    public function simpanDraf(LayananTransisi $l): void
    {
        $this->resetErrorBag();
        $r = $this->riwayat();
        abort_unless($r->bisaDiubahMahasiswa(), 422);
        $this->periksaUnggahan();
        $l->simpan($r, $this->langkah - 1, $this->isi, $this->unggahan(), auth()->user(), false);
        $this->unggah = [];
        session()->flash('status', 'Draf tersimpan. Anda bisa melanjutkan kapan saja.');
    }

    public function lanjut(LayananTransisi $l): void
    {
        $this->resetErrorBag();
        $r = $this->riwayat();
        abort_unless($r->bisaDiubahMahasiswa() && $this->langkah < 5, 422);
        $l->simpan($r, $this->langkah, $this->isi, $this->unggahan(), auth()->user());
        $this->unggah = [];
        $this->muatIsi($r->fresh());
        $this->langkah++;
    }

    public function kembali(): void
    {
        $this->langkah = max(2, $this->langkah - 1);
    }

    public function kirim(LayananTransisi $l): void
    {
        $this->resetErrorBag();
        $r = $this->riwayat();
        $this->validate(['pernyataan' => ['accepted']], LayananTransisi::pesan());
        $l->kirim($r);
        session()->flash('status', 'Riwayat skripsi terkirim. Tunggu verifikasi dari Dosen PA, PU, Koordinator Skripsi, atau Staf Prodi.');
    }

    public function perbaiki(): void
    {
        $r = $this->riwayat();
        abort_unless($r->status === 'ditolak', 422);
        $this->langkah = 2;
    }

    public function render(LayananTransisi $l)
    {
        $r = $this->riwayat()->load('verifikator');

        return view('livewire.mahasiswa.riwayat-transisi', $this->dataFormulir($r) + [
            'langkahLabel' => LayananTransisi::LANGKAH,
            'galat' => $this->langkah === 5 && $r->bisaDiubahMahasiswa() ? $l->galat($r) : [],
            'bisaUbah' => $r->bisaDiubahMahasiswa(),
        ]);
    }
}
