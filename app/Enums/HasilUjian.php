<?php

namespace App\Enums;

enum HasilUjian: string
{
    case Minor = 'minor';
    case Major = 'major';
    case Ulang = 'ulang';

    public function label(): string
    {
        return match ($this) {
            self::Minor => 'Minor Correction',
            self::Major => 'Major Correction',
            self::Ulang => 'Ulang',
        };
    }

    public function chip(): string
    {
        return match ($this) {
            self::Minor => 'chip-ok',
            self::Major => 'chip-warn',
            self::Ulang => 'chip-bad',
        };
    }
}
