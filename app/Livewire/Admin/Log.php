<?php

namespace App\Livewire\Admin;

use App\Models\LogAdmin;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Title('Log admin')]
class Log extends Component
{
    use WithPagination;

    #[Url]
    public string $aksi = '';

    public function updatingAksi(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        return view('livewire.admin.log', [
            'log' => LogAdmin::query()->with('pelaku:id,name')->when($this->aksi, fn ($q) => $q->where('aksi', $this->aksi))->latest('id')->paginate(30),
        ]);
    }
}
