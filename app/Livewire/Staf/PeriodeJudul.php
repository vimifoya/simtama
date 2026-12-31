<?php

namespace App\Livewire\Staf;

use App\Models\Periode;
use App\Support\PeriodePendaftaran;
use Livewire\Attributes\Title;
use Livewire\Component;

/** Periode pengajuan judul (tanggalnya diisi di kalender pendaftaran) + buka darurat. */
#[Title('Periode judul')]
class PeriodeJudul extends Component
{
    public function render(PeriodePendaftaran $hitung)
    {
        $aktif = $hitung->judulBerperiode();
        $t = today();
        $ini = $aktif ? (Periode::dibukaUntuk('judul') ?? Periode::untuk('judul', $t->year, $t->month)) : null;
        $riwayat = $aktif ? Periode::query()->terjadwal()->where('jenis', 'judul')->withCount('pengajuanJudul')->orderByDesc('buka')->limit(12)->get() : collect();

        return view('livewire.staf.periode-judul', [
            'aktif' => $aktif,
            'ini' => $ini,
            'dibuka' => $aktif ? Periode::dibukaUntuk('judul') : null,
            'berikutnya' => $aktif ? Periode::berikutnyaUntuk('judul') : null,
            'riwayat' => $riwayat,
            'pengajuan' => $ini ? $ini->pengajuanJudul()->with('mahasiswa')->latest()->limit(50)->get() : collect(),
        ]);
    }
}
