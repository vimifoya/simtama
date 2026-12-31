<?php

namespace App\Support;

/**
 * Batas ukuran per jenis unggahan di luar syarat berkas ujian (syarat punya kolom `maks_mb` sendiri).
 * Disimpan di pengaturan `penyimpanan.maks_per_jenis` (jenis => MB); kosong = ikut batas umum `penyimpanan.maks_mb`.
 */
class BatasUnggah
{
    public const KUNCI = 'penyimpanan.maks_per_jenis';

    public const JENIS = [
        'transkrip_kompre' => ['Transkrip nilai', 'Pendaftaran Ujian Komprehensif'],
        'proposal_judul' => ['Draf proposal', 'Pengajuan judul'],
        'log_bimbingan' => ['Lampiran log bimbingan', 'Draf, PPT, foto coretan'],
        'naskah_acc' => ['Naskah permohonan ACC', 'ACC proposal, rekomendasi Semhas/Sidang, ACC artikel'],
        'revisi_ujian' => ['Naskah revisi', 'Revisi seminar & sidang'],
        'artikel_naskah' => ['Naskah artikel', 'Pengiriman artikel ke jurnal/konferensi'],
        'artikel_riwayat' => ['Bukti status artikel', 'LoA, email reviewer, dll.'],
        'perubahan' => ['Lampiran perubahan', 'Ganti judul (Lamp. 24) & pindah jalur (Lamp. 20)'],
        'riwayat_transisi' => ['Berkas riwayat transisi', 'Transkrip, SK, kartu bimbingan, BA & LoA lama mahasiswa transisi'],
        'bukti_atas_nama' => ['Scan berita acara & persetujuan', 'Berita acara bertanda tangan, lembar persetujuan revisi'],
        'template_syarat' => ['Template syarat', 'Unggahan staf di Pengaturan → Syarat'],
        'pengumuman_dosen' => ['Lampiran pengumuman dosen', 'Pengumuman dosen untuk mahasiswa bimbingan'],
        'gambar_panduan' => ['Gambar panduan', 'Gambar artikel Pusat Panduan'],
        'laporan_masalah' => ['Tangkapan layar laporan masalah', 'Laporan masalah sistem ke admin'],
    ];

    public static function umum(): int
    {
        return (int) pengaturan('penyimpanan.maks_mb', 20);
    }

    /** @return array<string, int> */
    public static function khusus(): array
    {
        return array_filter(array_map('intval', (array) pengaturan(self::KUNCI, [])), fn ($mb) => $mb > 0);
    }

    public static function mb(string $jenis): int
    {
        return self::khusus()[$jenis] ?? self::umum();
    }

    public static function kb(string $jenis): int
    {
        return self::mb($jenis) * 1024;
    }
}
