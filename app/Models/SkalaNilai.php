<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SkalaNilai extends Model
{
    protected $table = 'skala_nilai';

    protected $fillable = ['huruf', 'nilai_min', 'bobot', 'lulus'];

    protected function casts(): array
    {
        return ['nilai_min' => 'float', 'bobot' => 'float', 'lulus' => 'boolean'];
    }

    /** Konversi nilai angka (0-100) ke huruf memakai tabel yang diatur admin. */
    public static function konversi(float $nilai): ?self
    {
        return static::query()->where('nilai_min', '<=', $nilai)->orderByDesc('nilai_min')->first();
    }
}
