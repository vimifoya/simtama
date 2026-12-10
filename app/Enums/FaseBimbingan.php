<?php

namespace App\Enums;

enum FaseBimbingan: string
{
    case Proposal = 'proposal';
    case Hasil = 'hasil';
    case Artikel = 'artikel';
    case PraSidang = 'pra_sidang';

    public function label(): string
    {
        return match ($this) {
            self::Proposal => 'Proposal',
            self::Hasil => 'Hasil penelitian',
            self::Artikel => 'Artikel',
            self::PraSidang => 'Pra-sidang',
        };
    }
}
