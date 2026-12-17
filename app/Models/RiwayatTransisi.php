<?php

namespace App\Models;

use App\Models\Concerns\DicatatLog;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Formulir riwayat skripsi mahasiswa transisi (lihat App\Services\LayananTransisi). */
class RiwayatTransisi extends Model
{
    use DicatatLog;

    protected string $modulLog = 'transisi';

    protected $table = 'riwayat_transisi';

    protected $guarded = ['id'];

    public const STATUS = [
        'draf' => ['Draf', 'chip-neutral'],
        'dikirim' => ['Menunggu verifikasi', 'chip-warn'],
        'ditolak' => ['Perlu diperbaiki', 'chip-bad'],
        'sah' => ['Terverifikasi', 'chip-ok'],
    ];

    protected function casts(): array
    {
        return ['isi' => 'array', 'berkas' => 'array', 'dikirim_at' => 'datetime', 'diverifikasi_at' => 'datetime', 'langkah' => 'integer'];
    }

    public function mahasiswa(): BelongsTo
    {
        return $this->belongsTo(Mahasiswa::class);
    }

    public function skripsi(): BelongsTo
    {
        return $this->belongsTo(Skripsi::class);
    }

    public function verifikator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diverifikasi_oleh');
    }

    public function scopeBelumSah(Builder $q): void
    {
        $q->where('status', '!=', 'sah');
    }

    public function statusLabel(): string
    {
        return self::STATUS[$this->status][0] ?? $this->status;
    }

    public function statusChip(): string
    {
        return self::STATUS[$this->status][1] ?? 'chip-neutral';
    }

    public function bisaDiubahMahasiswa(): bool
    {
        return in_array($this->status, ['draf', 'ditolak'], true);
    }

    public function nilai(string $kunci, mixed $bawaan = null): mixed
    {
        return data_get($this->isi ?? [], $kunci, $bawaan);
    }

    public function berkasId(string $kunci): ?int
    {
        return ($this->berkas ?? [])[$kunci] ?? null;
    }
}
