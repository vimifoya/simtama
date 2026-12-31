<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Versi jadwal ujian: diterbitkan, dipindah, diubah daring/hibrid, tetap jalan dengan dosen berhalangan, ditunda. */
class RiwayatJadwal extends Model
{
    protected $table = 'riwayat_jadwal';

    protected $guarded = ['id'];

    public const TINDAKAN = [
        'terbit' => 'Diterbitkan',
        'pindah' => 'Pindah waktu/ruang',
        'daring' => 'Ubah ke daring/hibrid',
        'tetap' => 'Tetap jalan (dosen berhalangan)',
        'tunda' => 'Ditunda',
    ];

    protected function casts(): array
    {
        return ['mulai_lama' => 'datetime', 'mulai_baru' => 'datetime', 'data' => 'array'];
    }

    public function ujian(): BelongsTo
    {
        return $this->belongsTo(Ujian::class);
    }

    public function pengubah(): BelongsTo
    {
        return $this->belongsTo(User::class, 'oleh');
    }

    public function label(): string
    {
        return self::TINDAKAN[$this->tindakan] ?? $this->tindakan;
    }
}
