<?php

namespace App\Enums;

/** Izin (spatie permission). */
enum Izin: string
{
    case KelolaAkun = 'kelola-akun';
    case KelolaAkunAdmin = 'kelola-akun-admin';
    case KelolaMaster = 'kelola-master';
    case KelolaPengaturan = 'kelola-pengaturan';
    case KelolaPenyimpanan = 'kelola-penyimpanan';
    case KelolaPengumuman = 'kelola-pengumuman';
    case LihatMaster = 'lihat-master';
    case KelolaKompre = 'kelola-kompre';
    case PutuskanJudul = 'putuskan-judul';
    case KelolaUjian = 'kelola-ujian';

    /** @return array<string, list<self>> */
    public static function perPeran(): array
    {
        return [
            Peran::Admin->value => self::cases(),
            Peran::Staf->value => [self::KelolaAkun, self::KelolaMaster, self::KelolaPengumuman, self::LihatMaster, self::KelolaKompre, self::KelolaUjian],
            Peran::KoordinatorProdi->value => [self::LihatMaster, self::KelolaPengumuman],
            Peran::KoordinatorSkripsi->value => [self::LihatMaster, self::PutuskanJudul],
            Peran::Dosen->value => [],
            Peran::Mahasiswa->value => [],
        ];
    }
}
