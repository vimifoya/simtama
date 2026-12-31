<?php

namespace App\Models;

use App\Models\Concerns\DicatatLog;
use App\Models\Concerns\PunyaTokenJudul;
use Illuminate\Database\Eloquent\Model;

/** Judul skripsi lama (sebelum SIMTAMA) untuk cek kemiripan. */
class ArsipJudul extends Model
{
    use DicatatLog;

    protected string $modulLog = 'judul';

    use PunyaTokenJudul;

    protected $table = 'arsip_judul';

    protected $guarded = ['id'];
}
