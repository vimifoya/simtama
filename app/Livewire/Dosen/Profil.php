<?php

namespace App\Livewire\Dosen;

use App\Models\Dosen;
use App\Services\LayananKontakDosen;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

/** Jadwal & kontak satu dosen untuk staf, admin, dosen lain, dan mahasiswa bimbingannya. */
#[Title('Jadwal & kontak dosen')]
class Profil extends Component
{
    #[Locked]
    public int $dosenId;

    public function mount(Dosen $dosen, LayananKontakDosen $layanan): void
    {
        abort_unless($layanan->bolehLihat(auth()->user(), $dosen), 403);
        $this->dosenId = $dosen->id;
    }

    public function render(LayananKontakDosen $layanan)
    {
        $d = Dosen::query()->with('jadwalBimbingan', 'user')->findOrFail($this->dosenId);
        $u = auth()->user();
        $m = $u->mahasiswa;

        return view('livewire.dosen.profil', [
            'd' => $d,
            'peran' => array_merge($m ? $layanan->peranTerhadap($m, $d) : [], $layanan->jabatan($d)),
            'tautan' => $layanan->tautan($d, $m),
            'email' => $layanan->emailDosen($d),
            'wa' => $d->kontak_wa ? ($d->wa ?: $d->phone) : null,
            'bolehKelola' => $layanan->bolehKelola($u, $d),
        ]);
    }
}
