<?php

namespace App\Models;

use App\Models\Concerns\DicatatLog;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Pengajuan data akademik (SKS, IPK, D/E + transkrip) oleh mahasiswa reguler, disahkan Dosen PA. */
class DataAkademik extends Model
{
    use DicatatLog;

    protected string $modulLog = 'akademik';

    public const STATUS = [
        'menunggu' => ['Menunggu pengesahan', 'chip-warn'],
        'sah' => ['Sah', 'chip-ok'],
        'ditolak' => ['Dikembalikan', 'chip-bad'],
        'diganti' => ['Diganti', 'chip-neutral'],
    ];

    public const PERAN = [
        'pa' => 'Dosen PA',
        'koordinator-skripsi' => 'Koordinator Skripsi',
        'koordinator-prodi' => 'Koordinator Prodi',
        'staf' => 'Staf Prodi',
        'admin' => 'Admin',
    ];

    protected $table = 'data_akademik';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['ipk' => 'decimal:2', 'sks_lulus' => 'integer', 'ada_de' => 'boolean', 'isian_awal' => 'array', 'mk_pilihan' => 'array', 'diputuskan_at' => 'datetime', 'diingatkan_at' => 'datetime'];
    }

    public function mahasiswa(): BelongsTo
    {
        return $this->belongsTo(Mahasiswa::class);
    }

    public function transkrip(): BelongsTo
    {
        return $this->belongsTo(Berkas::class, 'transkrip_id');
    }

    public function pemutus(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diputuskan_oleh');
    }

    public function scopeMenunggu(Builder $q): void
    {
        $q->where('status', 'menunggu');
    }

    public function statusLabel(): string
    {
        return self::STATUS[$this->status][0] ?? $this->status;
    }

    public function statusChip(): string
    {
        return self::STATUS[$this->status][1] ?? 'chip-neutral';
    }

    public function peranLabel(): ?string
    {
        return $this->peran_pengesah ? (self::PERAN[$this->peran_pengesah] ?? $this->peran_pengesah) : null;
    }
}
