<?php

namespace App\Livewire\Laporan;

use App\Enums\JenisUjian;
use App\Models\Periode;
use App\Models\Skripsi;
use App\Services\LaporanProdi;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/** Rekap & laporan prodi untuk Staf, Koordinator Prodi, dan Koordinator Skripsi (hanya baca + unduh CSV). */
#[Title('Rekap & laporan')]
class Index extends Component
{
    public const TAB = ['ringkasan' => 'Ringkasan', 'statistik' => 'Statistik', 'ujian' => 'Seminar & sidang', 'kelulusan' => 'Kelulusan', 'dosen' => 'Dosen'];

    #[Url]
    public string $tab = 'ringkasan';

    #[Url]
    public int $tahun = 0;

    public function mount(): void
    {
        $this->tahun = $this->tahun ?: (int) date('Y');
        $this->tab = array_key_exists($this->tab, self::TAB) ? $this->tab : 'ringkasan';
    }

    /** @return list<int> */
    protected function pilihanTahun(): array
    {
        $awal = min(
            (int) (Periode::query()->min('tahun') ?? date('Y')),
            (int) substr((string) (Skripsi::query()->min('tgl_lulus') ?? date('Y')), 0, 4),
        );

        return range((int) date('Y'), max($awal, (int) date('Y') - 9));
    }

    public function render(LaporanProdi $laporan)
    {
        $data = match ($this->tab) {
            'ujian' => ['bulanan' => $laporan->ujianPerBulan($this->tahun), 'perubahan' => $laporan->perubahanJadwal($this->tahun)],
            'kelulusan' => ['lulusan' => $laporan->lulusan($this->tahun)],
            'dosen' => ['dosen' => $laporan->dosen($this->tahun)],
            'statistik' => ['stat' => $laporan->statistik($this->tahun)],
            default => ['ringkasan' => $laporan->ringkasan($this->tahun), 'perhatian' => $laporan->perhatian(), 'belumKompre' => $laporan->belumKompreUntukSidang()],
        };

        return view('livewire.laporan.index', $data + [
            'tabs' => self::TAB,
            'tahunList' => $this->pilihanTahun(),
            'csv' => ['statistik' => 'akreditasi', 'ringkasan' => 'tahap', 'ujian' => 'ujian', 'kelulusan' => 'kelulusan', 'dosen' => 'dosen'][$this->tab],
            'jenisUjian' => JenisUjian::cases(),
        ]);
    }
}
