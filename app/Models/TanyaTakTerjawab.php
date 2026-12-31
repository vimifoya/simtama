<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Pertanyaan ke Asisten SIMTAMA yang belum bisa dijawab (bahan FAQ baru). */
class TanyaTakTerjawab extends Model
{
    protected $table = 'tanya_tak_terjawab';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['terakhir_at' => 'datetime'];
    }
}
