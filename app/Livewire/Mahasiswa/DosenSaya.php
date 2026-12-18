<?php

namespace App\Livewire\Mahasiswa;

use App\Services\LayananKontakDosen;
use Livewire\Attributes\Title;
use Livewire\Component;

/** Jadwal, kontak, dan pengumuman dari Dosen PA serta pembimbing skripsi. */
#[Title('Dosen pembimbing & prodi')]
class DosenSaya extends Component
{
    public function render(LayananKontakDosen $layanan)
    {
        $m = auth()->user()->mahasiswa()->with(['dosenPa', 'skripsiAktif'])->firstOr(fn () => abort(403, 'Akun ini tidak terhubung ke data mahasiswa.'));

        return view('livewire.mahasiswa.dosen-saya', [
            'm' => $m,
            'dosen' => $layanan->dosenSaya($m)->map(fn ($r) => $r + ['tautan' => $layanan->tautan($r['dosen'], $m)]),
            'pengumuman' => $layanan->pengumumanUntuk($m),
        ]);
    }
}
