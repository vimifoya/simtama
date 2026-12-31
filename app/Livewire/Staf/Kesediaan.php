<?php

namespace App\Livewire\Staf;

use App\Models\Dosen;
use App\Models\KesediaanDosen;
use App\Models\KonfirmasiKesediaan;
use App\Models\Periode;
use App\Services\LayananJadwal;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/** Staf: siapa yang sudah/belum mengonfirmasi kesediaan periode ini, isi atas nama dosen. */
#[Title('Kesediaan dosen')]
class Kesediaan extends Component
{
    #[Url]
    public ?int $periode = null;

    #[Url(as: 'q')]
    public string $cari = '';

    public function mount(LayananJadwal $l): void
    {
        $this->periode ??= ($l->periodeAktif() ?? Periode::ujianBerikutnya())?->id;
    }

    public function render(LayananJadwal $l)
    {
        $p = $this->periode ? Periode::query()->find($this->periode) : null;
        $terlibat = $p ? $l->dosenPeriode($p) : collect();
        $hari = $p ? $l->hari($p) : collect();
        $konfirmasi = $p ? KonfirmasiKesediaan::query()->where('periode_id', $p->id)->pluck('created_at', 'dosen_id') : collect();
        $tanda = KesediaanDosen::query()->whereIn('dosen_id', $terlibat->pluck('id'))->get()->groupBy('dosen_id');
        $baris = $terlibat->map(fn (Dosen $d) => [
            'd' => $d,
            'konfirmasi' => $konfirmasi[$d->id] ?? null,
            'tidak' => $hari->sum(fn ($h) => ($tanda[$d->id] ?? collect())->filter(fn ($t) => $t->kena($h))->count()),
        ]);

        return view('livewire.staf.kesediaan', [
            'daftarPeriode' => Periode::query()->where('jenis', 'ujian')->orderByDesc('tahun')->orderByDesc('bulan')->limit(12)->get(),
            'p' => $p,
            'masa' => $p ? $l->rentangMasa($p) : null,
            'baris' => $baris,
            'sudah' => $baris->whereNotNull('konfirmasi')->count(),
            'lain' => strlen(trim($this->cari)) >= 2 ? Dosen::query()->where(fn ($q) => $q->where('nama', 'like', "%{$this->cari}%")->orWhere('nip', 'like', "%{$this->cari}%"))->orderBy('nama')->limit(8)->get() : collect(),
        ]);
    }
}
