<?php

namespace App\Support;

use App\Enums\Izin;
use App\Models\User;

/** Menu sidebar, disaring menurut izin akun. */
class Menu
{
    /** @return list<array{grup: string, item: list<array{label: string, route: string, aktif: string}>}> */
    public static function untuk(User $user): array
    {
        $grup = [
            ['grup' => 'Utama', 'item' => [
                ['label' => 'Beranda', 'route' => 'dashboard', 'aktif' => 'dashboard', 'izin' => null],
            ]],
            ['grup' => 'Data master', 'item' => [
                ['label' => 'Mahasiswa', 'route' => 'master.mahasiswa', 'aktif' => 'master.mahasiswa*', 'izin' => Izin::LihatMaster],
                ['label' => 'Dosen', 'route' => 'master.dosen', 'aktif' => 'master.dosen*', 'izin' => Izin::LihatMaster],
                ['label' => 'Akun pengguna', 'route' => 'akun.index', 'aktif' => 'akun.*', 'izin' => Izin::KelolaAkun],
            ]],
            ['grup' => 'Informasi publik', 'item' => [
                ['label' => 'Pengumuman', 'route' => 'kelola.pengumuman', 'aktif' => 'kelola.pengumuman*', 'izin' => Izin::KelolaPengumuman],
                ['label' => 'Unduhan', 'route' => 'kelola.unduhan', 'aktif' => 'kelola.unduhan*', 'izin' => Izin::KelolaPengumuman],
            ]],
            ['grup' => 'Pengaturan', 'item' => [
                ['label' => 'Umum & kalender', 'route' => 'pengaturan.umum', 'aktif' => 'pengaturan.umum', 'izin' => Izin::KelolaPengaturan],
                ['label' => 'Nilai & revisi', 'route' => 'pengaturan.nilai', 'aktif' => 'pengaturan.nilai', 'izin' => Izin::KelolaPengaturan],
                ['label' => 'Penyimpanan', 'route' => 'pengaturan.penyimpanan', 'aktif' => 'pengaturan.penyimpanan', 'izin' => Izin::KelolaPenyimpanan],
            ]],
        ];

        return collect($grup)->map(function ($g) use ($user) {
            $g['item'] = array_values(array_filter($g['item'], fn ($i) => $i['izin'] === null || $user->can($i['izin']->value)));

            return $g;
        })->filter(fn ($g) => $g['item'] !== [])->values()->all();
    }
}
