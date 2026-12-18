<?php

namespace App\Enums;

/** Siklus satu seminar/sidang (Sempro, Semhas, Sidang). */
enum StatusUjian: string
{
    case Diajukan = 'diajukan';               // menunggu verifikasi berkas staf
    case Perbaikan = 'perbaikan';             // ada berkas ditolak, mahasiswa memperbaiki
    case Terverifikasi = 'terverifikasi';     // berkas valid, menunggu penguji
    case PengujiDitetapkan = 'penguji';       // menunggu jadwal staf
    case Dijadwalkan = 'dijadwalkan';
    case BatalKuorum = 'batal_kuorum';        // luring < 3 dari 4 → daftar ulang bulan depan
    case Berlangsung = 'berlangsung';         // kuorum terpenuhi, penilaian
    case Selesai = 'selesai';                 // keputusan dikunci (lihat hasil)
    case RevisiDisetujui = 'revisi_ok';       // revisi disetujui semua dosen → tahap berikutnya
    case Gugur = 'gugur';                     // periode tutup sebelum berkas valid
    case Dibatalkan = 'dibatalkan';           // dibatalkan mahasiswa

    public function label(): string
    {
        return match ($this) {
            self::Diajukan => 'Menunggu verifikasi',
            self::Perbaikan => 'Perlu perbaikan berkas',
            self::Terverifikasi => 'Menunggu penguji',
            self::PengujiDitetapkan => 'Menunggu jadwal',
            self::Dijadwalkan => 'Terjadwal',
            self::BatalKuorum => 'Batal (kuorum)',
            self::Berlangsung => 'Penilaian',
            self::Selesai => 'Selesai',
            self::RevisiDisetujui => 'Revisi disetujui',
            self::Gugur => 'Gugur',
            self::Dibatalkan => 'Dibatalkan',
        };
    }

    public function chip(): string
    {
        return match ($this) {
            self::Diajukan, self::Terverifikasi, self::PengujiDitetapkan => 'chip-warn',
            self::Perbaikan, self::BatalKuorum, self::Gugur => 'chip-bad',
            self::Dijadwalkan, self::Berlangsung => 'chip-info',
            self::Selesai, self::RevisiDisetujui => 'chip-ok',
            self::Dibatalkan => 'chip-neutral',
        };
    }

    /** Masih berjalan: menghalangi pendaftaran baru untuk jenis yang sama. */
    public function berjalan(): bool
    {
        return in_array($this, [self::Diajukan, self::Perbaikan, self::Terverifikasi, self::PengujiDitetapkan, self::Dijadwalkan, self::Berlangsung], true);
    }

    /** @return list<self> */
    public static function berjalanSemua(): array
    {
        return array_values(array_filter(self::cases(), fn (self $s) => $s->berjalan()));
    }
}
