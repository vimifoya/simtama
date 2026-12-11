<?php

namespace App\Livewire\Staf;

use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;

/** QR transisi layar penuh untuk proyektor. */
#[Layout('layouts.layar')]
#[Title('QR mahasiswa transisi')]
class AktivasiTransisiLayar extends AktivasiLayar
{
    protected string $jenis = 'transisi';
}
