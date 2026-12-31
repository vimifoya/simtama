<?php

namespace App\Models;

use App\Enums\JenisUjian;
use App\Models\Concerns\DicatatLog;
use App\Support\PeriodePendaftaran;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Periode pendaftaran (jenis judul | kompre | ujian). Diisi admin/staf di kalender pendaftaran (LayananPeriode):
 * tanggal bebas, boleh beberapa per bulan, periode ujian bisa khusus jenis tertentu (`untuk`, null = semua).
 * `sumber`: manual (kalender), otomatis (dihitung dari pola saat pengaturan `periode.otomatis` menyala, ikut pengaturan),
 * arsip (hanya wadah data lama, tidak pernah membuka pendaftaran).
 */
class Periode extends Model
{
    use DicatatLog;

    protected string $modulLog = 'periode';

    protected $table = 'periode';

    protected $fillable = ['jenis', 'tahun', 'bulan', 'buka', 'tutup', 'batas_proses', 'darurat_sampai', 'darurat_alasan', 'darurat_oleh',
        'nama', 'untuk', 'sumber', 'pelaksanaan_dari', 'pelaksanaan_sampai', 'catatan'];

    protected function casts(): array
    {
        return ['buka' => 'immutable_date', 'tutup' => 'immutable_date', 'batas_proses' => 'immutable_date', 'darurat_sampai' => 'immutable_date', 'tahun' => 'integer', 'bulan' => 'integer',
            'untuk' => 'array', 'pelaksanaan_dari' => 'immutable_date', 'pelaksanaan_sampai' => 'immutable_date'];
    }

