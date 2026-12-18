<?php

namespace App\Support;

use App\Models\HariLibur;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * Dua kalender hari kerja yang diatur terpisah:
 *  - staf  (default Senin–Kamis): periode pendaftaran, verifikasi berkas
 *  - dosen (default Senin–Jumat): slot, jadwal ujian, H-3 naskah, pengingat
 * Hari libur di tabel `hari_libur` berlaku untuk keduanya.
 */
class KalenderKerja
{
    public const STAF = 'staf';

    public const DOSEN = 'dosen';

    /** @var array<string, true>|null */
    protected ?array $libur = null;

    public function __construct(protected Pengaturan $pengaturan) {}

    /** @return list<int> */
    public function hariKerja(string $kalender): array
    {
        return array_map('intval', (array) $this->pengaturan->get("kalender.$kalender.hari_kerja", []));
    }

    public function isHariKerja(string $kalender, CarbonInterface $tanggal): bool
    {
        return in_array($tanggal->dayOfWeekIso, $this->hariKerja($kalender), true)
            && ! $this->isLibur($tanggal);
    }

    public function isLibur(CarbonInterface $tanggal): bool
    {
        $this->libur ??= HariLibur::query()->pluck('tanggal')
            ->mapWithKeys(fn ($t) => [CarbonImmutable::parse($t)->toDateString() => true])->all();

        return isset($this->libur[$tanggal->toDateString()]);
    }

    /** Maju (atau mundur bila $n negatif) sejumlah hari kerja. */
    public function tambahHariKerja(string $kalender, CarbonInterface $dari, int $n): CarbonImmutable
    {
        $this->pastikanAdaHariKerja($kalender);
        $t = CarbonImmutable::parse($dari)->startOfDay();
        $langkah = $n >= 0 ? 1 : -1;
        $sisa = abs($n);
        while ($sisa > 0) {
            $t = $t->addDays($langkah);
            if ($this->isHariKerja($kalender, $t)) {
                $sisa--;
            }
        }

        return $t;
    }

    /** N hari kerja pertama dalam bulan (mis. periode daftar Sempro/Semhas/Sidang). */
    public function hariKerjaAwalBulan(string $kalender, int $tahun, int $bulan, int $n): Collection
    {
        $this->pastikanAdaHariKerja($kalender);
        $t = CarbonImmutable::create($tahun, $bulan, 1);
        $hasil = collect();
        while ($hasil->count() < $n && $t->month === $bulan) {
            if ($this->isHariKerja($kalender, $t)) {
                $hasil->push($t);
            }
            $t = $t->addDay();
        }

        return $hasil;
    }

    /** N hari kerja terakhir dalam bulan (mis. periode daftar Kompre). */
    public function hariKerjaAkhirBulan(string $kalender, int $tahun, int $bulan, int $n): Collection
    {
        $this->pastikanAdaHariKerja($kalender);
        $t = CarbonImmutable::create($tahun, $bulan, 1)->endOfMonth()->startOfDay();
        $hasil = collect();
        while ($hasil->count() < $n && $t->month === $bulan) {
            if ($this->isHariKerja($kalender, $t)) {
                $hasil->prepend($t);
            }
            $t = $t->subDay();
        }

        return $hasil;
    }

    /** Hitung batas revisi dari tanggal pengumuman hasil sesuai pengaturan admin. */
    public function batasRevisi(string $statusHasil, CarbonInterface $dari): ?CarbonImmutable
    {
        $hari = match ($statusHasil) {
            'minor' => (int) $this->pengaturan->get('revisi.minor_hari'),
            'major' => (int) $this->pengaturan->get('revisi.major_hari'),
            default => null,
        };
        if ($hari === null) {
            return null;
        }

        return $this->pengaturan->get('revisi.satuan') === 'kerja_dosen'
            ? $this->tambahHariKerja(self::DOSEN, $dari, $hari)
            : CarbonImmutable::parse($dari)->addDays($hari);
    }

    protected function pastikanAdaHariKerja(string $kalender): void
    {
        if ($this->hariKerja($kalender) === []) {
            throw new \RuntimeException("Kalender $kalender tidak punya hari kerja.");
        }
    }
}
