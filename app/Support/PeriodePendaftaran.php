<?php

namespace App\Support;

use App\Models\Periode;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Menghitung jendela pendaftaran bulanan dari kalender kerja staf:
 *  - Sempro/Semhas/Sidang: N hari kerja staf pertama tiap bulan
 *  - Kompre: N hari kerja staf terakhir tiap bulan
 * Fase berikutnya akan menyimpan periode sebagai data; fase 1 hanya menampilkan.
 */
class PeriodePendaftaran
{
    public function __construct(protected KalenderKerja $kalender, protected Pengaturan $pengaturan) {}

    /** @return array{mulai: CarbonImmutable, selesai: CarbonImmutable}|null */
    public function ujian(int $tahun, int $bulan): ?array
    {
        $hari = $this->kalender->hariKerjaAwalBulan(KalenderKerja::STAF, $tahun, $bulan, (int) $this->pengaturan->get('periode.ujian.hari_awal_bulan'));

        return $hari->isEmpty() ? null : ['mulai' => $hari->first(), 'selesai' => $hari->last()];
    }

    /** Pengajuan judul: N hari kerja staf pertama tiap bulan. @return array{mulai: CarbonImmutable, selesai: CarbonImmutable}|null */
    public function judul(int $tahun, int $bulan): ?array
    {
        $hari = $this->kalender->hariKerjaAwalBulan(KalenderKerja::STAF, $tahun, $bulan, (int) $this->pengaturan->get('periode.judul.hari_awal_bulan'));

        return $hari->isEmpty() ? null : ['mulai' => $hari->first(), 'selesai' => $hari->last()];
    }

    /** Pengajuan judul memakai periode (pengaturan admin). */
    public function judulBerperiode(): bool
    {
        return config('simtama.periode_judul', true) && (bool) $this->pengaturan->get('periode.judul.aktif');
    }

    /** @return array{mulai: CarbonImmutable, selesai: CarbonImmutable}|null */
    public function kompre(int $tahun, int $bulan): ?array
    {
        $hari = $this->kalender->hariKerjaAkhirBulan(KalenderKerja::STAF, $tahun, $bulan, (int) $this->pengaturan->get('periode.kompre.hari_akhir_bulan'));

        return $hari->isEmpty() ? null : ['mulai' => $hari->first(), 'selesai' => $hari->last()];
    }

    /** Ringkasan untuk kartu beranda. */
    public function ringkasan(?CarbonInterface $hariIni = null): array
    {
        $t = CarbonImmutable::parse($hariIni ?? today())->startOfDay();
        $bulanDepan = $t->startOfMonth()->addMonth();

        return [
            'hari_ini' => $t,
            'ujian' => $this->status($this->tersimpan('ujian', $t->year, $t->month), $t),
            'kompre' => $this->status($this->tersimpan('kompre', $t->year, $t->month), $t),
            'ujian_berikutnya' => $this->tersimpan('ujian', $bulanDepan->year, $bulanDepan->month),
        ];
    }

    /** Tanggal periode seperti yang dipakai pendaftaran (tabel periode), agar beranda dan formulir selalu sama. */
    protected function tersimpan(string $jenis, int $tahun, int $bulan): ?array
    {
        $p = Periode::untuk($jenis, $tahun, $bulan);

        return $p ? ['mulai' => $p->buka, 'selesai' => $p->tutup, 'darurat' => $p->daruratAktif() ? $p->darurat_sampai : null] : null;
    }

    protected function status(?array $p, CarbonImmutable $t): ?array
    {
        if (! $p) {
            return null;
        }

        [$status, $kelas] = match (true) {
            ! empty($p['darurat']) && ! $t->betweenIncluded($p['mulai'], $p['selesai']) => ['Dibuka darurat s.d. '.$p['darurat']->translatedFormat('j M'), 'chip-ok'],
            $t->lt($p['mulai']) => ['Dibuka '.(int) $t->diffInDays($p['mulai']).' hari lagi', 'chip-warn'],
            $t->gt($p['selesai']) => ['Ditutup', 'chip-neutral'],
            default => ['Sedang dibuka', 'chip-ok'],
        };

        return $p + ['status' => $status, 'kelas' => $kelas];
    }
}
