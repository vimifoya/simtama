<?php

namespace App\Livewire\Pengaturan;

use Livewire\Attributes\Title;
use Livewire\Component;

/** Halaman pengaturan "Akademik & KBK" (isi kartu di App\Support\SkemaPengaturan). */
#[Title('Akademik & KBK')]
class Akademik extends Component
{
    public function render()
    {
        return view('livewire.pengaturan.halaman', ['halaman' => 'akademik']);
    }
}
