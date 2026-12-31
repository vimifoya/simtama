<?php

namespace App\Livewire\KoordinatorProdi;

use App\Livewire\Koordinator\Acc;
use Livewire\Attributes\Title;

/** Koordinator Program Studi: persetujuan yang rantainya sampai ke Koordinator Prodi (bawaan: rekomendasi Sidang). */
#[Title('Persetujuan & rekomendasi')]
class RekomendasiSidang extends Acc
{
    protected string $peranAkhir = 'kaprodi';
}
