<?php

namespace App\Models;

use App\Models\Concerns\DicatatLog;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Laporan masalah sistem dari pengguna (atau galat 500 tercatat otomatis), ditangani admin. */
class LaporanMasalah extends Model
{
    use DicatatLog;

    protected string $modulLog = 'laporan';

    protected $table = 'laporan_masalah';

    protected $guarded = ['id'];

    /** status => [label, chip] */
    public const STATUS = [
        'baru' => ['Baru', 'chip-warn'],
        'dilihat' => ['Dilihat', 'chip-info'],
        'diproses' => ['Diproses', 'chip-navy'],
        'menunggu_info' => ['Menunggu info pelapor', 'chip-warn'],
        'selesai' => ['Selesai', 'chip-ok'],
        'ditutup' => ['Ditutup', 'chip-neutral'],
        'tidak_bisa_diulang' => ['Tidak bisa diulang', 'chip-neutral'],
    ];

    /** Status yang masih perlu ditangani admin. */
    public const TERBUKA = ['baru', 'dilihat', 'diproses'];

    /** Status akhir (pelapor bisa membuka lagi selama belum ditutup). */
    public const AKHIR = ['selesai', 'ditutup', 'tidak_bisa_diulang'];

    public const PRIORITAS = [
        'rendah' => ['Rendah', 'chip-neutral'],
        'sedang' => ['Sedang', 'chip-info'],
        'tinggi' => ['Tinggi', 'chip-warn'],
        'darurat' => ['Darurat', 'chip-bad'],
    ];

    protected function casts(): array
    {
        return [
            'otomatis' => 'boolean', 'akun_terdampak' => 'array', 'data' => 'array', 'lampiran' => 'array',
            'terakhir_at' => 'datetime', 'selesai_at' => 'datetime', 'ditutup_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::created(function (self $l) {
            if (! $l->nomor) {
                $l->forceFill(['nomor' => ($l->otomatis ? 'OT-' : 'LM-').str_pad((string) $l->id, 4, '0', STR_PAD_LEFT)])->saveQuietly();
            }
        });
    }

    public function pelapor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function induk(): BelongsTo
    {
        return $this->belongsTo(self::class, 'induk_id');
    }

    public function anak(): HasMany
    {
        return $this->hasMany(self::class, 'induk_id');
    }

    public function tanggapan(): HasMany
    {
        return $this->hasMany(LaporanMasalahTanggapan::class)->oldest('id');
    }

    /** @return Collection<int, Berkas> */
    public function berkasLampiran(): Collection
    {
        return Berkas::query()->whereIn('id', (array) $this->lampiran)->get();
    }

    public function scopeTerbuka(Builder $q): Builder
    {
        return $q->whereIn('status', self::TERBUKA);
    }

    public function label(): string
    {
        return '#'.$this->nomor;
    }

    public function labelStatus(): string
    {
        return self::STATUS[$this->status][0] ?? $this->status;
    }

    public function chipStatus(): string
    {
        return self::STATUS[$this->status][1] ?? 'chip-neutral';
    }

    public function labelPrioritas(): string
    {
        return self::PRIORITAS[$this->prioritas][0] ?? $this->prioritas;
    }

    public function chipPrioritas(): string
    {
        return self::PRIORITAS[$this->prioritas][1] ?? 'chip-neutral';
    }

    /** Status yang dilihat pelapor: laporan yang digabung mengikuti induknya. */
    public function statusTampil(): self
    {
        return $this->induk ?? $this;
    }
}
