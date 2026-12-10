<?php

namespace App\Enums;

enum JenisUjian: string
{
    case Sempro = 'sempro';
    case Semhas = 'semhas';
    case Sidang = 'sidang';

    public function label(): string
    {
        return match ($this) {
            self::Sempro => 'Seminar Proposal',
            self::Semhas => 'Seminar Hasil',
            self::Sidang => 'Sidang Skripsi',
        };
    }

    public function singkat(): string
    {
        return match ($this) {
            self::Sempro => 'Sempro',
            self::Semhas => 'Semhas',
            self::Sidang => 'Sidang',
        };
    }
}
