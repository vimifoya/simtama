<?php

namespace App\Livewire\KoordinatorProdi;

use App\Livewire\Koordinator\Acc;
use Livewire\Attributes\Title;

/** Koordinator Program Studi: mengetahui naskah & rekomendasi Sidang setelah PU dan PP setuju. */
#[Title('Rekomendasi sidang')]
class RekomendasiSidang extends Acc
{
    protected string $peranAkhir = 'kaprodi';
}
