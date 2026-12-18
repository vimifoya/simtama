<?php

namespace App\Livewire\Staf;

use Livewire\Attributes\Title;

/** Layar QR khusus sosialisasi mahasiswa transisi: QR berganti, terpisah dari QR pendaftaran akun biasa. */
#[Title('QR pendaftaran mahasiswa transisi')]
class AktivasiTransisi extends Aktivasi
{
    protected string $jenis = 'transisi';
}
