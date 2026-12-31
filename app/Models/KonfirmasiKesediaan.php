<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Dosen menyatakan kesediaannya sudah sesuai untuk satu periode seminar. */
class KonfirmasiKesediaan extends Model
{
    protected $table = 'konfirmasi_kesediaan';

    protected $guarded = ['id'];

    public function dosen(): BelongsTo
    {
        return $this->belongsTo(Dosen::class);
    }
}
