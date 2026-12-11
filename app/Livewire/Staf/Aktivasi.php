<?php

namespace App\Livewire\Staf;

use App\Models\Mahasiswa;
use App\Models\User;
use App\Services\AktivasiAkun;
use App\Support\KodeQr;
use App\Support\Pengaturan;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Title;
use Livewire\Component;

/** Layar sesi aktivasi akun mahasiswa: QR berganti tiap menit untuk ditayangkan di proyektor/layar prodi. */
#[Title('Aktivasi akun mahasiswa')]
class Aktivasi extends Component
{
    public string $verifikasi = 'tgl_lahir';

    public int $jam = 2;

    public function mount(AktivasiAkun $a): void
    {
        $this->verifikasi = $a->verifikasi();
    }

    public function simpanVerifikasi(Pengaturan $p): void
    {
        $this->validate(['verifikasi' => ['required', Rule::in(array_keys(AktivasiAkun::VERIFIKASI))]]);
        $p->set(['aktivasi.verifikasi' => $this->verifikasi]);
        session()->flash('status', 'Data verifikasi aktivasi: '.AktivasiAkun::VERIFIKASI[$this->verifikasi].'.');
    }

    public function mulai(AktivasiAkun $a): void
    {
        $this->validate(['jam' => ['required', 'integer', 'between:1,12']]);
        $a->mulai($this->jam);
        session()->flash('status', 'Sesi aktivasi dimulai. Tayangkan QR di layar.');
    }

    public function akhiri(AktivasiAkun $a): void
    {
        $a->akhiri();
        session()->flash('status', 'Sesi aktivasi diakhiri. QR tidak berlaku lagi.');
    }

    public function render(AktivasiAkun $a)
    {
        $aktif = $a->aktif();
        $url = $aktif ? $a->url() : null;
        $mhs = Mahasiswa::query()->where('status', 'aktif');
        $kolom = $a->verifikasi();

        return view('livewire.staf.aktivasi', [
            'aktif' => $aktif,
            'url' => $url,
            'gambar' => $url ? KodeQr::dataUri($url, 10) : null,
            'detik' => $a->detik(),
            'sampai' => $a->sampai(),
            'pilihan' => AktivasiAkun::VERIFIKASI,
            'stat' => [
                'mahasiswa' => (clone $mhs)->count(),
                'sudah' => (clone $mhs)->whereHas('user', fn ($q) => $q->whereNotNull('diaktifkan_at')->orWhereNotNull('last_login_at'))->count(),
                'tanpaData' => (clone $mhs)->whereNull($kolom)->count(),
            ],
            'terbaru' => User::query()->whereNotNull('diaktifkan_at')->where('diaktifkan_at', '>=', today())->latest('diaktifkan_at')->limit(12)->get(['name', 'username', 'diaktifkan_at']),
        ]);
    }
}
