<?php

namespace App\Livewire\Staf;

use App\Models\Mahasiswa;
use App\Services\AktivasiAkun;
use App\Support\KodeQr;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/** Tampilan QR pendaftaran saja (layar penuh) untuk ditayangkan di proyektor. */
#[Layout('layouts.layar')]
#[Title('QR pendaftaran akun')]
class AktivasiLayar extends Component
{
    protected string $jenis = 'akun';

    public function render(AktivasiAkun $a)
    {
        $a = $a->untuk($this->jenis);
        $url = $a->aktif() ? $a->url() : null;

        return view('livewire.staf.aktivasi-layar', [
            'gambar' => $url ? KodeQr::dataUri($url, 12) : null,
            'detik' => $a->detik(),
            'label' => AktivasiAkun::VERIFIKASI[$a->verifikasi()],
            'hariIni' => Mahasiswa::query()->where('daftar_mandiri_at', '>=', today())->count(),
            'transisi' => $a->transisi(),
        ]);
    }
}
