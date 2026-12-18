<?php

namespace App\Livewire\Mahasiswa;

use App\Models\Mahasiswa;
use App\Models\TawaranJudul as Tawaran;
use App\Services\LayananTawaran;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/** Mahasiswa: daftar judul tawaran dosen. Semua bisa melihat; minat hanya bila lulus Kompre & kuota belum penuh. */
#[Title('Judul tawaran dosen')]
class TawaranJudul extends Component
{
    #[Url]
    public string $kbk = '';

    #[Url]
    public string $cari = '';

    public ?int $minatPada = null;

    public string $alasanMinat = '';

    protected function mahasiswa(): Mahasiswa
    {
        return auth()->user()->mahasiswa()->firstOr(fn () => abort(403, 'Akun ini tidak terhubung ke data mahasiswa.'));
    }

    public function mount(): void
    {
        $this->mahasiswa();
    }

    public function buka(int $id): void
    {
        $this->resetErrorBag();
        $this->minatPada = $id;
        $this->alasanMinat = '';
    }

    public function kirimMinat(LayananTawaran $l): void
    {
        $this->resetErrorBag();
        $l->minat($this->mahasiswa(), Tawaran::query()->tampil()->findOrFail($this->minatPada), $this->alasanMinat);
        $this->reset('minatPada', 'alasanMinat');
        session()->flash('status', 'Minat terkirim ke dosen.');
    }

    public function batal(int $minatId, LayananTawaran $l): void
    {
        $m = $this->mahasiswa();
        $l->batalMinat($m->minatTawaran()->findOrFail($minatId), $m);
        session()->flash('status', 'Minat dibatalkan.');
    }

    public function render(LayananTawaran $l)
    {
        $m = $this->mahasiswa();
        $daftar = Tawaran::query()->tampil()->with('dosen')
            ->withCount(['minat as terpilih_count' => fn ($q) => $q->where('status', 'dipilih')])
            ->when($this->kbk, fn ($q) => $q->where('kbk', $this->kbk))
            ->when($this->cari, fn ($q) => $q->where(fn ($w) => $w->where('judul', 'like', "%{$this->cari}%")->orWhereHas('dosen', fn ($d) => $d->where('nama', 'like', "%{$this->cari}%"))))
            ->latest()->get();
        $minatSaya = $m->minatTawaran()->get()->keyBy('tawaran_judul_id');

        return view('livewire.mahasiswa.tawaran-judul', [
            'daftar' => $daftar,
            'minatSaya' => $minatSaya,
            'hambatan' => $daftar->mapWithKeys(fn ($t) => [$t->id => $l->hambatanMinat($m, $t)]),
            'terpilih' => $l->terpilihBelumDiajukan($m),
            'maks' => (int) pengaturan('tawaran.maks_minat'),
        ]);
    }
}
