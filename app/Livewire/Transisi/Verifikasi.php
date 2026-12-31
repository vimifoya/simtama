<?php

namespace App\Livewire\Transisi;

use App\Livewire\Concerns\IsiRiwayatTransisi;
use App\Models\RiwayatTransisi;
use App\Services\LayananTransisi;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Verifikasi riwayat skripsi mahasiswa transisi. Verifikator: Koordinator Skripsi, staf, admin (semua),
 * Dosen PA & PU (mahasiswanya sendiri). Cukup satu yang mengesahkan; bisa mengoreksi atau menolak dengan catatan.
 */
#[Title('Verifikasi mahasiswa transisi')]
class Verifikasi extends Component
{
    use IsiRiwayatTransisi, WithFileUploads;

    #[Url]
    public string $status = 'dikirim';

    #[Url]
    public string $cari = '';

    #[Url(as: 'r')]
    public ?int $pilih = null;

    public bool $koreksi = false;

    public string $catatan = '';

    public function mount(): void
    {
        $u = auth()->user();
        abort_unless(LayananTransisi::verifikatorUmum($u) || $u->dosen, 403);
        if ($this->pilih) {
            $this->buka($this->pilih);
        }
    }

    protected function riwayat(int $id): RiwayatTransisi
    {
        $r = app(LayananTransisi::class)->untuk(auth()->user())->with('mahasiswa.dosenPa')->findOrFail($id);
        abort_unless(app(LayananTransisi::class)->bolehVerifikasi(auth()->user(), $r), 403);

        return $r;
    }

    public function buka(int $id): void
    {
        $r = $this->riwayat($id);
        $this->pilih = $r->id;
        $this->muatIsi($r);
        $this->koreksi = false;
        $this->catatan = '';
        $this->resetErrorBag();
    }

    public function tutup(): void
    {
        $this->pilih = null;
        $this->koreksi = false;
    }

    public function simpanKoreksi(LayananTransisi $l): void
    {
        $this->resetErrorBag();
        $r = $this->riwayat($this->pilih);
        $this->periksaUnggahan();
        foreach ([2, 3, 4] as $langkah) {
            $l->koreksi($r, $langkah, $this->isi, $langkah === 2 ? $this->unggahan() : [], auth()->user());
            $r->refresh();
        }
        $this->muatIsi($r);
        $this->koreksi = false;
        session()->flash('status', 'Koreksi tersimpan.');
    }

    public function tolak(LayananTransisi $l): void
    {
        $this->resetErrorBag();
        $l->tolak($this->riwayat($this->pilih), $this->catatan, auth()->user());
        session()->flash('status', 'Riwayat dikembalikan ke mahasiswa untuk diperbaiki.');
        $this->tutup();
    }

    public function sahkan(LayananTransisi $l): void
    {
        $this->resetErrorBag();
        $s = $l->sahkan($this->riwayat($this->pilih), auth()->user());
        session()->flash('status', "Riwayat disahkan. Skripsi {$s->mahasiswa->nim} tercatat di tahap {$s->tahap->label()}.");
        $this->tutup();
    }

    public function render(LayananTransisi $l)
    {
        $q = $l->untuk(auth()->user())->with(['mahasiswa.dosenPa', 'mahasiswa.user.foto']);
        $jumlah = (clone $q)->selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status');
        $rows = (clone $q)->when($this->status !== 'semua', fn ($w) => $w->where('status', $this->status))
            ->when($this->cari, fn ($w) => $w->whereHas('mahasiswa', fn ($m) => $m->where('nama', 'like', "%{$this->cari}%")->orWhere('nim', 'like', "%{$this->cari}%")))
            ->latest('dikirim_at')->latest('id')->limit(200)->get();
        $r = $this->pilih ? $this->riwayat($this->pilih) : null;

        return view('livewire.transisi.verifikasi', [
            'rows' => $rows,
            'jumlah' => $jumlah,
            'terpilih' => $r,
            'galat' => $r && $r->status !== 'sah' ? $l->galat($r) : [],
        ] + ($r ? $this->dataFormulir($r) : []));
    }
}
