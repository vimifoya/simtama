<?php

namespace App\Livewire\Notifikasi;

use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Title('Notifikasi')]
class Index extends Component
{
    use WithPagination;

    public function tandaiSemua(): void
    {
        auth()->user()->unreadNotifications()->update(['read_at' => now()]);
    }

    public function render()
    {
        return view('livewire.notifikasi.index', [
            'rows' => auth()->user()->notifications()->paginate(30),
        ]);
    }
}
