<?php

namespace App\Models;

use App\Models\Concerns\DicatatLog;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Mata kuliah pilihan dan KBK-nya (satu MK bisa masuk lebih dari satu KBK). Dipakai syarat KBK (App\Services\SyaratKbk). */
class MkPilihan extends Model
{
    use DicatatLog;

    protected string $modulLog = 'akademik';

    protected $table = 'mk_pilihan';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['kbk' => 'array', 'aktif' => 'boolean', 'sks' => 'integer'];
    }

    public function scopeAktif(Builder $q): void
    {
        $q->where('aktif', true);
    }
}
