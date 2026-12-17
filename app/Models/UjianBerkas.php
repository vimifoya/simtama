<?php

namespace App\Models;

use App\Models\Concerns\DicatatLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UjianBerkas extends Model
{
    use DicatatLog;

    protected string $modulLog = 'ujian';

    protected $table = 'ujian_berkas';

    protected $guarded = ['id'];

    public const STATUS = [
        'menunggu' => ['Menunggu', 'chip-warn'],
        'valid' => ['Valid', 'chip-ok'],
        'ditolak' => ['Ditolak', 'chip-bad'],
    ];

    protected function casts(): array
    {
        return ['diperiksa_at' => 'datetime'];
    }

    public function ujian(): BelongsTo
    {
        return $this->belongsTo(Ujian::class);
    }

    public function persyaratan(): BelongsTo
    {
        return $this->belongsTo(Persyaratan::class);
    }

    public function berkas(): BelongsTo
    {
        return $this->belongsTo(Berkas::class);
    }
}
