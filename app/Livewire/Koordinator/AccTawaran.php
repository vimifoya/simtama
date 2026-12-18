<?php

namespace App\Livewire\Koordinator;

use App\Enums\Izin;
use App\Models\TawaranJudul;
use App\Services\KemiripanJudul;
use App\Services\LayananTawaran;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/** Koordinator Skripsi: ACC judul tawaran dosen sebelum tampil bagi mahasiswa. */
#[Title('ACC tawaran judul')]
class AccTawaran extends Component
{
    #[Url]
    public string $status = 'menunggu';

    public ?int $kembalikanId = null;

    public string $catatan = '';

    public function mount(): void
    {
        abort_unless(auth()->user()->can(Izin::PutuskanJudul->value), 403);
    }

    public function acc(int $id, LayananTawaran $l): void
    {
        $this->mount();
        $l->acc(TawaranJudul::query()->findOrFail($id), auth()->user());
        session()->flash('status', 'Tawaran disetujui dan kini tampil bagi mahasiswa.');
    }

    public function kembalikan(int $id): void
    {
        $this->kembalikanId = $id;
        $this->catatan = '';
        $this->resetErrorBag();
    }

    public function kirimKembalikan(LayananTawaran $l): void
    {
        $this->mount();
        $this->validate(['catatan' => ['required', 'string', 'min:5', 'max:1000']], [], ['catatan' => 'catatan']);
        $l->kembalikan(TawaranJudul::query()->findOrFail($this->kembalikanId), auth()->user(), $this->catatan);
        $this->reset('kembalikanId', 'catatan');
        session()->flash('status', 'Tawaran dikembalikan ke dosen.');
    }

    public function render(KemiripanJudul $mirip)
    {
        $daftar = TawaranJudul::query()->with(['dosen', 'pengacc'])
            ->when($this->status !== 'semua', fn ($q) => $q->where('status', $this->status))
            ->where('status', '!=', 'draf')
            ->orderByRaw("case when status = 'menunggu' then 0 else 1 end")->latest('diajukan_at')->latest('id')->limit(100)->get();

        return view('livewire.koordinator.acc-tawaran', [
            'daftar' => $daftar,
            'jumlah' => TawaranJudul::query()->where('status', 'menunggu')->count(),
            'mirip' => $this->status === 'menunggu' ? $daftar->mapWithKeys(fn ($t) => [$t->id => $mirip->cari($t->judul)]) : collect(),
        ]);
    }
}
