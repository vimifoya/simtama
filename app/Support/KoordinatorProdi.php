<?php

namespace App\Support;

use App\Enums\Peran;
use App\Models\User;

/** Penanda tangan berita acara: akun aktif yang berperan Koordinator Prodi (nama & NIP dari data dosennya). */
class KoordinatorProdi
{
    /** @return array{nama: string, nip: ?string}|null */
    public static function penandaTangan(): ?array
    {
        $u = User::role(Peran::KoordinatorProdi->value)->where('is_active', true)->with('dosen')->orderBy('id')->first();
        if (! $u) {
            return null;
        }

        return ['nama' => $u->dosen?->nama_lengkap ?: $u->name, 'nip' => $u->dosen?->nip];
    }
}
