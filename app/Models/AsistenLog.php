<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Satu pertanyaan ke Asisten SIMTAMA beserta jenis jawaban dan umpan balik pengguna. */
class AsistenLog extends Model
{
    protected $table = 'asisten_log';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['nilai' => 'integer', 'ditangani' => 'boolean'];
    }

    public function faq(): BelongsTo
    {
        return $this->belongsTo(Faq::class);
    }
}
