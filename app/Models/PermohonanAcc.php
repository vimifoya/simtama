<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PermohonanAcc extends Model
{
    public const JENIS = ['acc_proposal' => 'ACC proposal & rekomendasi Seminar Proposal'];

    public const STATUS = ['menunggu' => ['Menunggu persetujuan', 'chip-warn'], 'disetujui' => ['Disetujui', 'chip-ok'], 'ditolak' => ['Dikembalikan', 'chip-bad']];

    protected $table = 'permohonan_acc';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['selesai_at' => 'datetime'];
    }

    public function getRouteKeyName(): string
    {
        return 'kode';
    }

    public function skripsi(): BelongsTo
    {
        return $this->belongsTo(Skripsi::class);
    }

    public function berkas(): BelongsTo
    {
        return $this->belongsTo(Berkas::class);
    }

    public function persetujuan(): HasMany
    {
        return $this->hasMany(Persetujuan::class)->orderByRaw("case peran when 'pu' then 0 when 'pp' then 1 else 2 end");
    }
}
