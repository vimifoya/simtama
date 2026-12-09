<?php

namespace App\Models;

use App\Enums\Jalur;
use App\Enums\TahapSkripsi;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Skripsi extends Model
{
    protected $table = 'skripsi';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['jalur' => Jalur::class, 'tahap' => TahapSkripsi::class, 'aktif' => 'boolean', 'tgl_mulai' => 'date'];
    }

    public function mahasiswa(): BelongsTo
    {
        return $this->belongsTo(Mahasiswa::class);
    }

    public function pembimbing(): HasMany
    {
        return $this->hasMany(Pembimbing::class);
    }

    public function pembimbingAktif(): HasMany
    {
        return $this->hasMany(Pembimbing::class)->where('aktif', true)->orderByDesc('peran');
    }

    public function pu(): HasOne
    {
        return $this->hasOne(Pembimbing::class)->where('aktif', true)->where('peran', 'pu');
    }

    public function pp(): HasOne
    {
        return $this->hasOne(Pembimbing::class)->where('aktif', true)->where('peran', 'pp');
    }

    public function scopeAktif(Builder $q): void
    {
        $q->where('aktif', true);
    }
}
