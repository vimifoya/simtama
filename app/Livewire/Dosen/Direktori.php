<?php

namespace App\Livewire\Dosen;

use App\Models\Dosen;
use App\Services\LayananKontakDosen;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/** Daftar jadwal & kontak dosen untuk dosen, staf, dan admin (tidak untuk mahasiswa). */
#[Title('Direktori dosen')]
class Direktori extends Component
{
    #[Url]
    public string $cari = '';

    public function mount(): void
    {
        $u = auth()->user();
        abort_if(! $u->dosen && $u->mahasiswa, 403);
        abort_unless(app(LayananKontakDosen::class)->bolehLihat($u, new Dosen), 403);
    }

    public function render(LayananKontakDosen $layanan)
    {
        $daftar = Dosen::query()->aktif()->with('jadwalBimbingan', 'user')
            ->when($this->cari !== '', fn ($q) => $q->where(fn ($w) => $w->where('nama', 'like', "%{$this->cari}%")->orWhere('kbk', 'like', "%{$this->cari}%")))
            ->orderBy('nama')->get();

        return view('livewire.dosen.direktori', ['daftar' => $daftar, 'layanan' => $layanan]);
    }
}
