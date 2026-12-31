<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Cadangan extends Model
{
    protected $table = 'cadangan';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['bersandi' => 'boolean', 'otomatis' => 'boolean', 'ukuran' => 'integer'];
    }

    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibuat_oleh');
    }
}
