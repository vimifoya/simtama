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
    case SetujuiSidang = 'setujui-sidang';
    case KelolaKelulusan = 'kelola-kelulusan';
    case LihatLaporan = 'lihat-laporan';
    case LihatLogSistem = 'lihat-log-sistem';
    case KelolaLaporanMasalah = 'kelola-laporan-masalah';

    /** @return array<string, list<self>> */
    public static function perPeran(): array
    {
        return [
            Peran::Admin->value => self::cases(),
            Peran::Staf->value => [self::KelolaAkun, self::KelolaMaster, self::KelolaPengumuman, self::LihatMaster, self::KelolaKompre, self::KelolaUjian, self::KelolaKelulusan, self::LihatLaporan],
            Peran::KoordinatorProdi->value => [self::LihatMaster, self::KelolaPengumuman, self::SetujuiSidang, self::LihatLaporan],
            Peran::KoordinatorSkripsi->value => [self::LihatMaster, self::PutuskanJudul, self::LihatLaporan],
            Peran::Dosen->value => [],
            Peran::Mahasiswa->value => [],
        ];
    }
}
