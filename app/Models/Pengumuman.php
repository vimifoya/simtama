<?php

namespace App\Models;

use App\Models\Concerns\DicatatLog;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Pengumuman extends Model
{
    use DicatatLog;

    protected string $modulLog = 'informasi';

    public const KATEGORI = ['umum' => 'Umum', 'periode' => 'Periode pendaftaran', 'jadwal' => 'Jadwal ujian', 'panduan' => 'Panduan'];

    protected $table = 'pengumuman';

    protected $fillable = [
        'judul', 'slug', 'kategori', 'isi', 'disematkan', 'status', 'terbit_pada', 'tampil_sampai', 'otomatis', 'dibuat_oleh',
    ];

    protected function casts(): array
    {
        return [
            'disematkan' => 'boolean',
            'otomatis' => 'boolean',
            'terbit_pada' => 'datetime',
            'tampil_sampai' => 'date',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibuat_oleh');
    }

    /** Pengumuman yang tampil di beranda publik saat ini. */
    public function scopeTampil(Builder $q): void
    {
        $q->where('status', 'terbit')
            ->where(fn ($w) => $w->whereNull('terbit_pada')->orWhere('terbit_pada', '<=', now()))
            ->where(fn ($w) => $w->whereNull('tampil_sampai')->orWhereDate('tampil_sampai', '>=', today()));
    }
}
