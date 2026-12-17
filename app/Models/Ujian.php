<?php

namespace App\Models;

use App\Enums\HasilUjian;
use App\Enums\Jalur;
use App\Enums\JenisUjian;
use App\Enums\StatusUjian;
use App\Models\Concerns\DicatatLog;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/** Satu seminar/sidang: Sempro, Semhas, atau Sidang (percobaan_ke untuk ujian ulang). */
class Ujian extends Model
{
    use DicatatLog;

    protected string $modulLog = 'ujian';

    protected $table = 'ujian';

    protected $guarded = ['id'];

    protected $hidden = ['qr_rahasia'];

    public const PERAN = [
        'pu' => 'Pembimbing Utama',
        'pp' => 'Pembimbing Pendamping',
        'ketua' => 'Ketua Penguji',
        'anggota' => 'Anggota Penguji',
    ];

    protected static function booted(): void
    {
        static::creating(fn (self $u) => $u->kode ??= (string) Str::uuid());
    }

    protected function casts(): array
    {
        return [
            'jenis' => JenisUjian::class, 'jalur' => Jalur::class, 'status' => StatusUjian::class, 'hasil' => HasilUjian::class,
            'jadwal_mulai' => 'datetime', 'jadwal_selesai' => 'datetime', 'naskah_diserahkan_at' => 'datetime',
            'batas_revisi' => 'date', 'diverifikasi_at' => 'datetime', 'dikunci_at' => 'datetime', 'revisi_selesai_at' => 'datetime',
            'nilai' => 'decimal:2', 'nilai_artikel' => 'decimal:2', 'qr_aktif' => 'boolean', 'data_migrasi' => 'boolean', 'rubrik' => 'array',
            'draf_mulai' => 'datetime', 'diubah_at' => 'datetime', 'ditunda_at' => 'datetime',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'id';
    }

    public function skripsi(): BelongsTo
    {
        return $this->belongsTo(Skripsi::class);
    }

    public function periode(): BelongsTo
    {
        return $this->belongsTo(Periode::class);
    }

    public function dosen(): HasMany
    {
        return $this->hasMany(UjianDosen::class)->orderByRaw("case peran when 'ketua' then 1 when 'anggota' then 2 when 'pu' then 3 else 4 end");
    }

    public function riwayatJadwal(): HasMany
    {
        return $this->hasMany(RiwayatJadwal::class)->latest('id');
    }

    public function berkas(): HasMany
    {
        return $this->hasMany(UjianBerkas::class);
    }

    public function audiens(): HasMany
    {
        return $this->hasMany(KehadiranAudiens::class);
    }

    public function revisi(): HasMany
    {
        return $this->hasMany(RevisiUjian::class)->orderByDesc('versi');
    }

    public function peranDosen(?Dosen $d): ?UjianDosen
    {
        return $d ? $this->dosen->firstWhere('dosen_id', $d->id) : null;
    }

    public function penguji(string $peran): ?UjianDosen
    {
        return $this->dosen->firstWhere('peran', $peran);
    }

    public function jumlahLuring(): int
    {
        return $this->dosen->where('kehadiran', 'luring')->count();
    }

    public function judulLengkap(): string
    {
        return $this->jenis->label().($this->percobaan_ke > 1 ? ' (ulang ke-'.($this->percobaan_ke - 1).')' : '');
    }

    public function scopeBerjalan(Builder $q): void
    {
        $q->whereIn('status', StatusUjian::berjalanSemua());
    }

    /** Ujian yang melibatkan dosen ini (pembimbing atau penguji). */
    public function scopeUntukDosen(Builder $q, Dosen $d): void
    {
        $q->whereHas('dosen', fn ($w) => $w->where('dosen_id', $d->id));
    }

    /** Selesai dengan hasil minor/major dan revisi belum disetujui semua. */
    public function baScan(): BelongsTo
    {
        return $this->belongsTo(Berkas::class, 'ba_scan_id');
    }

    public function dalamRevisi(): bool
    {
        return $this->status === StatusUjian::Selesai && $this->hasil && $this->hasil !== HasilUjian::Ulang;
    }
}
