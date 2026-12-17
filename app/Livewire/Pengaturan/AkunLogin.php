<?php

namespace App\Livewire\Pengaturan;

use Livewire\Attributes\Title;
use Livewire\Component;

/** Halaman pengaturan "Akun & login" (isi kartu di App\Support\SkemaPengaturan). */
#[Title('Akun & login')]
class AkunLogin extends Component
{
    public function render()
    {
        return view('livewire.pengaturan.halaman', ['halaman' => 'akun']);
    }
}
