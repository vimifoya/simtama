<?php

namespace App\Enums;

enum StatusJudul: string
{
    case Diajukan = 'diajukan';
    case Direview = 'direview';
    case HasilReview = 'hasil_review';
    case Revisi = 'revisi';
    case Ditolak = 'ditolak';
    case Disetujui = 'disetujui';

    public function label(): string
    {
        return match ($this) {
            self::Diajukan => 'Menunggu Koordinator Skripsi',
            self::Direview => 'Direview dosen',
            self::HasilReview => 'Hasil review masuk',
            self::Revisi => 'Perlu revisi',
            self::Ditolak => 'Ditolak',
            self::Disetujui => 'Disetujui',
        };
    }

    public function chip(): string
    {
        return match ($this) {
            self::Diajukan => 'chip-warn',
            self::Direview => 'chip-navy',
            self::HasilReview => 'chip-warn',
            self::Revisi => 'chip-info',
            self::Ditolak => 'chip-bad',
            self::Disetujui => 'chip-ok',
        };
    }

    /** Status yang masih diproses Koordinator Skripsi / reviewer (belum diputuskan). */
    public static function berjalan(): array
    {
        return [self::Diajukan, self::Direview, self::HasilReview];
    }

    /** Mahasiswa tidak melihat bahwa hasil review sudah masuk sebelum diteruskan Koordinator Skripsi. */
    public function untukMahasiswa(): self
    {
        return $this === self::HasilReview ? self::Direview : $this;
    }
}
