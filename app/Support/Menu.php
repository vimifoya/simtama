<?php

namespace App\Support;

use App\Enums\Izin;
use App\Models\User;
use App\Services\LayananAkademik;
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
            ['grup' => 'Tugas akhir', 'item' => [
                ['label' => 'Riwayat skripsi (transisi)', 'ikon' => 'switch', 'route' => 'mahasiswa.transisi', 'aktif' => 'mahasiswa.transisi', 'izin' => $riwayat],
                ['label' => 'Data akademik', 'ikon' => 'graduation', 'route' => 'mahasiswa.akademik', 'aktif' => 'mahasiswa.akademik', 'izin' => $akademik],
                ['label' => 'Ujian Kompre', 'ikon' => 'clipboard', 'route' => 'mahasiswa.kompre', 'aktif' => 'mahasiswa.kompre', 'izin' => $mhs],
                ['label' => 'Judul tawaran dosen', 'ikon' => 'sparkles', 'route' => 'mahasiswa.tawaran', 'aktif' => 'mahasiswa.tawaran', 'izin' => fn (User $u) => $mhs($u) && ! $punyaSkripsi($u)],
                ['label' => 'Dosen & jadwal', 'ikon' => 'users', 'route' => 'mahasiswa.dosen', 'aktif' => 'mahasiswa.dosen', 'izin' => $mhs],
                ['label' => 'Skripsi saya', 'ikon' => 'book', 'route' => 'mahasiswa.skripsi', 'aktif' => 'mahasiswa.skripsi', 'izin' => $mhs],
                ['label' => 'Bimbingan', 'ikon' => 'layers', 'route' => 'mahasiswa.bimbingan', 'aktif' => 'mahasiswa.bimbingan', 'izin' => $punyaSkripsi],
                ['label' => 'Artikel & LoA', 'ikon' => 'file', 'route' => 'mahasiswa.artikel', 'aktif' => 'mahasiswa.artikel', 'izin' => $publikasi],
                ['label' => 'Seminar & sidang', 'ikon' => 'award', 'route' => 'mahasiswa.ujian', 'aktif' => 'mahasiswa.ujian', 'izin' => $punyaSkripsi],
            ]],
            ['grup' => 'Dosen', 'item' => [
                ['label' => 'Mahasiswa bimbingan', 'ikon' => 'users', 'route' => 'dosen.bimbingan', 'aktif' => 'dosen.bimbingan', 'izin' => $dsn],
                ['label' => 'Persetujuan', 'ikon' => 'check-circle', 'route' => 'dosen.persetujuan', 'aktif' => 'dosen.persetujuan', 'izin' => $dsn],
                ['label' => 'Seminar & ujian', 'ikon' => 'award', 'route' => 'dosen.ujian', 'aktif' => 'dosen.ujian', 'izin' => $dsn],
                ['label' => 'Kesediaan menguji', 'ikon' => 'user-check', 'route' => 'dosen.kesediaan', 'aktif' => 'dosen.kesediaan', 'izin' => $dsn],
                ['label' => 'Jadwal & pengumuman', 'ikon' => 'calendar', 'route' => 'dosen.jadwal', 'aktif' => 'dosen.jadwal', 'izin' => $dsn],
                ['label' => 'Direktori dosen', 'ikon' => 'phone', 'route' => 'dosen.direktori', 'aktif' => 'dosen.direktori', 'izin' => fn (User $u) => $dsn($u) || $u->can(Izin::KelolaMaster->value) || $u->hasRole('admin')],
                ['label' => 'Tawaran judul', 'ikon' => 'sparkles', 'route' => 'dosen.tawaran', 'aktif' => 'dosen.tawaran', 'izin' => $dsn],
                ['label' => 'Data akademik PA', 'ikon' => 'graduation', 'route' => 'akademik.pengesahan', 'aktif' => 'akademik.pengesahan', 'izin' => fn (User $u) => $dsn($u) && ! $sahCadangan($u)],
                ['label' => 'Kompre (PA & penguji)', 'ikon' => 'clipboard', 'route' => 'dosen.kompre', 'aktif' => 'dosen.kompre', 'izin' => $dsn],
                ['label' => 'Verifikasi transisi', 'ikon' => 'switch', 'route' => 'transisi.verifikasi', 'aktif' => 'transisi.verifikasi', 'izin' => $verifDosen],
            ]],
            ['grup' => 'Koordinator Skripsi', 'item' => [
                ['label' => 'Pengajuan judul', 'ikon' => 'send', 'route' => 'koord.judul', 'aktif' => 'koord.judul', 'izin' => Izin::PutuskanJudul],
                ['label' => 'Periode judul', 'ikon' => 'calendar', 'route' => 'kelola.periode-judul', 'aktif' => 'kelola.periode-judul', 'izin' => Izin::PutuskanJudul],
                ['label' => 'ACC tawaran judul', 'ikon' => 'sparkles', 'route' => 'koord.tawaran', 'aktif' => 'koord.tawaran', 'izin' => Izin::PutuskanJudul],
                ['label' => 'ACC & perubahan', 'ikon' => 'check-circle', 'route' => 'koord.acc', 'aktif' => 'koord.acc', 'izin' => Izin::PutuskanJudul],
                ['label' => 'Penetapan penguji', 'ikon' => 'user-check', 'route' => 'koord.penguji', 'aktif' => 'koord.penguji', 'izin' => Izin::PutuskanJudul],
                ['label' => 'MK pilihan & KBK', 'ikon' => 'layers', 'route' => 'kelola.mk-pilihan', 'aktif' => 'kelola.mk-pilihan', 'izin' => Izin::PutuskanJudul],
                ['label' => 'Pembimbing & beban', 'ikon' => 'gauge', 'route' => 'koord.pembimbing', 'aktif' => 'koord.pembimbing', 'izin' => Izin::PutuskanJudul],
            ]],
            ['grup' => 'Koordinator Prodi', 'item' => [
                ['label' => 'Rekomendasi sidang', 'ikon' => 'check-circle', 'route' => 'kaprodi.sidang', 'aktif' => 'kaprodi.sidang', 'izin' => Izin::SetujuiSidang],
            ]],
            ['grup' => 'Layanan prodi', 'item' => [
                ['label' => 'Pengesahan data akademik', 'ikon' => 'graduation', 'route' => 'akademik.pengesahan', 'aktif' => 'akademik.pengesahan', 'izin' => $sahCadangan],
                ['label' => 'Kelola Kompre', 'ikon' => 'clipboard', 'route' => 'kelola.kompre', 'aktif' => 'kelola.kompre', 'izin' => Izin::KelolaKompre],
                ['label' => 'Mahasiswa transisi', 'ikon' => 'switch', 'route' => 'kelola.transisi', 'aktif' => 'kelola.transisi*', 'izin' => Izin::KelolaMaster],
                ['label' => 'Arsip judul lama', 'ikon' => 'book', 'route' => 'kelola.arsip-judul', 'aktif' => 'kelola.arsip-judul', 'izin' => Izin::KelolaMaster],
                ['label' => 'MK pilihan & KBK', 'ikon' => 'layers', 'route' => 'kelola.mk-pilihan', 'aktif' => 'kelola.mk-pilihan', 'izin' => fn (User $u) => $u->can(Izin::KelolaMaster->value) && ! $u->can(Izin::PutuskanJudul->value)],
                ['label' => 'Verifikasi transisi', 'ikon' => 'check-circle', 'route' => 'transisi.verifikasi', 'aktif' => 'transisi.verifikasi', 'izin' => $verifUmum],
                ['label' => 'Periode judul', 'ikon' => 'calendar', 'route' => 'kelola.periode-judul', 'aktif' => 'kelola.periode-judul', 'izin' => fn (User $u) => $u->can(Izin::KelolaUjian->value) && ! $u->can(Izin::PutuskanJudul->value)],
                ['label' => 'Kelola seminar', 'ikon' => 'award', 'route' => 'kelola.ujian', 'aktif' => 'kelola.ujian*', 'izin' => Izin::KelolaUjian],
                ['label' => 'Penjadwalan seminar', 'ikon' => 'calendar', 'route' => 'kelola.jadwal', 'aktif' => 'kelola.jadwal*', 'izin' => Izin::KelolaUjian],
                ['label' => 'Kesediaan dosen', 'ikon' => 'user-check', 'route' => 'kelola.kesediaan', 'aktif' => 'kelola.kesediaan*', 'izin' => Izin::KelolaUjian],
                ['label' => 'Kelulusan', 'ikon' => 'graduation', 'route' => 'kelola.kelulusan', 'aktif' => 'kelola.kelulusan', 'izin' => fn (User $u) => $u->can(Izin::KelolaKelulusan->value) || $u->can(Izin::SetujuiSidang->value)],
                ['label' => 'Syarat & aturan seminar', 'ikon' => 'sliders', 'route' => 'pengaturan.syarat', 'aktif' => 'pengaturan.syarat', 'izin' => Izin::KelolaUjian],
            ]],
            ['grup' => 'Laporan', 'item' => [
                ['label' => 'Rekap & laporan', 'ikon' => 'gauge', 'route' => 'laporan', 'aktif' => 'laporan', 'izin' => Izin::LihatLaporan],
            ]],
            ['grup' => 'Data master', 'item' => [
                ['label' => 'Mahasiswa', 'ikon' => 'graduation', 'route' => 'master.mahasiswa', 'aktif' => 'master.mahasiswa*', 'izin' => Izin::LihatMaster],
                ['label' => 'Dosen', 'ikon' => 'briefcase', 'route' => 'master.dosen', 'aktif' => 'master.dosen*', 'izin' => Izin::LihatMaster],
                ['label' => 'Pendaftaran akun (QR)', 'ikon' => 'user-check', 'route' => 'kelola.aktivasi', 'aktif' => 'kelola.aktivasi', 'izin' => Izin::KelolaMaster],
                ['label' => 'Akun pengguna', 'ikon' => 'key', 'route' => 'akun.index', 'aktif' => 'akun.*', 'izin' => Izin::KelolaAkun],
            ]],
            ['grup' => 'Informasi publik', 'item' => [
                ['label' => 'Pengumuman', 'ikon' => 'megaphone', 'route' => 'kelola.pengumuman', 'aktif' => 'kelola.pengumuman*', 'izin' => Izin::KelolaPengumuman],
                ['label' => 'Asisten & FAQ', 'ikon' => 'sparkles', 'route' => 'kelola.faq', 'aktif' => 'kelola.faq', 'izin' => Izin::KelolaPengumuman],
                ['label' => 'Kelola panduan', 'ikon' => 'help', 'route' => 'kelola.panduan', 'aktif' => 'kelola.panduan', 'izin' => Izin::KelolaPengumuman],
                ['label' => 'Unduhan', 'ikon' => 'download', 'route' => 'kelola.unduhan', 'aktif' => 'kelola.unduhan*', 'izin' => Izin::KelolaPengumuman],
            ]],
            ['grup' => 'Admin', 'item' => [
                ['label' => 'Koreksi data', 'ikon' => 'pencil', 'route' => 'admin.koreksi', 'aktif' => 'admin.koreksi', 'izin' => fn (User $u) => $u->hasRole('admin')],
                ['label' => 'Log sistem', 'ikon' => 'clock', 'route' => 'admin.log-sistem', 'aktif' => 'admin.log-sistem', 'izin' => Izin::LihatLogSistem],
            ]],
            ['grup' => 'Pengaturan', 'item' => [
                ['label' => 'Umum & kalender', 'ikon' => 'calendar', 'route' => 'pengaturan.umum', 'aktif' => 'pengaturan.umum', 'izin' => Izin::KelolaPengaturan],
                ['label' => 'Akademik & KBK', 'ikon' => 'graduation', 'route' => 'pengaturan.akademik', 'aktif' => 'pengaturan.akademik', 'izin' => Izin::KelolaPengaturan],
                ['label' => 'Judul & bimbingan', 'ikon' => 'send', 'route' => 'pengaturan.judul', 'aktif' => 'pengaturan.judul', 'izin' => Izin::KelolaPengaturan],
                ['label' => 'Nilai & revisi', 'ikon' => 'award', 'route' => 'pengaturan.nilai', 'aktif' => 'pengaturan.nilai', 'izin' => Izin::KelolaPengaturan],
                ['label' => 'Akun & login', 'ikon' => 'key', 'route' => 'pengaturan.akun', 'aktif' => 'pengaturan.akun', 'izin' => Izin::KelolaPengaturan],
                ['label' => 'Penyimpanan', 'ikon' => 'cloud', 'route' => 'pengaturan.penyimpanan', 'aktif' => 'pengaturan.penyimpanan', 'izin' => Izin::KelolaPenyimpanan],
            ]],
        ];

        return collect($grup)->map(function ($g) use ($user) {
            $g['item'] = array_values(array_filter($g['item'], fn ($i) => match (true) {
                $i['izin'] === null => true,
                $i['izin'] instanceof \Closure => ($i['izin'])($user),
                default => $user->can($i['izin']->value),
            }));

            return $g;
        })->filter(fn ($g) => $g['item'] !== [])->values()->all();
    }
}
