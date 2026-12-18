<?php

namespace App\Models;

use App\Enums\FaseBimbingan;
use App\Models\Concerns\DicatatLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BimbinganLog extends Model
{
    use DicatatLog;

    protected string $modulLog = 'bimbingan';

    public const STATUS = ['menunggu' => ['Menunggu', 'chip-warn'], 'disetujui' => ['Disetujui', 'chip-ok'], 'ditolak' => ['Ditolak', 'chip-bad']];

    protected $table = 'bimbingan_log';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['fase' => FaseBimbingan::class, 'tanggal' => 'date', 'diputuskan_at' => 'datetime'];
    }

    public function skripsi(): BelongsTo
    {
        return $this->belongsTo(Skripsi::class);
    }

    public function dosen(): BelongsTo
    {
        return $this->belongsTo(Dosen::class);
    }

    public function berkas(): BelongsTo
    {
        return $this->belongsTo(Berkas::class);
    }
}
