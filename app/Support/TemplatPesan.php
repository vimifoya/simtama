<?php

namespace App\Support;

/**
 * Templat notifikasi (lonceng, email, push) yang bisa diubah admin di Pengaturan → Notifikasi.
 * Teks bawaan di DAFTAR; ubahan admin di pengaturan `templat.{kode}` = ['judul' => .., 'isi' => ..].
 * {nama} = nama penerima (diisi saat dikirim), variabel lain diisi pemanggil.
 */
class TemplatPesan
{
    /** @var array<string, array{label: string, penerima: string, var: array<string, string>, judul: string, isi: string}> */
    public const DAFTAR = [
        'judul_dibuka' => ['label' => 'Periode pengajuan judul dibuka', 'penerima' => 'Mahasiswa',
            'var' => ['rentang' => '1 – 7 Feb 2027'],
            'judul' => 'Pengajuan judul dibuka', 'isi' => 'Pengajuan judul skripsi dibuka {rentang}.'],
        'kalender_kosong' => ['label' => 'Kalender pendaftaran belum diisi', 'penerima' => 'Staf',
            'var' => ['jenis' => 'Kompre, Sempro'],
            'judul' => 'Kalender pendaftaran belum diisi', 'isi' => 'Belum ada jadwal pendaftaran berikutnya untuk {jenis}. Isi di kalender pendaftaran agar mahasiswa bisa mendaftar.'],
        'judul_setuju' => ['label' => 'Judul disetujui', 'penerima' => 'Mahasiswa',
            'var' => ['pu' => 'Dr. Budi, M.Kom.', 'pp' => 'Sari, M.T.'],
            'judul' => 'Judul disetujui', 'isi' => 'Judul Anda disetujui. PU: {pu}, PP: {pp}. Silakan mulai bimbingan proposal.'],
        'judul_kembali' => ['label' => 'Judul perlu revisi / ditolak', 'penerima' => 'Mahasiswa',
            'var' => ['status' => 'Judul perlu revisi', 'catatan' => 'Perjelas objek penelitian.'],
            'judul' => '{status}', 'isi' => 'Catatan Koordinator Skripsi: {catatan}'],
        'reviewer_ditunjuk' => ['label' => 'Ditunjuk sebagai reviewer judul', 'penerima' => 'Dosen',
            'var' => ['peran' => 'calon PU', 'mahasiswa' => 'Andi (G1A021001)', 'judul_skripsi' => 'Sistem Informasi ...', 'tenggat' => '23 Des 2026'],
            'judul' => 'Review judul skripsi', 'isi' => 'Anda diminta mereview judul dan draf proposal {mahasiswa} sebagai {peran}: "{judul_skripsi}". Mohon diputuskan paling lambat {tenggat}.'],
        'review_masuk' => ['label' => 'Hasil review judul masuk', 'penerima' => 'Koordinator Skripsi',
            'var' => ['mahasiswa' => 'Andi (G1A021001)', 'judul_skripsi' => 'Sistem Informasi ...'],
            'judul' => 'Hasil review judul masuk', 'isi' => 'Semua reviewer sudah memberi keputusan untuk judul {mahasiswa}: "{judul_skripsi}". Silakan putuskan.'],
        'pengingat_review' => ['label' => 'Pengingat tenggat review judul', 'penerima' => 'Dosen',
            'var' => ['mahasiswa' => 'Andi (G1A021001)', 'judul_skripsi' => 'Sistem Informasi ...', 'tenggat' => '23 Des 2026', 'keadaan' => 'berakhir besok'],
            'judul' => 'Tenggat review judul {keadaan}', 'isi' => 'Review judul {mahasiswa}: "{judul_skripsi}" {keadaan} ({tenggat}).'],
        'laporan_diterima' => ['label' => 'Laporan masalah diterima', 'penerima' => 'Pelapor',
            'var' => ['nomor' => '#LM-0001'],
            'judul' => 'Laporan {nomor} diterima', 'isi' => 'Terima kasih, laporan masalah sistem {nomor} sudah diterima admin. Perkembangannya bisa dilihat di Laporanku.'],
        'laporan_ditanggapi' => ['label' => 'Laporan masalah ditanggapi', 'penerima' => 'Pelapor',
            'var' => ['nomor' => '#LM-0001', 'status' => 'Diproses'],
            'judul' => 'Laporan {nomor}: {status}', 'isi' => 'Admin menanggapi laporan masalah {nomor}. Status: {status}.'],
        'laporan_selesai' => ['label' => 'Laporan masalah selesai', 'penerima' => 'Pelapor',
            'var' => ['nomor' => '#LM-0001'],
            'judul' => 'Laporan {nomor} selesai', 'isi' => 'Masalah pada laporan {nomor} sudah diperbaiki. Mohon dicek: sudah beres?'],
        'laporan_baru' => ['label' => 'Laporan masalah baru', 'penerima' => 'Admin',
            'var' => ['nomor' => '#LM-0001', 'pelapor' => 'Andi (Mahasiswa)', 'jenis' => 'Tidak bisa dipakai'],
            'judul' => 'Laporan masalah {nomor}', 'isi' => '{pelapor} melaporkan masalah sistem: {jenis}.'],
        'tasted_perbarui' => ['label' => 'Data TASTED perlu diperbarui', 'penerima' => 'Staf',
            'var' => ['jenis' => 'Seminar Proposal', 'mahasiswa' => 'Andi (G1A021001)', 'perubahan' => 'jadwal berubah'],
            'judul' => 'Perbarui data di TASTED', 'isi' => '{jenis} {mahasiswa} sudah dicatat di TASTED, lalu {perubahan}. Perbarui di TASTED dan cetak ulang BA.'],
        'bimbingan_baru' => ['label' => 'Mahasiswa bimbingan baru', 'penerima' => 'Dosen',
            'var' => ['peran' => 'Pembimbing Utama', 'mahasiswa' => 'Andi (G1A021001)', 'judul_skripsi' => 'Sistem Informasi ...'],
            'judul' => 'Mahasiswa bimbingan baru', 'isi' => 'Anda ditetapkan sebagai {peran} untuk {mahasiswa}: "{judul_skripsi}".'],
        'penguji' => ['label' => 'Ditetapkan sebagai penguji', 'penerima' => 'Dosen',
            'var' => ['peran' => 'ketua penguji', 'jenis' => 'Seminar Proposal', 'mahasiswa' => 'Andi (G1A021001)'],
            'judul' => 'Penguji {jenis}', 'isi' => 'Anda ditetapkan sebagai {peran} {jenis} {mahasiswa}. Periksa kesediaan menguji Anda di menu Kesediaan menguji.'],
        'kesediaan_buka' => ['label' => 'Permintaan mengisi kesediaan menguji', 'penerima' => 'Dosen',
            'var' => ['masa' => '15 – 28 Feb 2027'],
            'judul' => 'Isi kesediaan menguji', 'isi' => 'Isi kesediaan untuk seminar {masa}, lalu tekan "Kesediaan saya sudah sesuai".'],
        'jadwal_mhs' => ['label' => 'Jadwal seminar/sidang terbit', 'penerima' => 'Mahasiswa',
            'var' => ['jenis' => 'Seminar Proposal', 'waktu' => 'Senin, 15 Februari 2027 08:00', 'ruang' => 'Ruang Seminar Informatika', 'batas_naskah' => 'Rabu, 10 Februari 2027'],
            'judul' => 'Jadwal {jenis}', 'isi' => '{waktu}, {ruang}. Serahkan naskah fisik ke 2 pembimbing dan 2 penguji paling lambat {batas_naskah}.'],
        'jadwal_dosen' => ['label' => 'Jadwal seminar/sidang terbit', 'penerima' => 'Dosen',
            'var' => ['jenis' => 'Sempro', 'mahasiswa' => 'Andi', 'waktu' => 'Senin, 15 Februari 2027 08:00', 'ruang' => 'Ruang Seminar Informatika', 'peran' => 'ketua penguji'],
            'judul' => 'Jadwal {jenis} {mahasiswa}', 'isi' => '{waktu}, {ruang}. Anda sebagai {peran}.'],
        'jadwal_ubah' => ['label' => 'Perubahan jadwal mendadak', 'penerima' => 'Mahasiswa & dosen',
            'var' => ['jenis' => 'Sempro', 'mahasiswa' => 'Andi', 'rincian' => 'Jadwal lama Senin, 15 Februari 2027 08:00. Jadwal baru Selasa, 16 Februari 2027 10:00, Ruang Seminar Informatika.', 'alasan' => 'Ruang dipakai rapat fakultas'],
            'judul' => 'Perubahan jadwal {jenis} {mahasiswa}', 'isi' => '{rincian}'],
        'tenggat' => ['label' => 'Pengingat tenggat', 'penerima' => 'Mahasiswa',
            'var' => ['apa' => 'Batas revisi Seminar Proposal', 'tanggal' => 'Senin, 15 Maret 2027', 'kapan' => '3 hari lagi'],
            'judul' => 'Tenggat {kapan}', 'isi' => '{apa} jatuh pada {tanggal} ({kapan}).'],
        'lulus' => ['label' => 'Kelulusan disahkan', 'penerima' => 'Mahasiswa',
            'var' => ['nilai' => '85,40', 'huruf' => 'A'],
            'judul' => 'Selamat, Anda lulus skripsi', 'isi' => 'Nilai akhir {nilai} ({huruf}). Lembar nilai ber-QR bisa diunduh.'],
    ];

