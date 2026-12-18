<?php

namespace App\Support;

use App\Enums\Peran;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * Akun berperan Mahasiswa/Dosen wajib punya baris data master (mahasiswa.user_id / dosen.user_id):
 * menu & halaman mahasiswa/dosen membaca baris itu. Akun tanpa baris = "belum terdata".
 */
class AkunTerdata
{
    /** @return list<string> 'mahasiswa' | 'dosen' yang belum ada barisnya. */
    public static function kurang(User $u): array
    {
        $k = [];
        if ($u->hasRole(Peran::Mahasiswa->value) && ! $u->mahasiswa()->exists()) {
            $k[] = 'mahasiswa';
        }
        if ($u->hasRole(Peran::Dosen->value) && ! $u->dosen()->exists()) {
            $k[] = 'dosen';
        }

        return $k;
    }

    public static function belum(User $u): bool
    {
        return self::kurang($u) !== [];
    }

    /** Batasi query users ke akun belum terdata. */
    public static function saring(Builder $q): Builder
    {
        return $q->where(fn ($w) => $w
            ->where(fn ($m) => $m->whereHas('roles', fn ($r) => $r->where('name', Peran::Mahasiswa->value))->whereDoesntHave('mahasiswa'))
            ->orWhere(fn ($d) => $d->whereHas('roles', fn ($r) => $r->where('name', Peran::Dosen->value))->whereDoesntHave('dosen')));
    }

    public static function jumlah(): int
    {
        return self::saring(User::query())->count();
    }
}
