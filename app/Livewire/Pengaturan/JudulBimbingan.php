<?php

namespace App\Livewire\Pengaturan;

use Livewire\Attributes\Title;
use Livewire\Component;

/** Halaman pengaturan "Judul & bimbingan" (isi kartu di App\Support\SkemaPengaturan). */
#[Title('Judul & bimbingan')]
class JudulBimbingan extends Component
{
    public function render()
    {
        return view('livewire.pengaturan.halaman', ['halaman' => 'judul']);
    }
}
