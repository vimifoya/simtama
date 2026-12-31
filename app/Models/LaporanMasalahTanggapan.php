<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Tanggapan berurutan pada satu laporan masalah (admin ↔ pelapor). */
class LaporanMasalahTanggapan extends Model
{
    protected $table = 'laporan_masalah_tanggapan';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['dari_admin' => 'boolean'];
    }

    public function laporan(): BelongsTo
    {
        return $this->belongsTo(LaporanMasalah::class, 'laporan_masalah_id');
    }

    public function pengirim(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
