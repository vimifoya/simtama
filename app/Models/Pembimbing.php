<?php

namespace App\Models;

use App\Models\Concerns\DicatatLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Pembimbing extends Model
{
    use DicatatLog;

    protected string $modulLog = 'judul';

    public const PERAN = ['pu' => 'Pembimbing Utama', 'pp' => 'Pembimbing Pendamping'];

    protected $table = 'pembimbing';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['aktif' => 'boolean', 'berakhir_at' => 'datetime'];
    }

    public function skripsi(): BelongsTo
    {
        return $this->belongsTo(Skripsi::class);
    }

    public function dosen(): BelongsTo
    {
        return $this->belongsTo(Dosen::class);
    }
}
