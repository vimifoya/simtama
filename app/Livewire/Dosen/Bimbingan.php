<?php

namespace App\Livewire\Dosen;

use App\Models\Pembimbing;
use App\Services\BebanBimbingan;
use App\Services\LayananBimbingan;
use Livewire\Attributes\Title;
use Livewire\Component;

/** Dosen: mahasiswa yang dibimbing sebagai PU/PP. */
#[Title('Mahasiswa bimbingan')]
class Bimbingan extends Component
{
    public function render(BebanBimbingan $beban)
    {
        $dosen = auth()->user()->dosen()->firstOr(fn () => abort(403, 'Akun ini tidak terhubung ke data dosen.'));
        $rows = Pembimbing::query()->where('dosen_id', $dosen->id)->where('aktif', true)
            ->whereHas('skripsi', fn ($q) => $q->where('aktif', true))
            ->with(['skripsi.mahasiswa', 'skripsi.pembimbingAktif.dosen', 'skripsi.log:id,skripsi_id,fase,status,dosen_id'])->latest()->get();

        return view('livewire.dosen.bimbingan', [
            'dosen' => $dosen,
            'rows' => $rows,
            'kartuPeran' => collect(['pu' => 'bg-navy text-gold', 'pp' => 'bg-gold-50 text-gold-700'])->map(fn ($warna, $peran) => [
                'label' => 'Sebagai '.strtoupper($peran),
                'jumlah' => $rows->where('peran', $peran)->count(),
                'warna' => $warna,
                'kuota' => $beban->kuota($dosen, $peran),
                'terpakai' => $beban->jumlahPeran($dosen, $peran) + $beban->dipesan($dosen, $peran),
                'direview' => $beban->dipesan($dosen, $peran),
                'penuh' => $beban->penuh($dosen, $peran),
            ]),
            'minLogUntuk' => fn ($s) => app(LayananBimbingan::class)->minLog($s),
        ]);
    }
}
