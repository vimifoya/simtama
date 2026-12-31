<?php

namespace App\Livewire\Staf;

use App\Services\LayananTasted;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/** Rekap pencatatan seminar/sidang di TASTED (sistem kampus): belum, perlu diperbarui, nilai, sudah. */
#[Title('TASTED')]
class Tasted extends Component
{
    use WithPagination;

    #[Url]
    public string $tab = 'belum';

    public function updatingTab(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        abort_unless(LayananTasted::aktif(), 404);
        $tabs = ['belum', 'perlu', 'nilai', 'sudah'];
        $tab = in_array($this->tab, $tabs, true) && ($this->tab !== 'nilai' || LayananTasted::catatNilai()) ? $this->tab : 'belum';

        return view('livewire.staf.tasted', [
            'tabAktif' => $tab,
            'jumlah' => collect($tabs)->mapWithKeys(fn ($t) => [$t => LayananTasted::query($t)->count()])->all(),
            'daftar' => LayananTasted::query($tab)->with(['skripsi.mahasiswa', 'tastedOleh'])
                ->orderBy($tab === 'sudah' ? 'tasted_at' : 'jadwal_mulai', $tab === 'sudah' ? 'desc' : 'asc')->paginate(25),
        ]);
    }
}
