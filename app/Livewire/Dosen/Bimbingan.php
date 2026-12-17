<?php

namespace App\Livewire\Dosen;

use App\Models\Pembimbing;
use App\Services\BebanBimbingan;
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
            'teksKuota' => $beban->teks($dosen),
            'dibatasi' => $beban->kuota($dosen, 'pu') !== null || $beban->kuota($dosen, 'pp') !== null,
            'penuh' => $beban->penuh($dosen, 'pu') || $beban->penuh($dosen, 'pp'),
            'minLog' => (int) pengaturan('bimbingan.min_log'),
        ]);
    }
}
