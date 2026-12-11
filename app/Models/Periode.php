<?php

namespace App\Models;

use App\Support\PeriodePendaftaran;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Periode pendaftaran bulanan. Tanggal dihitung dari kalender kerja staf
 * (PeriodePendaftaran) dan disimpan saat pertama kali dibutuhkan, sehingga
 * perubahan pengaturan tidak menggeser periode yang sudah berjalan.
 */
class Periode extends Model
{
    protected $table = 'periode';

    protected $fillable = ['jenis', 'tahun', 'bulan', 'buka', 'tutup'];

    protected function casts(): array
    {
        return ['buka' => 'immutable_date', 'tutup' => 'immutable_date', 'tahun' => 'integer', 'bulan' => 'integer'];
    }

    public function kompre(): HasMany
    {
        return $this->hasMany(KomprePendaftaran::class);
    }

    public static function untuk(string $jenis, int $tahun, int $bulan): ?self
    {
        $hitung = app(PeriodePendaftaran::class);
        $p = $jenis === 'kompre' ? $hitung->kompre($tahun, $bulan) : $hitung->ujian($tahun, $bulan);

        $ada = static::query()->where(compact('jenis', 'tahun', 'bulan'))->first();
        if ($ada) {
            // Periode yang belum dibuka ikut pengaturan terbaru (mis. lama pendaftaran diubah).
            // Yang sudah dibuka tidak bergeser lagi.
            if ($p && today()->lt($ada->buka)
                && ($ada->buka->toDateString() !== $p['mulai']->toDateString() || $ada->tutup->toDateString() !== $p['selesai']->toDateString())) {
                $ada->update(['buka' => $p['mulai']->toDateString(), 'tutup' => $p['selesai']->toDateString()]);
            }

            return $ada;
        }

        if (! $p) {
            return null;
        }

        return static::query()->firstOrCreate(compact('jenis', 'tahun', 'bulan'), [
            'buka' => $p['mulai']->toDateString(), 'tutup' => $p['selesai']->toDateString(),
        ]);
    }

    /** Periode Sempro/Semhas/Sidang (awal bulan) yang sedang dibuka hari ini, atau null. */
    public static function ujianDibuka(?CarbonInterface $hariIni = null): ?self
    {
        $t = CarbonImmutable::parse($hariIni ?? today())->startOfDay();
        $p = static::untuk('ujian', $t->year, $t->month);

        return $p && $p->dibuka($t) ? $p : null;
    }

    /** Periode ujian berikutnya (bulan ini bila belum lewat, atau bulan depan). */
    public static function ujianBerikutnya(?CarbonInterface $hariIni = null): ?self
    {
        $t = CarbonImmutable::parse($hariIni ?? today())->startOfDay();
        $p = static::untuk('ujian', $t->year, $t->month);
        if ($p && $t->lte($p->tutup)) {
            return $p;
        }
        $d = $t->startOfMonth()->addMonth();

        return static::untuk('ujian', $d->year, $d->month);
    }

    public function ujian(): HasMany
    {
        return $this->hasMany(Ujian::class);
    }

    /** Periode Kompre yang sedang dibuka hari ini, atau null. */
    public static function kompreDibuka(?CarbonInterface $hariIni = null): ?self
    {
        $t = CarbonImmutable::parse($hariIni ?? today())->startOfDay();
        $p = static::untuk('kompre', $t->year, $t->month);

        return $p && $p->dibuka($t) ? $p : null;
    }

    /** Periode Kompre berikutnya (bulan ini bila belum lewat, atau bulan depan). */
    public static function kompreBerikutnya(?CarbonInterface $hariIni = null): ?self
    {
        $t = CarbonImmutable::parse($hariIni ?? today())->startOfDay();
        $p = static::untuk('kompre', $t->year, $t->month);
        if ($p && $t->lte($p->tutup)) {
            return $p;
        }
        $d = $t->startOfMonth()->addMonth();

        return static::untuk('kompre', $d->year, $d->month);
    }

    public function dibuka(?CarbonInterface $hariIni = null): bool
    {
        $t = CarbonImmutable::parse($hariIni ?? today())->startOfDay();

        return $t->betweenIncluded($this->buka, $this->tutup);
    }

    public function label(): string
    {
        return CarbonImmutable::create($this->tahun, $this->bulan, 1)->translatedFormat('F Y');
    }

    public function rentang(): string
    {
        return $this->buka->translatedFormat('j M').' – '.$this->tutup->translatedFormat('j M Y');
    }
}
