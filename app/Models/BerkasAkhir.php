<?php

namespace App\Models;

use App\Models\Concerns\DicatatLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Berkas administrasi akhir per syarat (persyaratan.untuk = akhir). */
class BerkasAkhir extends Model
{
    use DicatatLog;

    protected string $modulLog = 'kelulusan';

    protected $table = 'berkas_akhir';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['diperiksa_at' => 'datetime'];
    }

    public function skripsi(): BelongsTo
    {
        return $this->belongsTo(Skripsi::class);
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
