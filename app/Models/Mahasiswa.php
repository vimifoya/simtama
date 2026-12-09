<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Mahasiswa extends Model
{
    use HasFactory;

    public const STATUS = ['aktif' => 'Aktif', 'cuti' => 'Cuti', 'lulus' => 'Lulus', 'keluar' => 'Keluar'];

    protected $table = 'mahasiswa';

    protected $fillable = [
        'user_id', 'nim', 'nama', 'angkatan', 'dosen_pa_id', 'sks_lulus', 'ipk', 'status', 'email', 'phone',
    ];

    protected function casts(): array
    {
        return ['ipk' => 'decimal:2', 'angkatan' => 'integer', 'sks_lulus' => 'integer'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function dosenPa(): BelongsTo
    {
        return $this->belongsTo(Dosen::class, 'dosen_pa_id');
    }

    public function scopeAktif(Builder $q): void
    {
        $q->where('status', 'aktif');
    }
}
