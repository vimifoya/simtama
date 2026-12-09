<?php

namespace App\Enums;

/**
 * Peran akun (spatie role). Peran kontekstual seperti PA, PU/PP dan penguji
 * tidak disimpan di sini; mereka diturunkan dari penugasan pada data skripsi.
 */
enum Peran: string
{
    case Admin = 'admin';
    case Staf = 'staf';
    case KoordinatorProdi = 'koordinator-prodi';
    case KoordinatorSkripsi = 'koordinator-skripsi';
    case Dosen = 'dosen';
    case Mahasiswa = 'mahasiswa';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Admin',
            self::Staf => 'Staf Prodi',
            self::KoordinatorProdi => 'Koordinator Prodi',
            self::KoordinatorSkripsi => 'Koordinator Skripsi',
            self::Dosen => 'Dosen',
            self::Mahasiswa => 'Mahasiswa',
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $p) => [$p->value => $p->label()])->all();
    }
}
