<?php

namespace App\Livewire\Staf;

use App\Enums\StatusUjian;
use App\Models\KehadiranAudiens;
use App\Models\Ujian;
use App\Services\HadirQr;
use App\Services\LayananUjian;
use App\Support\KodeQr;
use Livewire\Attributes\Title;
use Livewire\Component;

/** Staf prodi, hari pelaksanaan: kehadiran dosen (kuorum 3 dari 4 luring) dan daftar hadir audiens. */
#[Title('Hari pelaksanaan')]
class HariH extends Component
{
    public Ujian $ujian;

    /** @var array<int, string|null> ujian_dosen.id => kehadiran */
    public array $hadir = [];

    public string $nim = '';

    public function mount(Ujian $ujian): void
    {
        $this->ujian = $ujian;
        $this->hadir = $ujian->dosen()->pluck('kehadiran', 'id')->all();
    }

    public function simpanKehadiran(LayananUjian $layanan): void
    {
        $layanan->catatKehadiran($this->ujian->load('dosen'), $this->hadir);
        $this->ujian->refresh();
        session()->flash('status', $this->ujian->status === StatusUjian::Berlangsung
            ? 'Kuorum terpenuhi. Dosen dapat mengisi nilai.'
            : 'Kuorum tidak terpenuhi. Mahasiswa diminta daftar ulang bulan berikutnya.');
    }

    public function tambah(LayananUjian $layanan): void
    {
        $this->validate(['nim' => ['required', 'string', 'max:20']], [], ['nim' => 'NPM']);
        $k = $layanan->tambahAudiens($this->ujian, $this->nim, auth()->user());
        $this->reset('nim');
        $this->dispatch('audiens-ditambah');
        if (! $k->wasRecentlyCreated) {
            $this->addError('nim', $k->mahasiswa->nama.' sudah tercatat.');
        }
    }

    public function aturQr(bool $aktif, HadirQr $qr): void
    {
        $this->resetErrorBag();
        $qr->atur($this->ujian, $aktif);
        $this->ujian->refresh();
    }

    public function hapus(int $id): void
    {
        abort_unless(in_array($this->ujian->status, [StatusUjian::Dijadwalkan, StatusUjian::Berlangsung], true), 422);
        KehadiranAudiens::query()->where('ujian_id', $this->ujian->id)->whereKey($id)->delete();
    }

    public function render(LayananUjian $layanan)
    {
        $this->ujian->load(['skripsi.mahasiswa', 'dosen.dosen', 'periode']);

        return view('livewire.staf.hari-h', [
            'u' => $this->ujian,
            'audiens' => $this->ujian->audiens()->with('mahasiswa')->latest('id')->get(),
            'komposisi' => $layanan->komposisiAudiens($this->ujian),
            'hambatanKunci' => $layanan->hambatanKunci($this->ujian),
            'qr' => $this->dataQr(),
        ]);
    }

    /** @return array{izin: bool, hambatan: list<string>, detik: int, gambar: ?string, url: ?string, jumlah: int} */
    protected function dataQr(): array
    {
        $qr = app(HadirQr::class);
        $u = $this->ujian;
        $url = $u->qr_aktif ? $qr->url($u) : null;

        return [
            'izin' => $qr->diizinkan(), 'hambatan' => $qr->hambatan($u), 'detik' => $qr->detik(),
            'url' => $url, 'gambar' => $url ? KodeQr::dataUri($url, 8) : null,
            'jumlah' => $u->audiens()->where('metode', 'qr')->count(),
        ];
    }
}
