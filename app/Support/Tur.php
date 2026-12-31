<?php

namespace App\Support;

use App\Enums\Peran;
use App\Models\User;

/**
 * Tur interaktif (driver.js, resources/js/tur.js). Satu langkah: el = selektor CSS, atau "teks:Label" (elemen di
 * halaman yang teksnya memuat label itu); el kosong = kotak di tengah. Langkah yang elemennya tidak ada dilewati.
 * Kunci "awal.{peran}" = tur pengenalan saat login pertama; "hal.{route}" = tur halaman (tombol "?" dan "Tunjukkan").
 */
class Tur
{
    /** @var array<string, array{judul: string, langkah: list<array{0: ?string, 1: string, 2: string}>}> */
    public const DAFTAR = [
        // ---- Pengenalan per peran -------------------------------------------------------------
        'awal.mahasiswa' => ['judul' => 'Pengenalan SIMTAMA untuk mahasiswa', 'langkah' => [
            [null, 'Selamat datang di SIMTAMA', 'Tur singkat ini menunjukkan bagian penting. Kamu bisa mengulanginya kapan saja dari tombol ? di kanan atas.'],
            ['[data-tur="langkah"]', 'Langkah berikutnya', 'Kartu ini selalu memberi tahu apa yang perlu kamu lakukan sekarang, dihitung dari datamu sendiri.'],
            ['[data-tur="menu:mahasiswa.skripsi"]', 'Pengajuan judul', 'Ajukan judul dan usulan pembimbing tanpa menunggu lulus Kompre. Ganti judul atau pindah jalur juga di sini.'],
            ['[data-tur="menu:mahasiswa.kompre"]', 'Ujian Kompre', 'Kompre dapat diambil terpisah. Kelulusan Kompre wajib sebelum mendaftar Sidang.'],
            ['[data-tur="menu:mahasiswa.bimbingan"]', 'Bimbingan', 'Catat setiap bimbingan, lalu minta ACC pembimbing setelah log cukup.'],
            ['[data-tur="menu:mahasiswa.ujian"]', 'Seminar & sidang', 'Daftar Sempro, Semhas, atau Sidang di awal bulan, lihat jadwal, dan unggah revisi.'],
            ['[data-tur="lonceng"]', 'Notifikasi', 'Setiap persetujuan, penolakan, dan jadwal baru muncul di sini.'],
            ['[data-tur="bantuan"]', 'Butuh bantuan?', 'Tombol ini berisi panduan halaman yang sedang dibuka, peta alur skripsi, dan Pusat Panduan.'],
            ['[data-tur="asisten"]', 'Tanya SIMTAMA', 'Tanya apa saja, misalnya "aku kurang apa untuk sempro?" atau "kenapa tombol daftar terkunci?".'],
        ]],
        'awal.dosen' => ['judul' => 'Pengenalan SIMTAMA untuk dosen', 'langkah' => [
            [null, 'Selamat datang di SIMTAMA', 'Tur singkat ini menunjukkan bagian penting. Ulangi kapan saja dari tombol ? di kanan atas.'],
            ['[data-tur="tugas"]', 'Perlu tindakan', 'Log bimbingan, ACC, revisi, dan pengesahan yang menunggu Anda terkumpul di sini.'],
            ['[data-tur="menu:dosen.bimbingan"]', 'Mahasiswa bimbingan', 'Daftar mahasiswa yang Anda bimbing sebagai PU/PP beserta tahapnya.'],
            ['[data-tur="menu:dosen.persetujuan"]', 'Persetujuan', 'Setujui log bimbingan, ACC proposal, rekomendasi, dan revisi dari satu halaman.'],
            ['[data-tur="menu:dosen.ujian"]', 'Seminar & ujian', 'Jadwal seminar dan sidang yang Anda hadiri sebagai pembimbing atau penguji.'],
            ['[data-tur="menu:dosen.jadwal"]', 'Jadwal & pengumuman', 'Atur jadwal bimbingan, kontak, masa tidak tersedia, dan kirim pengumuman ke mahasiswa bimbingan.'],
            ['[data-tur="menu:akademik.pengesahan"]', 'Pengesahan data akademik', 'Sahkan SKS, IPK, dan transkrip mahasiswa wali Anda.'],
            ['[data-tur="lonceng"]', 'Notifikasi', 'Permintaan baru dari mahasiswa dan prodi muncul di sini.'],
            ['[data-tur="bantuan"]', 'Bantuan', 'Panduan halaman, peta alur skripsi, dan Pusat Panduan.'],
            ['[data-tur="asisten"]', 'Tanya SIMTAMA', 'Tanyakan aturan, atau ketik nama mahasiswa bimbingan untuk melihat statusnya.'],
        ]],
        'awal.koordinator-skripsi' => ['judul' => 'Pengenalan untuk Koordinator Skripsi', 'langkah' => [
            [null, 'Selamat datang, Koordinator Skripsi', 'Tur singkat ini menunjukkan halaman yang paling sering Anda pakai.'],
            ['[data-tur="tugas"]', 'Perlu tindakan', 'Pengajuan judul, ACC, dan penetapan penguji yang menunggu.'],
            ['[data-tur="menu:koord.judul"]', 'Pengajuan judul', 'Setujui judul sekaligus tetapkan PU dan PP, minta revisi, atau tolak.'],
            ['[data-tur="menu:koord.acc"]', 'ACC & perubahan', 'ACC proposal tahap akhir, perubahan judul, dan pindah jalur.'],
            ['[data-tur="menu:koord.penguji"]', 'Penetapan penguji', 'Tetapkan ketua dan anggota penguji untuk seminar yang berkasnya sudah valid.'],
            ['[data-tur="menu:koord.pembimbing"]', 'Pembimbing & beban', 'Pantau beban bimbingan dan ganti pembimbing bila perlu.'],
            ['[data-tur="bantuan"]', 'Bantuan', 'Panduan halaman, peta alur skripsi, dan Pusat Panduan.'],
            ['[data-tur="asisten"]', 'Tanya SIMTAMA', 'Ketik nama atau NPM untuk mengecek mahasiswa.'],
        ]],
        'awal.koordinator-prodi' => ['judul' => 'Pengenalan untuk Koordinator Prodi', 'langkah' => [
            [null, 'Selamat datang, Koordinator Prodi', 'Tur singkat ini menunjukkan halaman yang paling sering Anda pakai.'],
            ['[data-tur="tugas"]', 'Perlu tindakan', 'Rekomendasi sidang yang menunggu persetujuan Anda.'],
            ['[data-tur="menu:kaprodi.sidang"]', 'Rekomendasi sidang', 'Setujui rekomendasi sidang setelah PU dan PP setuju.'],
            ['[data-tur="menu:laporan"]', 'Rekap & laporan', 'Statistik lama skripsi, mahasiswa yang macet, kinerja dosen, dan rekap akreditasi.'],
            ['[data-tur="bantuan"]', 'Bantuan', 'Panduan halaman, peta alur skripsi, dan Pusat Panduan.'],
            ['[data-tur="asisten"]', 'Tanya SIMTAMA', 'Ketik nama atau NPM untuk mengecek mahasiswa.'],
        ]],
        'awal.staf' => ['judul' => 'Pengenalan untuk Staf Prodi', 'langkah' => [
            [null, 'Selamat datang, Staf Prodi', 'Tur singkat ini menunjukkan halaman yang paling sering Anda pakai.'],
            ['[data-tur="tugas"]', 'Perlu tindakan', 'Berkas yang perlu diverifikasi, seminar yang perlu dijadwalkan, dan lainnya.'],
            ['[data-tur="menu:master.mahasiswa"]', 'Data master', 'Data mahasiswa dan dosen, termasuk impor CSV.'],
            ['[data-tur="menu:akun.index"]', 'Akun', 'Buat akun, reset sandi ke tanggal lahir, dan cetak kartu akun.'],
            ['[data-tur="menu:kelola.kompre"]', 'Kompre', 'Periksa berkas, tetapkan peserta, dan catat nilai Kompre.'],
            ['[data-tur="menu:kelola.ujian"]', 'Seminar & sidang', 'Verifikasi berkas, jadwalkan, cetak BA kosong, isi nilai, dan kunci hasil.'],
            ['[data-tur="menu:kelola.kelulusan"]', 'Kelulusan', 'Periksa berkas administrasi akhir dan sahkan kelulusan.'],
            ['[data-tur="menu:kelola.panduan"]', 'Panduan', 'Tulis dan perbarui artikel panduan untuk setiap peran.'],
            ['[data-tur="bantuan"]', 'Bantuan', 'Panduan halaman yang sedang dibuka.'],
            ['[data-tur="asisten"]', 'Tanya SIMTAMA', 'Ketik nama atau NPM untuk mengecek mahasiswa.'],
        ]],
        'awal.admin' => ['judul' => 'Pengenalan untuk Admin', 'langkah' => [
            [null, 'Selamat datang, Admin', 'Tur singkat ini menunjukkan pengaturan utama sistem.'],
            ['[data-tur="menu:pengaturan.umum"]', 'Umum & kalender', 'Identitas prodi, kop surat, hari kerja, libur, dan periode pendaftaran.'],
            ['[data-tur="menu:pengaturan.nilai"]', 'Nilai & revisi', 'Skala nilai huruf, batas revisi, pengingat, dan ambang kemiripan judul.'],
            ['[data-tur="menu:pengaturan.syarat"]', 'Seminar & syarat', 'Syarat berkas tiap ujian dan batas ukuran unggahan.'],
            ['[data-tur="menu:pengaturan.penyimpanan"]', 'Penyimpanan', 'Tempat berkas disimpan (Google Drive atau S3).'],
            ['[data-tur="menu:akun.index"]', 'Akun', 'Kelola akun dan peran; Anda juga bisa masuk sebagai pengguna lain.'],
            ['[data-tur="menu:admin.koreksi"]', 'Koreksi data', 'Perbaiki tahap, ujian, atau Kompre yang salah. Semua tercatat di log admin.'],
            ['[data-tur="bantuan"]', 'Bantuan', 'Panduan halaman yang sedang dibuka.'],
        ]],

        // ---- Tur halaman ----------------------------------------------------------------------
        'hal.dashboard' => ['judul' => 'Beranda', 'langkah' => [
            ['[data-tur="langkah"]', 'Langkah berikutnya', 'Yang perlu kamu lakukan sekarang. Tombolnya langsung membuka halaman yang tepat.'],
            ['[data-tur="tugas"]', 'Perlu tindakan', 'Hal yang menunggu tindakan Anda.'],
            ['[data-tur="bantuan"]', 'Bantuan', 'Panduan halaman, peta alur, dan Pusat Panduan.'],
        ]],
        'hal.mahasiswa.skripsi' => ['judul' => 'Pengajuan judul & pembimbing', 'langkah' => [
            ['[data-tur="judul"]', 'Pengajuan judul', 'Ajukan judul dan usulan pembimbing tanpa menunggu lulus Kompre. Lihat status, pembimbing, dan ajukan perubahan judul atau jalur di sini.'],
            ['teks:Kirim ke Koordinator Skripsi', 'Kirim pengajuan', 'Isi judul, ringkasan, KBK, dan usulan PU/PP, lalu kirim ke Koordinator Skripsi.'],
            ['teks:Riwayat pengajuan', 'Riwayat pengajuan', 'Status setiap pengajuan judul dan catatan dari Koordinator Skripsi.'],
            ['teks:Perubahan judul & jalur', 'Perubahan judul & jalur', 'Ganti judul (Lamp. 24) atau pindah jalur reguler/publikasi lewat persetujuan PU, PP, dan Koordinator Skripsi.'],
        ]],
        'hal.mahasiswa.bimbingan' => ['judul' => 'Bimbingan', 'langkah' => [
            ['teks:Catat', 'Catat bimbingan', 'Catat tanggal, pembimbing, dan topik setiap selesai bimbingan. Dosen menyetujui log ini.'],
            ['teks:Log bimbingan', 'Log bimbingan', 'Log yang sudah disetujui dihitung untuk syarat ACC.'],
            ['teks:Kirim permohonan', 'Minta ACC', 'Setelah log cukup, kirim permohonan ACC atau rekomendasi ke pembimbing.'],
        ]],
        'hal.mahasiswa.ujian' => ['judul' => 'Seminar & sidang', 'langkah' => [
            ['teks:Syarat otomatis', 'Syarat otomatis', 'Daftar syarat yang dicek sistem dari datamu. Semua harus centang hijau.'],
            ['teks:Kirim ke staf prodi', 'Daftar', 'Unggah berkas syarat lalu kirim ke staf prodi saat periode awal bulan dibuka.'],
            ['teks:Kirim revisi', 'Revisi', 'Setelah seminar, unggah revisi di sini untuk diperiksa PU dan PP.'],
            ['teks:Riwayat', 'Riwayat', 'Riwayat pendaftaran seminar dan sidangmu.'],
        ]],
        'hal.mahasiswa.kompre' => ['judul' => 'Ujian Kompre', 'langkah' => [
            ['[data-tur="judul"]', 'Ujian Kompre', 'Daftar Kompre di akhir bulan. Pendaftaran disetujui Dosen PA, lalu diperiksa staf.'],
            ['teks:Kirim ke Dosen PA', 'Kirim pendaftaran', 'Lengkapi isian lalu kirim ke Dosen PA.'],
            ['teks:Riwayat', 'Riwayat', 'Status pendaftaran dan nilai Kompre.'],
        ]],
        'hal.mahasiswa.akademik' => ['judul' => 'Data akademik', 'langkah' => [
            ['teks:Data akademik', 'Data akademik', 'Isi SKS lulus, IPK, nilai D/E, dan unggah transkrip.'],
            ['teks:Kirim ke Dosen PA', 'Kirim untuk disahkan', 'Dosen PA mengesahkan datamu. Angka yang sah dipakai untuk syarat Kompre dan ujian.'],
            ['teks:Riwayat pengesahan', 'Riwayat', 'Riwayat pengesahan dan catatan dari Dosen PA.'],
        ]],
        'hal.dosen.persetujuan' => ['judul' => 'Persetujuan', 'langkah' => [
            ['[data-tur="judul"]', 'Persetujuan', 'Semua yang menunggu persetujuan Anda: log bimbingan, ACC, rekomendasi, dan revisi.'],
            ['teks:Setujui semua', 'Setujui sekaligus', 'Setujui semua log yang dipilih sekaligus. Penolakan wajib memakai catatan.'],
        ]],
        'hal.koord.judul' => ['judul' => 'Pengajuan judul', 'langkah' => [
            ['[data-tur="judul"]', 'Pengajuan judul', 'Pengajuan judul mahasiswa, lengkap dengan cek kemiripan judul dan saran pembimbing.'],
            ['teks:Setujui & tetapkan PU/PP', 'Setujui', 'Setujui judul sekaligus tetapkan PU dan PP. Sistem mengecek syarat dan kuota.'],
            ['teks:Minta revisi', 'Minta revisi', 'Kembalikan ke mahasiswa dengan catatan.'],
            ['teks:Tolak', 'Tolak', 'Tolak pengajuan. Catatan wajib diisi.'],
        ]],
        'hal.koord.penguji' => ['judul' => 'Penetapan penguji', 'langkah' => [
            ['teks:Perlu penguji', 'Perlu penguji', 'Seminar yang berkasnya sudah valid dan menunggu penguji.'],
            ['teks:Tetapkan & kabari', 'Tetapkan', 'Pilih ketua (syarat PU) dan anggota (syarat PP). Saran penguji membantu memilih.'],
        ]],
        'hal.kelola.ujian' => ['judul' => 'Seminar & sidang', 'langkah' => [
            ['[data-tur="judul"]', 'Seminar & sidang', 'Pendaftaran seminar dan sidang: verifikasi berkas, jadwal, dan hari-H.'],
            ['teks:Tandai sisanya valid', 'Verifikasi berkas', 'Periksa berkas satu per satu, tolak dengan catatan, atau tandai sisanya valid.'],
            ['teks:Simpan', 'Jadwalkan', 'Atur tanggal dan ruang. Jadwal yang bentrok ditolak otomatis.'],
        ]],
        'hal.kelola.kompre' => ['judul' => 'Kompre', 'langkah' => [
            ['teks:Valid, jadikan peserta', 'Periksa berkas', 'Berkas lengkap: jadikan peserta. Bila kurang, kembalikan untuk perbaikan.'],
            ['teks:Simpan & kabari', 'Penguji & jadwal', 'Tetapkan penguji, jadwal, dan ruang, lalu kabari peserta.'],
            ['teks:Simpan nilai', 'Nilai', 'Isi nilai kedua klaster. Lulus bila rata-rata mencapai batas lulus.'],
        ]],
        'hal.akun.index' => ['judul' => 'Akun', 'langkah' => [
            ['[data-tur="judul"]', 'Akun', 'Semua akun pengguna dan perannya.'],
            ['teks:Reset sandi', 'Reset sandi', 'Sandi direset ke tanggal lahir (ddmmyyyy) dan wajib diganti setelah masuk.'],
            ['teks:Sandi baru & cetak kartu', 'Kartu akun massal', 'Cetak kartu akun untuk akun tanpa email yang belum pernah masuk.'],
        ]],
    ];

