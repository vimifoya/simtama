<?php

namespace App\Support;

use App\Enums\Izin;
use App\Models\ReviewJudul;
use App\Models\User;
use App\Services\LayananAkademik;
use App\Services\LayananTasted;
use App\Services\LayananTransisi;

/** Menu sidebar, disaring menurut izin akun. */
class Menu
{
    /** @return list<array{grup: string, item: list<array{label: string, ikon: string, route: string, aktif: string}>}> */
    public static function untuk(User $user): array
    {
        $mhs = fn (User $u) => $u->mahasiswa()->exists();
        $dsn = fn (User $u) => $u->dosen()->exists();
        $punyaSkripsi = fn (User $u) => $u->mahasiswa?->skripsiAktif()->exists() ?? false;
        $riwayat = fn (User $u) => $u->mahasiswa?->menungguRiwayat() ?? false;
        $verifUmum = fn (User $u) => LayananTransisi::verifikatorUmum($u);
        $verifDosen = fn (User $u) => ! $verifUmum($u) && $u->dosen && app(LayananTransisi::class)->untuk($u)->exists();
        $akademik = fn (User $u) => $u->mahasiswa && app(LayananAkademik::class)->bisaPerbarui($u->mahasiswa);
        $sahCadangan = fn (User $u) => (bool) LayananAkademik::peranCadangan($u);
        $publikasi = fn (User $u) => $u->mahasiswa?->skripsiAktif()->where('jalur', 'publikasi')->exists() ?? false;

        $grup = [
            ['grup' => 'Utama', 'item' => [
                ['label' => 'Beranda', 'ikon' => 'home', 'route' => 'dashboard', 'aktif' => 'dashboard', 'izin' => null],
            ]],
            // Mahasiswa.
            ['grup' => 'Persiapan', 'item' => [
                ['label' => 'Riwayat skripsi (transisi)', 'ikon' => 'switch', 'route' => 'mahasiswa.transisi', 'aktif' => 'mahasiswa.transisi', 'izin' => $riwayat],
                ['label' => 'Data akademik', 'ikon' => 'graduation', 'route' => 'mahasiswa.akademik', 'aktif' => 'mahasiswa.akademik', 'izin' => $akademik],
            ]],
            ['grup' => 'Pengajuan judul & bimbingan', 'item' => [
                ['label' => 'Pengajuan judul', 'ikon' => 'send', 'route' => 'mahasiswa.skripsi', 'aktif' => 'mahasiswa.skripsi', 'izin' => $mhs],
                ['label' => 'Judul tawaran dosen', 'ikon' => 'sparkles', 'route' => 'mahasiswa.tawaran', 'aktif' => 'mahasiswa.tawaran', 'izin' => fn (User $u) => $mhs($u) && ! $punyaSkripsi($u)],
                ['label' => 'Bimbingan', 'ikon' => 'layers', 'route' => 'mahasiswa.bimbingan', 'aktif' => 'mahasiswa.bimbingan', 'izin' => $punyaSkripsi],
                ['label' => 'Dosen & jadwal', 'ikon' => 'users', 'route' => 'mahasiswa.dosen', 'aktif' => 'mahasiswa.dosen', 'izin' => $mhs],
            ]],
            ['grup' => 'Seminar & sidang', 'item' => [
                ['label' => 'Seminar & sidang', 'ikon' => 'award', 'route' => 'mahasiswa.ujian', 'aktif' => 'mahasiswa.ujian', 'izin' => $punyaSkripsi],
                ['label' => 'Ujian Kompre', 'ikon' => 'clipboard', 'route' => 'mahasiswa.kompre', 'aktif' => 'mahasiswa.kompre', 'izin' => $mhs],
                ['label' => 'Artikel & LoA', 'ikon' => 'file', 'route' => 'mahasiswa.artikel', 'aktif' => 'mahasiswa.artikel', 'izin' => $publikasi],
            ]],
            // Dosen.
            ['grup' => 'Perlu tindakan', 'item' => [
                ['label' => 'Persetujuan', 'ikon' => 'check-circle', 'route' => 'dosen.persetujuan', 'aktif' => 'dosen.persetujuan', 'izin' => $dsn],
                ['label' => 'Pengesahan data akademik', 'ikon' => 'graduation', 'route' => 'akademik.pengesahan', 'aktif' => 'akademik.pengesahan', 'izin' => $dsn],
                ['label' => 'Verifikasi transisi', 'ikon' => 'switch', 'route' => 'transisi.verifikasi', 'aktif' => 'transisi.verifikasi', 'izin' => $verifDosen],
                ['label' => 'Kompre (PA & penguji)', 'ikon' => 'clipboard', 'route' => 'dosen.kompre', 'aktif' => 'dosen.kompre', 'izin' => $dsn],
            ]],
            ['grup' => 'Bimbingan', 'item' => [
                ['label' => 'Mahasiswa bimbingan', 'ikon' => 'users', 'route' => 'dosen.bimbingan', 'aktif' => 'dosen.bimbingan', 'izin' => $dsn],
                ['label' => 'Jadwal & pengumuman', 'ikon' => 'calendar', 'route' => 'dosen.jadwal', 'aktif' => 'dosen.jadwal', 'izin' => $dsn],
                ['label' => 'Review judul', 'ikon' => 'clipboard', 'route' => 'dosen.review', 'aktif' => 'dosen.review', 'izin' => fn (User $u) => $u->dosen && ReviewJudul::query()->where('dosen_id', $u->dosen->id)->exists()],
                ['label' => 'Tawaran judul saya', 'ikon' => 'sparkles', 'route' => 'dosen.tawaran', 'aktif' => 'dosen.tawaran', 'izin' => $dsn],
                ['label' => 'Direktori dosen', 'ikon' => 'phone', 'route' => 'dosen.direktori', 'aktif' => 'dosen.direktori', 'izin' => $dsn],
            ]],
            ['grup' => 'Seminar & ujian', 'item' => [
                ['label' => 'Seminar & ujian', 'ikon' => 'award', 'route' => 'dosen.ujian', 'aktif' => 'dosen.ujian', 'izin' => $dsn],
                ['label' => 'Kesediaan menguji', 'ikon' => 'user-check', 'route' => 'dosen.kesediaan', 'aktif' => 'dosen.kesediaan', 'izin' => $dsn],
            ]],
            ['grup' => 'Koordinator Skripsi', 'item' => [
                ['label' => 'ACC tawaran judul', 'ikon' => 'sparkles', 'route' => 'koord.tawaran', 'aktif' => 'koord.tawaran', 'izin' => Izin::PutuskanJudul],
                ['label' => 'Pengajuan judul', 'ikon' => 'send', 'route' => 'koord.judul', 'aktif' => 'koord.judul', 'izin' => Izin::PutuskanJudul],
                ['label' => 'Pembimbing & beban', 'ikon' => 'gauge', 'route' => 'koord.pembimbing', 'aktif' => 'koord.pembimbing', 'izin' => Izin::PutuskanJudul],
                ['label' => 'ACC & perubahan', 'ikon' => 'check-circle', 'route' => 'koord.acc', 'aktif' => 'koord.acc', 'izin' => Izin::PutuskanJudul],
                ['label' => 'Penetapan penguji', 'ikon' => 'user-check', 'route' => 'koord.penguji', 'aktif' => 'koord.penguji', 'izin' => Izin::PutuskanJudul],
                ['label' => 'Kalender pendaftaran', 'ikon' => 'calendar', 'route' => 'kelola.kalender', 'aktif' => 'kelola.kalender', 'izin' => fn (User $u) => $u->can(Izin::PutuskanJudul->value) && ! $u->can(Izin::KelolaUjian->value)],
                ['label' => 'Periode judul', 'ikon' => 'send', 'route' => 'kelola.periode-judul', 'aktif' => 'kelola.periode-judul', 'izin' => fn (User $u) => $u->can(Izin::PutuskanJudul->value) && ! $u->can(Izin::KelolaUjian->value)],
                ['label' => 'MK pilihan & KBK', 'ikon' => 'layers', 'route' => 'kelola.mk-pilihan', 'aktif' => 'kelola.mk-pilihan', 'izin' => fn (User $u) => $u->can(Izin::PutuskanJudul->value) && ! $u->can(Izin::KelolaMaster->value)],
            ]],
            ['grup' => 'Koordinator Prodi', 'item' => [
                ['label' => 'Persetujuan & rekomendasi', 'ikon' => 'check-circle', 'route' => 'kaprodi.sidang', 'aktif' => 'kaprodi.sidang', 'izin' => Izin::SetujuiSidang],
            ]],
            // Staf, urut alur.
            ['grup' => 'Layanan prodi', 'item' => [
                ['label' => 'Kalender pendaftaran', 'ikon' => 'calendar', 'route' => 'kelola.kalender', 'aktif' => 'kelola.kalender', 'izin' => fn (User $u) => $u->can(Izin::KelolaUjian->value) || $u->can(Izin::KelolaKompre->value)],
                ['label' => 'Pengesahan data akademik', 'ikon' => 'graduation', 'route' => 'akademik.pengesahan', 'aktif' => 'akademik.pengesahan', 'izin' => $sahCadangan],
                ['label' => 'Kompre', 'ikon' => 'clipboard', 'route' => 'kelola.kompre', 'aktif' => 'kelola.kompre', 'izin' => Izin::KelolaKompre],
                ['label' => 'Periode judul', 'ikon' => 'send', 'route' => 'kelola.periode-judul', 'aktif' => 'kelola.periode-judul', 'izin' => Izin::KelolaUjian],
                ['label' => 'Seminar & sidang', 'ikon' => 'award', 'route' => 'kelola.ujian', 'aktif' => 'kelola.ujian*', 'izin' => Izin::KelolaUjian],
                ['label' => 'Penjadwalan seminar', 'ikon' => 'calendar', 'route' => 'kelola.jadwal', 'aktif' => 'kelola.jadwal*', 'izin' => Izin::KelolaUjian],
                ['label' => 'TASTED', 'ikon' => 'file', 'route' => 'kelola.tasted', 'aktif' => 'kelola.tasted', 'izin' => fn (User $u) => $u->can(Izin::KelolaUjian->value) && LayananTasted::aktif()],
                ['label' => 'Kesediaan dosen', 'ikon' => 'user-check', 'route' => 'kelola.kesediaan', 'aktif' => 'kelola.kesediaan*', 'izin' => Izin::KelolaUjian],
                ['label' => 'Kelulusan', 'ikon' => 'graduation', 'route' => 'kelola.kelulusan', 'aktif' => 'kelola.kelulusan', 'izin' => fn (User $u) => $u->can(Izin::KelolaKelulusan->value) || $u->can(Izin::SetujuiSidang->value)],
            ]],
            ['grup' => 'Transisi', 'item' => [
                ['label' => 'Mahasiswa transisi', 'ikon' => 'switch', 'route' => 'kelola.transisi', 'aktif' => 'kelola.transisi*', 'izin' => Izin::KelolaMaster],
                ['label' => 'Verifikasi transisi', 'ikon' => 'check-circle', 'route' => 'transisi.verifikasi', 'aktif' => 'transisi.verifikasi', 'izin' => $verifUmum],
            ]],
            ['grup' => 'Data master', 'item' => [
                ['label' => 'Mahasiswa', 'ikon' => 'graduation', 'route' => 'master.mahasiswa', 'aktif' => 'master.mahasiswa*', 'izin' => Izin::LihatMaster],
                ['label' => 'Dosen', 'ikon' => 'briefcase', 'route' => 'master.dosen', 'aktif' => 'master.dosen*', 'izin' => Izin::LihatMaster],
                ['label' => 'Direktori dosen', 'ikon' => 'phone', 'route' => 'dosen.direktori', 'aktif' => 'dosen.direktori', 'izin' => fn (User $u) => $u->can(Izin::KelolaMaster->value) || $u->hasRole('admin')],
                ['label' => 'MK pilihan & KBK', 'ikon' => 'layers', 'route' => 'kelola.mk-pilihan', 'aktif' => 'kelola.mk-pilihan', 'izin' => Izin::KelolaMaster],
                ['label' => 'Arsip judul lama', 'ikon' => 'book', 'route' => 'kelola.arsip-judul', 'aktif' => 'kelola.arsip-judul', 'izin' => Izin::KelolaMaster],
                ['label' => 'Akun pengguna', 'ikon' => 'key', 'route' => 'akun.index', 'aktif' => 'akun.*', 'izin' => Izin::KelolaAkun],
                ['label' => 'Pendaftaran akun (QR)', 'ikon' => 'user-check', 'route' => 'kelola.aktivasi', 'aktif' => 'kelola.aktivasi', 'izin' => Izin::KelolaMaster],
            ]],
            ['grup' => 'Informasi publik', 'item' => [
                ['label' => 'Pengumuman', 'ikon' => 'megaphone', 'route' => 'kelola.pengumuman', 'aktif' => 'kelola.pengumuman*', 'izin' => Izin::KelolaPengumuman],
                ['label' => 'Unduhan', 'ikon' => 'download', 'route' => 'kelola.unduhan', 'aktif' => 'kelola.unduhan*', 'izin' => Izin::KelolaPengumuman],
                ['label' => 'Panduan', 'ikon' => 'help', 'route' => 'kelola.panduan', 'aktif' => 'kelola.panduan', 'izin' => Izin::KelolaPengumuman],
                ['label' => 'Asisten & FAQ', 'ikon' => 'sparkles', 'route' => 'kelola.faq', 'aktif' => 'kelola.faq', 'izin' => Izin::KelolaPengumuman],
            ]],
            ['grup' => 'Laporan', 'item' => [
                ['label' => 'Rekap & laporan', 'ikon' => 'gauge', 'route' => 'laporan', 'aktif' => 'laporan', 'izin' => Izin::LihatLaporan],
            ]],
            ['grup' => 'Admin', 'item' => [
                ['label' => 'Laporan masalah', 'ikon' => 'alert', 'route' => 'admin.laporan-masalah', 'aktif' => 'admin.laporan-masalah', 'izin' => fn (User $u) => $u->hasRole('admin') && $u->can(Izin::KelolaLaporanMasalah->value)],
                ['label' => 'Kesehatan sistem', 'ikon' => 'gauge', 'route' => 'admin.kesehatan', 'aktif' => 'admin.kesehatan', 'izin' => fn (User $u) => $u->hasRole('admin')],
                ['label' => 'Log sistem', 'ikon' => 'clock', 'route' => 'admin.log-sistem', 'aktif' => 'admin.log-sistem', 'izin' => Izin::LihatLogSistem],
                ['label' => 'Koreksi data', 'ikon' => 'pencil', 'route' => 'admin.koreksi', 'aktif' => 'admin.koreksi', 'izin' => fn (User $u) => $u->hasRole('admin')],
            ]],
            ['grup' => 'Pengaturan', 'item' => [
                ['label' => 'Umum & kalender', 'ikon' => 'calendar', 'route' => 'pengaturan.umum', 'aktif' => 'pengaturan.umum', 'izin' => Izin::KelolaPengaturan],
                ['label' => 'Alur skripsi', 'ikon' => 'route', 'route' => 'pengaturan.alur', 'aktif' => 'pengaturan.alur', 'izin' => Izin::KelolaPengaturan],
                ['label' => 'Akademik & KBK', 'ikon' => 'graduation', 'route' => 'pengaturan.akademik', 'aktif' => 'pengaturan.akademik', 'izin' => Izin::KelolaPengaturan],
                ['label' => 'Judul & bimbingan', 'ikon' => 'send', 'route' => 'pengaturan.judul', 'aktif' => 'pengaturan.judul', 'izin' => Izin::KelolaPengaturan],
                ['label' => 'Seminar & syarat', 'ikon' => 'sliders', 'route' => 'pengaturan.syarat', 'aktif' => 'pengaturan.syarat', 'izin' => Izin::KelolaUjian],
                ['label' => 'Nilai & revisi', 'ikon' => 'award', 'route' => 'pengaturan.nilai', 'aktif' => 'pengaturan.nilai', 'izin' => Izin::KelolaPengaturan],
                ['label' => 'Akun & login', 'ikon' => 'key', 'route' => 'pengaturan.akun', 'aktif' => 'pengaturan.akun', 'izin' => Izin::KelolaPengaturan],
                ['label' => 'Notifikasi', 'ikon' => 'bell', 'route' => 'pengaturan.notifikasi', 'aktif' => 'pengaturan.notifikasi', 'izin' => Izin::KelolaPengaturan],
                ['label' => 'Penyimpanan', 'ikon' => 'cloud', 'route' => 'pengaturan.penyimpanan', 'aktif' => 'pengaturan.penyimpanan', 'izin' => Izin::KelolaPenyimpanan],
            ]],
        ];

        // Satu halaman hanya muncul sekali (akun multi-peran): kemunculan pertama yang dipakai.
        $sudah = [];

        return collect($grup)->map(function ($g) use ($user, &$sudah) {
            $g['item'] = array_values(array_filter($g['item'], function ($i) use ($user, &$sudah) {
                if (isset($sudah[$i['route']])) {
                    return false;
                }
                $boleh = match (true) {
                    $i['izin'] === null => true,
                    $i['izin'] instanceof \Closure => ($i['izin'])($user),
                    default => $user->can($i['izin']->value),
                };

                return $boleh && ($sudah[$i['route']] = true);
            }));

            return $g;
        })->filter(fn ($g) => $g['item'] !== [])->values()->all();
    }
}
