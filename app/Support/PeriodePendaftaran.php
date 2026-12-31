<?php

namespace App\Support;

use App\Enums\JenisUjian;
use App\Models\Periode;
use App\Services\LayananPeriode;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Menghitung jendela pendaftaran dari pola hari kerja staf (awal/akhir bulan) untuk "Isi otomatis" kalender pendaftaran
 * dan mode `periode.otomatis`, serta ringkasan periode untuk kartu beranda. Jadwal sebenarnya ada di tabel `periode`.
 */
class PeriodePendaftaran
{
    public function __construct(protected KalenderKerja $kalender, protected Pengaturan $pengaturan) {}

    /** @return array{mulai: CarbonImmutable, selesai: CarbonImmutable}|null */
    protected function polaJenis(string $jenis, int $tahun, int $bulan): ?array
    {
        $p = LayananPeriode::polaBawaan()[$jenis];

        return $this->pola($tahun, $bulan, $p['posisi'], (int) $p['hari']);
    }

    /** N hari kerja staf pertama/terakhir dalam bulan. @return array{mulai: CarbonImmutable, selesai: CarbonImmutable}|null */
    public function pola(int $tahun, int $bulan, string $posisi, int $n): ?array
    {
        $hari = $posisi === 'akhir' ? $this->kalender->hariKerjaAkhirBulan(KalenderKerja::STAF, $tahun, $bulan, $n) : $this->kalender->hariKerjaAwalBulan(KalenderKerja::STAF, $tahun, $bulan, $n);

        return $hari->isEmpty() ? null : ['mulai' => $hari->first(), 'selesai' => $hari->last()];
    }

    /** @return array{mulai: CarbonImmutable, selesai: CarbonImmutable}|null */
    public function ujian(int $tahun, int $bulan): ?array
    {
        return $this->polaJenis('ujian', $tahun, $bulan);
    }

    /** Pengajuan judul: N hari kerja staf pertama tiap bulan. @return array{mulai: CarbonImmutable, selesai: CarbonImmutable}|null */
    public function judul(int $tahun, int $bulan): ?array
    {
        return $this->polaJenis('judul', $tahun, $bulan);
    }

    /** Pengajuan judul memakai periode (pengaturan admin). */
    public function judulBerperiode(): bool
    {
        return config('simtama.periode_judul', true) && (bool) $this->pengaturan->get('periode.judul.aktif');
    }

    /** @return array{mulai: CarbonImmutable, selesai: CarbonImmutable}|null */
    public function kompre(int $tahun, int $bulan): ?array
    {
        return $this->polaJenis('kompre', $tahun, $bulan);
    }

    /**
     * Ringkasan untuk kartu beranda. `baris` = [judul, ikon, periode|null]; seminar dipecah per jenis bila tanggalnya berbeda.
     */
    public function ringkasan(?CarbonInterface $hariIni = null): array
    {
        $t = CarbonImmutable::parse($hariIni ?? today())->startOfDay();
        $baris = [];
        if ($this->judulBerperiode()) {
            $baris[] = ['Pengajuan judul', 'send', $this->status($this->tampil('judul', $t), $t)];
        }
        $seminar = [];
        foreach (JenisUjian::cases() as $j) {
            $p = $this->tampil('ujian', $t, $j);
            $seminar[$p?->id ?? 0][] = [$j->singkat(), $p];
        }
        foreach ($seminar as $grup) {
            $baris[] = [implode(', ', array_column($grup, 0)), 'layers', $this->status($grup[0][1], $t)];
        }
        $kompre = $this->status($this->tampil('kompre', $t), $t);
        $baris[] = ['Ujian Komprehensif', 'clipboard', $kompre];
        $lanjut = Periode::query()->terjadwal()->where('jenis', 'ujian')->whereDate('buka', '>', $t->toDateString())->orderBy('buka')->first();

        return [
            'hari_ini' => $t,
            'baris' => $baris,
            'ujian' => $this->status($this->tampil('ujian', $t), $t),
            'kompre' => $kompre,
            'berikutnya' => $lanjut ? $lanjut->jenisLabel().' '.$lanjut->rentang() : null,
        ];
    }

    /** Periode yang ditampilkan: sedang dibuka → akan dibuka bulan ini → terakhir bulan ini (ditutup) → berikutnya. */
    protected function tampil(string $jenis, CarbonImmutable $t, ?JenisUjian $j = null): ?Periode
    {
        if ($p = Periode::dibukaUntuk($jenis, $t, $j)) {
            return $p;
        }
        $lanjut = Periode::berikutnyaUntuk($jenis, $t, $j);
        if ($lanjut?->buka->isSameMonth($t)) {
            return $lanjut;
        }

        return Periode::query()->terjadwal()->where(['jenis' => $jenis, 'tahun' => $t->year, 'bulan' => $t->month])->orderByDesc('buka')->get()
            ->first(fn (Periode $p) => $p->melayani($j)) ?? $lanjut;
    }

    /** @return array{mulai: CarbonImmutable, selesai: CarbonImmutable, darurat: ?CarbonImmutable, status: string, kelas: string}|null */
    protected function status(?Periode $periode, CarbonImmutable $t): ?array
    {
        if (! $periode) {
            return null;
        }
        $p = ['mulai' => $periode->buka, 'selesai' => $periode->tutup, 'darurat' => $periode->daruratAktif($t) ? $periode->darurat_sampai : null];

        [$status, $kelas] = match (true) {
            ! empty($p['darurat']) && ! $t->betweenIncluded($p['mulai'], $p['selesai']) => ['Dibuka darurat s.d. '.$p['darurat']->translatedFormat('j M'), 'chip-ok'],
            $t->lt($p['mulai']) => ['Dibuka '.(int) $t->diffInDays($p['mulai']).' hari lagi', 'chip-warn'],
            $t->gt($p['selesai']) => ['Ditutup', 'chip-neutral'],
            default => ['Sedang dibuka', 'chip-ok'],
        };

        return $p + ['status' => $status, 'kelas' => $kelas];
    }
}
