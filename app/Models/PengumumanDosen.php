<?php

namespace App\Models;

use App\Models\Concerns\DicatatLog;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/** Pengumuman dosen untuk mahasiswa bimbingannya (penerima ditetapkan saat dibuat). */
class PengumumanDosen extends Model
{
    use DicatatLog;

    protected string $modulLog = 'informasi';

    public const SASARAN = [
        'semua' => 'Semua mahasiswa bimbingan',
        'skripsi' => 'Bimbingan skripsi (PU/PP)',
        'wali' => 'Mahasiswa wali (PA)',
        'pilih' => 'Mahasiswa tertentu',
    ];

    protected $table = 'pengumuman_dosen';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['tayang_sampai' => 'date', 'disematkan' => 'boolean'];
    }

    public function dosen(): BelongsTo
    {
        return $this->belongsTo(Dosen::class);
    }

    public function lampiran(): BelongsTo
    {
        return $this->belongsTo(Berkas::class, 'lampiran_id');
    }

    public function penerima(): BelongsToMany
    {
        return $this->belongsToMany(Mahasiswa::class, 'pengumuman_dosen_penerima');
    }

    public function scopeTayang(Builder $q): void
    {
        $q->where(fn ($w) => $w->whereNull('tayang_sampai')->orWhereDate('tayang_sampai', '>=', today()));
    }

    public function tayang(): bool
    {
        return ! $this->tayang_sampai || ! $this->tayang_sampai->lt(today());
    }

    public function sasaranLabel(): string
    {
        return self::SASARAN[$this->sasaran] ?? $this->sasaran;
    }
}
