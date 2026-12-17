<?php

namespace App\Models;

use App\Enums\Jalur;
use App\Models\Concerns\DicatatLog;
use App\Models\Concerns\PunyaTokenJudul;
use App\Services\LayananTawaran;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Judul/topik yang ditawarkan dosen (lihat App\Services\LayananTawaran). */
class TawaranJudul extends Model
{
    use DicatatLog;

    protected string $modulLog = 'judul';

    use PunyaTokenJudul;

    protected $table = 'tawaran_judul';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['jalur' => Jalur::class, 'terbuka' => 'boolean', 'kuota' => 'integer', 'diacc_at' => 'datetime', 'diajukan_at' => 'datetime'];
    }

    public function dosen(): BelongsTo
    {
        return $this->belongsTo(Dosen::class);
    }

    public function pengacc(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diacc_oleh');
    }

    public function statusLabel(): string
    {
        return LayananTawaran::STATUS[$this->status][0] ?? $this->status;
    }

    public function statusChip(): string
    {
        return LayananTawaran::STATUS[$this->status][1] ?? 'chip-neutral';
    }

    public function minat(): HasMany
    {
        return $this->hasMany(MinatTawaran::class);
    }

    public function scopeTampil(Builder $q): void
    {
        $q->where('terbuka', true)->where('status', 'tayang');
    }

    /** Jumlah mahasiswa terpilih (memakai withCount 'terpilih' bila dimuat). */
    public function terisi(): int
    {
        return (int) ($this->terpilih_count ?? $this->minat()->where('status', 'dipilih')->count());
    }

    public function penuh(): bool
    {
        return $this->terisi() >= $this->kuota;
    }
}