    public static function ada(string $kunci): bool
    {
        return isset(self::DAFTAR[$kunci]);
    }

    /** @return list<array{el: ?string, judul: string, teks: string}> */
    public static function langkah(string $kunci): array
    {
        return array_map(fn ($l) => ['el' => $l[0], 'judul' => $l[1], 'teks' => $l[2]], self::DAFTAR[$kunci]['langkah'] ?? []);
    }

    public static function judul(string $kunci): ?string
    {
        return self::DAFTAR[$kunci]['judul'] ?? null;
    }

    /** Kunci tur pengenalan untuk peran aktif akun. */
    public static function awal(User $u): ?string
    {
        $peran = $u->peranAktif();

        return $peran && self::ada('awal.'.$peran->value) ? 'awal.'.$peran->value : null;
    }

    public static function halaman(?string $route): ?string
    {
        return $route && self::ada('hal.'.$route) ? 'hal.'.$route : null;
    }

    /** Tur pengenalan dimulai otomatis di beranda bila belum pernah selesai/ditutup. */
    public static function otomatis(User $u): ?string
    {
        $kunci = self::awal($u);
        if (! $kunci || $u->must_change_password || session('penyamar_id') || in_array($kunci, $u->tur_selesai ?? [], true)) {
            return null;
        }

        return $kunci;
    }

    /** @return array<string, string> kunci => judul, untuk pilihan di formulir panduan */
    public static function pilihan(): array
    {
        return collect(self::DAFTAR)->map(fn ($t) => $t['judul'])->all();
    }

    public static function peranAwal(Peran $p): string
    {
        return 'awal.'.$p->value;
    }
}
