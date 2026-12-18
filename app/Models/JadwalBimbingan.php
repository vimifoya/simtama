<?php

namespace App\Models;

use App\Models\Concerns\DicatatLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Jadwal rutin dosen bisa ditemui untuk bimbingan. */
class JadwalBimbingan extends Model
{
    use DicatatLog;

    protected string $modulLog = 'akun';

    public const HARI = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu'];

    protected $table = 'jadwal_bimbingan';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['hari' => 'integer'];
    }

    public function dosen(): BelongsTo
    {
        return $this->belongsTo(Dosen::class);
    }

    public function hariLabel(): string
    {
        return self::HARI[$this->hari] ?? '-';
    }

    public function jam(): string
    {
        return substr((string) $this->mulai, 0, 5).'–'.substr((string) $this->selesai, 0, 5);
    }
}
