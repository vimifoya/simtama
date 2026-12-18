<?php

namespace App\Models;

use App\Models\Concerns\DicatatLog;
use App\Support\PeriodePendaftaran;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Periode pendaftaran bulanan. Tanggal dihitung dari kalender kerja staf
 * (PeriodePendaftaran) dan disimpan saat pertama kali dibutuhkan, sehingga
 * perubahan pengaturan tidak menggeser periode yang sudah berjalan.
 */
class Periode extends Model
{
    use DicatatLog;

    protected string $modulLog = 'periode';

    protected $table = 'periode';

    protected $fillable = ['jenis', 'tahun', 'bulan', 'buka', 'tutup', 'batas_proses', 'darurat_sampai', 'darurat_alasan', 'darurat_oleh'];

    protected function casts(): array
    {
        return ['buka' => 'immutable_date', 'tutup' => 'immutable_date', 'batas_proses' => 'immutable_date', 'darurat_sampai' => 'immutable_date', 'tahun' => 'integer', 'bulan' => 'integer'];
    }

    public function daruratOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'darurat_oleh');
    }

    public function kompre(): HasMany
    {
        return $this->hasMany(KomprePendaftaran::class);
    }

    public static function untuk(string $jenis, int $tahun, int $bulan): ?self
    {
        $hitung = app(PeriodePendaftaran::class);
        $p = match ($jenis) {
            'kompre' => $hitung->kompre($tahun, $bulan),
            'judul' => $hitung->judul($tahun, $bulan),
            default => $hitung->ujian($tahun, $bulan),
        };

        $ada = static::query()->where(compact('jenis', 'tahun', 'bulan'))->first();
        if ($ada) {
            if ($p) {
                $ada->ikutiPengaturan($p['mulai'], $p['selesai']);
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

    /**
     * Menyesuaikan periode tersimpan dengan pengaturan terbaru (mis. lama pendaftaran diubah):
     *  - belum dibuka: tanggal buka & tutup ikut pengaturan;
     *  - tanggal buka baru masih di depan (Kompre akhir bulan dipersingkat): buka & tutup ikut, periode tertutup sampai tanggal buka baru;
     *  - diperpanjang: tanggal tutup ikut selama belum lewat dan belum ada ujian yang dijadwalkan (periode bisa terbuka lagi);
     *  - dipersingkat saat masih dibuka: tanggal tutup langsung ikut (boleh langsung tertutup); tanggal tutup lama
     *    disimpan di `batas_proses` sehingga pendaftar yang sudah masuk tetap diproses (bisa memperbaiki berkas,
     *    tidak gugur) sampai tanggal itu. Untuk hal mendesak staf memakai buka darurat.
     */
    protected function ikutiPengaturan(CarbonInterface $mulai, CarbonInterface $selesai): void
    {
        $hariIni = today();

        if ($hariIni->lt($this->buka)) {
            if (! $this->buka->isSameDay($mulai) || ! $this->tutup->isSameDay($selesai)) {
                $this->update(['buka' => $mulai->toDateString(), 'tutup' => $selesai->toDateString()]);
            }

            return;
        }

        // Kompre (akhir bulan) dipersingkat: yang bergeser tanggal bukanya. Bila tanggal buka baru masih di depan,
        // periode langsung tertutup lagi sampai tanggal itu; pendaftar yang sudah masuk tetap diproses.
        if ($mulai->gt($hariIni) && $mulai->gt($this->buka)) {
            $this->update(['buka' => $mulai->toDateString(), 'tutup' => $selesai->toDateString(),
                'batas_proses' => collect([$this->tutup, $this->batas_proses])->filter()->max()->toDateString()]);

            return;
        }

        if ($this->tutup->isSameDay($selesai)) {
            return;
        }

        if ($selesai->gt($this->tutup)) {
            // Diperpanjang: periode dibuka (lagi) selama tanggal tutup baru belum lewat dan belum ada ujian yang dijadwalkan.
            if ($hariIni->gt($selesai) || ($this->jenis === 'ujian' && $this->ujian()->whereNotNull('jadwal_mulai')->exists())) {
                return;
            }
            $this->update(['tutup' => $selesai->toDateString()]);

            return;
        }

        // Dipersingkat saat masih dibuka: langsung ikut (boleh langsung tertutup), pendaftar yang sudah masuk
        // tetap diproses sampai tanggal tutup lama (`batas_proses`).
        if ($hariIni->gt($this->tutup)) {
            return;
        }
        $this->update([
            'tutup' => $selesai->toDateString(),
            'batas_proses' => ($this->batas_proses && $this->batas_proses->gt($this->tutup) ? $this->batas_proses : $this->tutup)->toDateString(),
        ]);
    }

    /** Buka darurat sedang berlaku pada tanggal ini. */
    public function daruratAktif(?CarbonInterface $hariIni = null): bool
    {
        $t = CarbonImmutable::parse($hariIni ?? today())->startOfDay();

        return $this->darurat_sampai !== null && $t->lte($this->darurat_sampai);
    }

    /** Tanggal terakhir pendaftaran baru diterima (tutup normal atau buka darurat). */
    public function akhirDaftar(): CarbonImmutable
    {
        return $this->darurat_sampai && $this->darurat_sampai->gt($this->tutup) ? $this->darurat_sampai : $this->tutup;
    }

    /** Tanggal terakhir pendaftar yang sudah masuk boleh melengkapi berkas sebelum gugur. */
    public function batasProses(): CarbonImmutable
    {
        return collect([$this->tutup, $this->batas_proses, $this->darurat_sampai])->filter()->max();
    }

    /** Pendaftaran yang sudah masuk di periode ini masih boleh dilengkapi/diperbaiki. */
    public function masihDiproses(?CarbonInterface $hariIni = null): bool
    {
        $t = CarbonImmutable::parse($hariIni ?? today())->startOfDay();

        return $t->lte($this->batasProses());
    }

    /**
     * Periode yang dipakai formulir mahasiswa: periode pendaftaran yang sudah masuk (diajukan/perbaikan)
     * selama masih diproses, walau pendaftaran baru sudah ditutup; selain itu periode yang sedang dibuka.
     */
    public static function untukPendaftar(string $jenis, ?Model $pendaftaran): ?self
    {
        $p = $pendaftaran?->periode;
        $berjalan = $pendaftaran && in_array($pendaftaran->status?->value, ['diajukan', 'perbaikan'], true);
        if ($berjalan && $p && $p->masihDiproses()) {
            return $p;
        }

        return $jenis === 'kompre' ? static::kompreDibuka() : static::ujianDibuka();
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
        if ($p && $t->lte($p->akhirDaftar())) {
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
        if ($p && $t->lte($p->akhirDaftar())) {
            return $p;
        }
        $d = $t->startOfMonth()->addMonth();

        return static::untuk('kompre', $d->year, $d->month);
    }

    /** Periode jenis ini yang sedang dibuka hari ini, atau null. */
    public static function dibukaUntuk(string $jenis, ?CarbonInterface $hariIni = null): ?self
    {
        $t = CarbonImmutable::parse($hariIni ?? today())->startOfDay();
        $p = static::untuk($jenis, $t->year, $t->month);

        return $p && $p->dibuka($t) ? $p : null;
    }

    /** Periode jenis ini berikutnya (bulan ini bila belum lewat, atau bulan depan). */
    public static function berikutnyaUntuk(string $jenis, ?CarbonInterface $hariIni = null): ?self
    {
        $t = CarbonImmutable::parse($hariIni ?? today())->startOfDay();
        $p = static::untuk($jenis, $t->year, $t->month);
        if ($p && $t->lte($p->akhirDaftar())) {
            return $p;
        }
        $d = $t->startOfMonth()->addMonth();

        return static::untuk($jenis, $d->year, $d->month);
    }

    public function pengajuanJudul(): HasMany
    {
        return $this->hasMany(PengajuanJudul::class);
    }

    public function dibuka(?CarbonInterface $hariIni = null): bool
    {
        $t = CarbonImmutable::parse($hariIni ?? today())->startOfDay();

        return $t->betweenIncluded($this->buka, $this->tutup) || $this->daruratAktif($t);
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
