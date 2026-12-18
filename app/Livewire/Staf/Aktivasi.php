<?php

namespace App\Livewire\Staf;

use App\Models\Mahasiswa;
use App\Services\AktivasiAkun;
use App\Support\KodeQr;
use App\Support\Pengaturan;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Layar sesi pendaftaran akun mahasiswa: QR berganti tiap menit untuk ditayangkan saat sosialisasi skripsi.
 * Mahasiswa mendata dirinya sendiri; staf cukup meninjau daftar pendaftar (sesuai / nonaktifkan).
 */
#[Title('Pendaftaran akun mahasiswa (QR)')]
class Aktivasi extends Component
{
    public string $verifikasi = 'tgl_lahir';

    public int $jam = 2;

    /** Jenis sesi QR (lihat AktivasiAkun::JENIS); subkelas AktivasiTransisi memakai 'transisi'. */
    protected string $jenis = 'akun';

    protected function layanan(AktivasiAkun $a): AktivasiAkun
    {
        return $a->untuk($this->jenis);
    }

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
        $this->layanan($a)->mulai($this->jam);
        session()->flash('status', 'Sesi aktivasi dimulai. Tayangkan QR di layar.');
    }

    public function akhiri(AktivasiAkun $a): void
    {
        $this->layanan($a)->akhiri();
        session()->flash('status', 'Sesi aktivasi diakhiri. QR tidak berlaku lagi.');
    }

    public function tinjau(int $id): void
    {
        Mahasiswa::query()->whereKey($id)->whereNotNull('daftar_mandiri_at')->update(['ditinjau_at' => now()]);
    }

    public function tinjauSemua(): void
    {
        $n = Mahasiswa::query()->whereNotNull('daftar_mandiri_at')->whereNull('ditinjau_at')->update(['ditinjau_at' => now()]);
        session()->flash('status', "{$n} pendaftar ditandai sesuai.");
    }

    /** Pendaftaran palsu/keliru: akun dinonaktifkan, data mahasiswa tetap untuk diperbaiki staf. */
    public function tolak(int $id): void
    {
        $m = Mahasiswa::query()->whereNotNull('daftar_mandiri_at')->findOrFail($id);
        $m->user?->forceFill(['is_active' => false])->save();
        $m->update(['ditinjau_at' => now()]);
        session()->flash('status', "Akun {$m->nim} dinonaktifkan. Perbaiki datanya di Data mahasiswa.");
    }

    public function render(AktivasiAkun $a)
    {
        $a = $this->layanan($a);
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
            'tinjau' => Mahasiswa::query()->with(['user.foto', 'dosenPa'])->whereNotNull('daftar_mandiri_at')->whereNull('ditinjau_at')
                ->latest('daftar_mandiri_at')->limit(100)->get(),
            'hariIni' => Mahasiswa::query()->where('daftar_mandiri_at', '>=', today())->count(),
            'transisi' => $a->transisi(),
            'ruteLayar' => $a->transisi() ? 'kelola.transisi.layar' : 'kelola.aktivasi.layar',
        ]);
    }
}
