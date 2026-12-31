<?php

namespace App\Enums;

/** Siklus pendaftaran Ujian Komprehensif. Ujiannya sendiri berjalan di luar sistem. */
enum StatusKompre: string
{
    case Diajukan = 'diajukan';       // menunggu persetujuan Dosen PA
    case DisetujuiPa = 'disetujui_pa'; // menunggu pemeriksaan berkas staf
    case Perbaikan = 'perbaikan';     // dikembalikan PA/staf, mahasiswa memperbaiki
    case Peserta = 'peserta';         // berkas lengkap, ditetapkan sebagai peserta
    case Lulus = 'lulus';
    case TidakLulus = 'tidak_lulus';

    public function label(): string
    {
        return match ($this) {
            self::Diajukan => 'Menunggu Dosen PA',
            self::DisetujuiPa => 'Menunggu verifikasi staf',
            self::Perbaikan => 'Perlu perbaikan',
            self::Peserta => 'Peserta ujian',
            self::Lulus => 'Lulus',
            self::TidakLulus => 'Belum lulus',
        };
    }

    public function chip(): string
    {
        return match ($this) {
            self::Diajukan, self::DisetujuiPa => 'chip-warn',
            self::Perbaikan, self::TidakLulus => 'chip-bad',
            self::Peserta => 'chip-info',
            self::Lulus => 'chip-ok',
        };
    }

    /** Pendaftaran yang masih berjalan (menghalangi pendaftaran baru). */
    public function berjalan(): bool
    {
        return in_array($this, [self::Diajukan, self::DisetujuiPa, self::Perbaikan, self::Peserta], true);
    }
}