    public function daruratOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'darurat_oleh');
    }

    public function kompre(): HasMany
    {
        return $this->hasMany(KomprePendaftaran::class);
    }

    /** Bulan tanpa periode dibentuk sendiri dari pola pengaturan (bawaan mati: kalender diisi staf). Tes menyalakannya lewat config. */
    public static function otomatis(): bool
    {
        return (bool) (config('simtama.periode_otomatis') ?? pengaturan('periode.otomatis'));
    }

    /** Periode yang benar-benar dijadwalkan (bukan wadah arsip). */
    public function scopeTerjadwal(Builder $q): Builder
    {
        return $q->where('sumber', '!=', 'arsip');
    }

    /** Periode jenis ini pada bulan tersebut (yang sedang dibuka didahulukan), atau null bila belum dijadwalkan. */
    public static function untuk(string $jenis, int $tahun, int $bulan): ?self
    {
        $semua = static::query()->terjadwal()->where(compact('jenis', 'tahun', 'bulan'))->orderBy('buka')->get();
        $ada = $semua->first(fn (self $x) => $x->dibuka()) ?? $semua->first();
        if (! static::otomatis()) {
            return $ada;
        }

        $hitung = app(PeriodePendaftaran::class);
        $p = match ($jenis) {
            'kompre' => $hitung->kompre($tahun, $bulan),
            'judul' => $hitung->judul($tahun, $bulan),
            default => $hitung->ujian($tahun, $bulan),
        };
        if ($ada) {
            if ($p && $ada->sumber === 'otomatis') {
                $ada->ikutiPengaturan($p['mulai'], $p['selesai']);
            }

            return $ada;
        }

        return $p ? static::query()->create(compact('jenis', 'tahun', 'bulan') + [
            'buka' => $p['mulai']->toDateString(), 'tutup' => $p['selesai']->toDateString(), 'sumber' => 'otomatis',
        ]) : null;
    }

    /** Wadah periode untuk data lama (migrasi, Kompre sebelum SIMTAMA): pakai yang ada, atau buat baris arsip yang tidak membuka pendaftaran. */
    public static function arsip(string $jenis, int $tahun, int $bulan): self
    {
        $awal = CarbonImmutable::create($tahun, $bulan, 1);

        return static::untuk($jenis, $tahun, $bulan)
            ?? static::query()->firstOrCreate(compact('jenis', 'tahun', 'bulan') + ['sumber' => 'arsip'], ['buka' => $awal->toDateString(), 'tutup' => $awal->endOfMonth()->toDateString()]);
    }

    /** Periode ini menerima pendaftaran jenis seminar tersebut. */
    public function melayani(?JenisUjian $j): bool
    {
        return $j === null || $this->untuk === null || in_array($j->value, $this->untuk, true);
    }

    /** "Sempro, Semhas, Sidang" sesuai isi periode; untuk jenis lain nama pendaftarannya. */
    public function jenisLabel(): string
    {
        return match ($this->jenis) {
            'judul' => 'Pengajuan judul',
            'kompre' => 'Kompre',
            default => collect(JenisUjian::cases())->filter(fn ($j) => $this->melayani($j))->map->singkat()->implode(', '),
        };
    }

    public function jumlahPendaftar(): int
    {
        return match ($this->jenis) {
            'judul' => $this->pengajuanJudul()->count(),
            'kompre' => $this->kompre()->count(),
            default => $this->ujian()->count(),
        };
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
    public static function untukPendaftar(string $jenis, ?Model $pendaftaran, ?JenisUjian $ujian = null): ?self
    {
        $p = $pendaftaran?->periode;
        $berjalan = $pendaftaran && in_array($pendaftaran->status?->value, ['diajukan', 'perbaikan'], true);
        if ($berjalan && $p && $p->masihDiproses()) {
            return $p;
        }

        return static::dibukaUntuk($jenis, null, $ujian);
    }

    public static function ujianDibuka(?JenisUjian $ujian = null): ?self
    {
        return static::dibukaUntuk('ujian', null, $ujian);
    }

    public static function ujianBerikutnya(?JenisUjian $ujian = null): ?self
    {
        return static::berikutnyaUntuk('ujian', null, $ujian);
    }

    public static function kompreDibuka(): ?self
    {
        return static::dibukaUntuk('kompre');
    }

    public static function kompreBerikutnya(): ?self
    {
        return static::berikutnyaUntuk('kompre');
    }

    /** Pastikan periode bulan ini & bulan depan terbentuk pada mode otomatis. */
    protected static function siapkan(string $jenis, CarbonImmutable $t): void
    {
        if (static::otomatis()) {
            $d = $t->startOfMonth()->addMonth();
            static::untuk($jenis, $t->year, $t->month);
            static::untuk($jenis, $d->year, $d->month);
        }
    }

    /** Periode jenis ini yang sedang dibuka hari ini (untuk jenis seminar tertentu bila diisi), atau null. */
    public static function dibukaUntuk(string $jenis, ?CarbonInterface $hariIni = null, ?JenisUjian $ujian = null): ?self
    {
        $t = CarbonImmutable::parse($hariIni ?? today())->startOfDay();
        static::siapkan($jenis, $t);
        $tgl = $t->toDateString();

        return static::query()->terjadwal()->where('jenis', $jenis)
            ->where(fn ($q) => $q->where(fn ($r) => $r->whereDate('buka', '<=', $tgl)->whereDate('tutup', '>=', $tgl))->orWhereDate('darurat_sampai', '>=', $tgl))
            ->orderByDesc('buka')->get()->first(fn (self $p) => $p->melayani($ujian));
    }

    /** Periode jenis ini yang sedang dibuka atau berikutnya, atau null bila kalender belum diisi. */
    public static function berikutnyaUntuk(string $jenis, ?CarbonInterface $hariIni = null, ?JenisUjian $ujian = null): ?self
    {
        $t = CarbonImmutable::parse($hariIni ?? today())->startOfDay();
        static::siapkan($jenis, $t);
        $tgl = $t->toDateString();

        return static::query()->terjadwal()->where('jenis', $jenis)
            ->where(fn ($q) => $q->whereDate('tutup', '>=', $tgl)->orWhereDate('darurat_sampai', '>=', $tgl))
            ->orderBy('buka')->get()->first(fn (self $p) => $p->melayani($ujian));
    }

    public function ujian(): HasMany
    {
        return $this->hasMany(Ujian::class);
    }

    public function pengajuanJudul(): HasMany
    {
        return $this->hasMany(PengajuanJudul::class);
    }

    public function dibuka(?CarbonInterface $hariIni = null): bool
    {
        $t = CarbonImmutable::parse($hariIni ?? today())->startOfDay();

        return $this->sumber !== 'arsip' && ($t->betweenIncluded($this->buka, $this->tutup) || $this->daruratAktif($t));
    }

    public function label(): string
    {
        return $this->nama ?: $this->labelBulan();
    }

    protected function labelBulan(): string
    {
        return CarbonImmutable::create($this->tahun, $this->bulan, 1)->translatedFormat('F Y');
    }

    /** Nama "Juli 2026 (2)" dibuat sistem, bukan diketik staf. */
    public function namaBuatan(): bool
    {
        return $this->nama !== null && preg_match('/^'.preg_quote($this->labelBulan(), '/').' \(\d+\)$/', $this->nama) === 1;
    }

    public function rentang(): string
    {
        return $this->buka->translatedFormat($this->buka->year === $this->tutup->year ? 'j M' : 'j M Y').' – '.$this->tutup->translatedFormat('j M Y');
    }
}
