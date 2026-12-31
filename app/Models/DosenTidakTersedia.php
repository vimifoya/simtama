<?php

namespace App\Models;

use App\Models\Concerns\DicatatLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DosenTidakTersedia extends Model
{
    use DicatatLog;

    protected string $modulLog = 'ujian';

    protected $table = 'dosen_tidak_tersedia';

    protected $guarded = ['id'];

    public const SESI = ['pagi' => 'Pagi (s.d. 12.00)', 'siang' => 'Siang (12.00 ke atas)'];

    protected function casts(): array
    {
        return ['tanggal' => 'date'];
    }

    public function dosen(): BelongsTo
    {
        return $this->belongsTo(Dosen::class);
    }
}
