<?php

namespace App\Models;

use App\Models\Concerns\DicatatLog;
use Illuminate\Database\Eloquent\Model;

class HariLibur extends Model
{
    use DicatatLog;

    protected string $modulLog = 'pengaturan';

    protected $table = 'hari_libur';

    protected $fillable = ['tanggal', 'keterangan'];

    protected function casts(): array
    {
        return ['tanggal' => 'date'];
    }
}
