<?php

namespace App\Models;

use App\Models\Concerns\DicatatLog;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MinatTawaran extends Model
{
    use DicatatLog;

    protected string $modulLog = 'judul';

    protected $table = 'minat_tawaran';

    protected $guarded = ['id'];

    public const STATUS = [
        'menunggu' => ['Menunggu dosen', 'chip-warn'],
        'dipilih' => ['Dipilih', 'chip-ok'],
        'ditolak' => ['Tidak dipilih', 'chip-bad'],
        'batal' => ['Dibatalkan', 'chip-neutral'],
    ];

    protected function casts(): array
    {
        return ['diputuskan_at' => 'datetime'];
    }

    public function tawaran(): BelongsTo
    {
        return $this->belongsTo(TawaranJudul::class, 'tawaran_judul_id');
    }

    public function mahasiswa(): BelongsTo
    {
        return $this->belongsTo(Mahasiswa::class);
    }

    public function scopeAktif(Builder $q): void
    {
        $q->whereIn('status', ['menunggu', 'dipilih']);
    }

    public function statusLabel(): string
    {
        return self::STATUS[$this->status][0] ?? $this->status;
    }

    public function statusChip(): string
    {
        return self::STATUS[$this->status][1] ?? 'chip-neutral';
    }
}
