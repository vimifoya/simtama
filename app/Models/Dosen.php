<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Dosen extends Model
{
    use HasFactory;

    protected $table = 'dosen';

    protected $fillable = [
        'user_id', 'nip', 'nidn', 'nama', 'gelar_depan', 'gelar_belakang',
        'homebase', 'instansi', 'kbk', 'email', 'phone', 'aktif',
    ];

    protected function casts(): array
    {
        return ['homebase' => 'boolean', 'aktif' => 'boolean'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function mahasiswaBimbinganAkademik(): HasMany
    {
        return $this->hasMany(Mahasiswa::class, 'dosen_pa_id');
    }

    public function scopeAktif(Builder $q): void
    {
        $q->where('aktif', true);
    }

    public function scopeHomebase(Builder $q): void
    {
        $q->where('homebase', true);
    }

    public function getNamaLengkapAttribute(): string
    {
        return trim(collect([$this->gelar_depan, $this->nama])->filter()->join(' ')
            .($this->gelar_belakang ? ', '.$this->gelar_belakang : ''));
    }
}
