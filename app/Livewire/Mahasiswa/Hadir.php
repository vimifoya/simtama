<?php

namespace App\Livewire\Mahasiswa;

use App\Models\Ujian;
use App\Services\HadirQr;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

/** Halaman tujuan QR di layar seminar: mahasiswa yang sudah masuk menekan "Saya hadir". */
#[Title('Daftar hadir seminar')]
class Hadir extends Component
{
    #[Locked]
    public int $ujianId;

    #[Locked]
    public bool $kodeSah = false;

    public bool $tercatat = false;

    public function mount(string $ujian, string $kode, HadirQr $qr): void
    {
        $u = Ujian::query()->where('kode', $ujian)->firstOrFail();
        $this->ujianId = $u->id;
        $this->kodeSah = $qr->sah($u, $kode);
        if ($this->kodeSah) {
            session()->put("hadir_qr.{$u->id}", now()->getTimestamp());
        }
        $this->tercatat = (bool) auth()->user()->mahasiswa && $u->audiens()->where('mahasiswa_id', auth()->user()->mahasiswa->id)->exists();
    }

    public function hadir(HadirQr $qr): void
    {
        $u = Ujian::query()->findOrFail($this->ujianId);
        $dibuka = (int) session("hadir_qr.{$u->id}", 0);
        if (! $this->kodeSah || now()->getTimestamp() - $dibuka > HadirQr::SESI_DETIK) {
            $this->kodeSah = false;
            $this->addError('hadir', 'Waktu habis. Pindai ulang QR yang tampil di layar ruangan.');

            return;
        }
        $qr->hadir($u, auth()->user());
        session()->forget("hadir_qr.{$u->id}");
        $this->tercatat = true;
    }

    public function render()
    {
        $u = Ujian::query()->with(['skripsi.mahasiswa'])->findOrFail($this->ujianId);

        return view('livewire.mahasiswa.hadir', ['u' => $u, 'bukanMahasiswa' => ! auth()->user()->mahasiswa]);
    }
}
