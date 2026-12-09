<?php

namespace App\Enums;

enum StatusJudul: string
{
    case Diajukan = 'diajukan';
    case Revisi = 'revisi';
    case Ditolak = 'ditolak';
    case Disetujui = 'disetujui';

    public function label(): string
    {
        return match ($this) {
            self::Diajukan => 'Menunggu Koordinator Skripsi',
            self::Revisi => 'Perlu revisi',
            self::Ditolak => 'Ditolak',
            self::Disetujui => 'Disetujui',
        };
    }

    public function chip(): string
    {
        return match ($this) {
            self::Diajukan => 'chip-warn',
            self::Revisi => 'chip-info',
            self::Ditolak => 'chip-bad',
            self::Disetujui => 'chip-ok',
        };
    }
}
