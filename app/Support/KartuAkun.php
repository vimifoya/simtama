<?php

namespace App\Support;

/**
 * Daftar akun + sandi sementara yang baru dibuat, disimpan sementara di sesi staf
 * untuk dicetak sebagai kartu akun atau diunduh CSV. Sandi tidak pernah disimpan di basis data.
 */
class KartuAkun
{
    private const KUNCI = 'kartu_akun';

    public static function tambah(string $username, string $sandi, string $nama, string $peran): void
    {
        $daftar = session(self::KUNCI, []);
        $daftar[$username] = compact('username', 'sandi', 'nama', 'peran');
        session([self::KUNCI => $daftar]);
    }

    /** @return list<array{username: string, sandi: string, nama: string, peran: string}> */
    public static function semua(): array
    {
        return array_values(session(self::KUNCI, []));
    }

    public static function jumlah(): int
    {
        return count(session(self::KUNCI, []));
    }

    public static function kosongkan(): void
    {
        session()->forget(self::KUNCI);
    }
}