    /** Pembungkus semua email. */
    public const EMAIL = [
        'templat.email.salam' => 'Halo, {nama}',
        'templat.email.penutup' => "Salam,\nStaf Prodi {prodi}",
        'templat.email.kaki' => 'Email ini dikirim otomatis oleh SIMTAMA. Mohon tidak membalas email ini.',
    ];

    /** @return array{judul: string, isi: string} */
    public static function teks(string $kode): array
    {
        $bawaan = self::DAFTAR[$kode] ?? abort(500, "Templat $kode tidak dikenal");
        $ubah = (array) (pengaturan("templat.$kode") ?? []);

        return ['judul' => filled($ubah['judul'] ?? null) ? $ubah['judul'] : $bawaan['judul'], 'isi' => filled($ubah['isi'] ?? null) ? $ubah['isi'] : $bawaan['isi']];
    }

    public static function diubah(string $kode): bool
    {
        return filled(pengaturan("templat.$kode"));
    }

    /**
     * Judul & isi siap kirim ({nama} dibiarkan untuk diisi per penerima).
     *
     * @param  array<string, scalar|null>  $data
     * @return array{0: string, 1: string}
     */
    public static function isi(string $kode, array $data): array
    {
        $t = self::teks($kode);

        return [self::ganti($t['judul'], $data), self::ganti($t['isi'], $data)];
    }

    /** @param array<string, scalar|null> $data */
    public static function ganti(string $teks, array $data): string
    {
        $ganti = ['{prodi}' => (string) pengaturan('prodi.nama')];
        foreach ($data as $k => $v) {
            $ganti['{'.$k.'}'] = (string) $v;
        }

        return trim(strtr($teks, $ganti));
    }

    public static function email(string $kunci): string
    {
        return (string) (pengaturan($kunci) ?? self::EMAIL[$kunci]);
    }
}
