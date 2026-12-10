<?php

namespace App\Models;

use App\Support\KredensialPenyimpanan;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

class Berkas extends Model
{
    use SoftDeletes;

    protected $table = 'berkas';

    protected $fillable = [
        'uuid', 'disk', 'path', 'nama_asli', 'mime', 'ukuran', 'sha256', 'pemilik_type', 'pemilik_id', 'diunggah_oleh',
    ];

    protected function casts(): array
    {
        return ['ukuran' => 'integer'];
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    public function pemilik(): MorphTo
    {
        return $this->morphTo();
    }

    public function pengunggah(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diunggah_oleh');
    }

    /** Disk diambil dari kolom `disk`, bukan dari disk aktif saat ini. */
    public function storage(): Filesystem
    {
        app(KredensialPenyimpanan::class)->terapkan();

        return Storage::disk($this->disk);
    }

    public function ukuranTerbaca(): string
    {
        $b = $this->ukuran;
        foreach (['B', 'KB', 'MB', 'GB'] as $u) {
            if ($b < 1024 || $u === 'GB') {
                return round($b, 1).' '.$u;
            }
            $b /= 1024;
        }

        return $b.' B';
    }
}
