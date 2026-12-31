<?php

namespace Database\Seeders;

use App\Models\Persyaratan;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Syarat administrasi awal per jenis (Panduan Skripsi 2026 §2.3–2.4).
 * Surat rekomendasi (ACC/rekomendasi berjenjang), kartu bimbingan, dan berita acara seminar
 * sebelumnya tidak diunggah: sudah tercatat di sistem.
 * Tiap jenis hanya diisi bila belum ada syaratnya; selanjutnya prodi mengubahnya sendiri.
 *
 * Kolom baris: [nama, keterangan, tipe, ttd_basah, maks_mb, jalur, kondisi, wajib]
 */
class PersyaratanAwalSeeder extends Seeder
{
    /** Berkas yang sama di Sempro, Semhas, dan Sidang: cukup diunggah sekali (kolom `kunci`). */
    public const SEKALI = [
        'Laporan PPL (Capstone Project) — PDF',
        'Laporan PPL (Capstone Project) — Word',
        'Laporan KP — PDF',
        'Laporan KP — Word',
        'Sistem/aplikasi PPL & KP (ZIP)',
    ];

    public function run(): void
    {
        if (! Schema::hasColumn('persyaratan', 'kondisi')) {
            return; // dijalankan ulang oleh migrasi fase 4
        }
        $laporan = [
            ['Laporan PPL (Capstone Project) — PDF', 'Dengan halaman persetujuan & pengesahan bertanda tangan.', 'pdf', false, null],
            ['Laporan PPL (Capstone Project) — Word', null, 'doc,docx', false, null],
            ['Laporan KP — PDF', 'Dengan halaman persetujuan & pengesahan bertanda tangan.', 'pdf', false, null],
            ['Laporan KP — Word', null, 'doc,docx', false, null],
            ['Sistem/aplikasi PPL & KP (ZIP)', 'Pastikan bisa dijalankan; staf memeriksa saat verifikasi.', 'zip,rar,7z', false, 200],
        ];
        $lewatBatas = fn (string $tahap) => ['Surat keterangan PU & PP (lewat batas waktu)', "Wajib karena {$tahap}. Sertakan alasan dan rencana penyelesaian.", 'pdf', true, null, null, 'lewat_batas'];

        $this->isi('sempro', [
            ['Naskah proposal', 'Naskah yang sudah di-ACC pembimbing, tanpa cap ACC reviewer di sampul.', 'pdf', false, null],
            ['Formulir pendaftaran Seminar Proposal', null, 'pdf', true, null],
            ['Pernyataan komitmen jalur publikasi ilmiah', 'Lampiran 20.', 'pdf', true, null, 'publikasi'],
            ['Surat kesesuaian KBK PU dengan judul', 'Lampiran 8 / Lampiran 10.', 'pdf', true, null],
            ['Surat verifikasi PP dengan judul', null, 'pdf', true, null],
            ['Surat kesesuaian judul dengan visi misi Informatika', 'Lampiran 3.', 'pdf', true, null],
            ['Bukti pembayaran UKT terakhir', null, 'pdf,jpg,jpeg,png', false, null],
            ['KRS terakhir', 'Ditandatangani mahasiswa, Dosen PA, dan Wakil Dekan Akademik.', 'pdf', true, null],
            ['Kartu menghadiri Seminar Proposal', 'Minimal 15 tanda tangan (Lampiran 5).', 'pdf', true, null],
            ...$laporan,
            ['PPT presentasi PPL & KP', null, 'ppt,pptx,pdf,zip', false, 50],
        ]);

        $this->isi('semhas', [
            ['Naskah hasil penelitian', 'Naskah yang sudah disetujui PU dan PP.', 'pdf', false, null],
            ['Formulir pendaftaran Seminar Hasil', null, 'pdf', true, null],
            ['Surat bebas mata kuliah bermaterai', 'Diketahui Dosen PA (Lampiran 18).', 'pdf', true, null],
            $lewatBatas('Seminar Hasil lebih dari 12 bulan setelah Seminar Proposal'),
            ['Bukti pembayaran UKT terakhir', null, 'pdf,jpg,jpeg,png', false, null],
            ['KRS terakhir', 'Ditandatangani mahasiswa, Dosen PA, dan Wakil Dekan Akademik.', 'pdf', true, null],
            ['Kartu menghadiri Seminar Hasil', 'Minimal 15 tanda tangan (Lampiran 6).', 'pdf', true, null],
            ...$laporan,
            ['Laporan Seminar Proposal — PDF & Word (ZIP)', 'Dengan halaman persetujuan & pengesahan bertanda tangan.', 'pdf,zip', false, null],
            ['PPT presentasi PPL, KP & proposal', null, 'ppt,pptx,pdf,zip', false, 50],
        ]);

        $this->isi('sidang', [
            ['Naskah skripsi', 'Naskah yang sudah disetujui PU, PP, dan diketahui Koordinator Program Studi.', 'pdf', false, null],
            ['Formulir pendaftaran Sidang Skripsi', null, 'pdf', true, null],
            ['Surat keterangan telah melengkapi syarat ujian skripsi', 'Dari Koordinator Program Studi (Lampiran 19).', 'pdf', true, null],
            $lewatBatas('Sidang melewati batas waktu (reguler 3 bulan setelah Semhas, publikasi 6 bulan setelah Sempro)'),
            ['Bukti pembayaran UKT terakhir (asli)', null, 'pdf,jpg,jpeg,png', true, null],
            ['Surat bebas pinjam alat Laboratorium Komputer Informatika', null, 'pdf', true, null],
            ['KRS terakhir', 'Ditandatangani mahasiswa, Dosen PA, dan Wakil Dekan Akademik.', 'pdf', true, null],
            ['Kartu Tanda Mahasiswa (KTM)', null, 'pdf,jpg,jpeg,png', false, null],
            ['Surat pernyataan keorisinalan judul skripsi', null, 'pdf', true, null],
            ['Surat pernyataan penggunaan AI', 'Lampiran 21.', 'pdf', true, null],
            ['Surat bebas mata kuliah bermaterai', 'Diketahui Dosen PA (Lampiran 18).', 'pdf', true, null],
            ['Sertifikat TOEFL', 'Skor minimal 430 (UPA Bahasa Inggris atau TOEFL ITP). Asli ditunjukkan ke staf.', 'pdf,jpg,jpeg,png', true, null],
            ['Hasil Turnitin + formulir GKM', 'Similaritas maksimal 20%, formulir ditandatangani GKM (Lampiran 23).', 'pdf', true, null],
            ...$laporan,
            ['Laporan proposal & hasil skripsi — PDF & Word (ZIP)', 'Dengan halaman persetujuan & pengesahan bertanda tangan.', 'pdf,zip', false, null],
            ['PPT presentasi PPL, KP, proposal & hasil', null, 'ppt,pptx,pdf,zip', false, 50],
        ]);

        $this->isi('akhir', [
            ['Naskah skripsi final — PDF', 'Sudah memuat semua perbaikan dan halaman pengesahan bertanda tangan.', 'pdf', false, null],
            ['Naskah skripsi final — Word', null, 'doc,docx', false, null],
            ['Lembar pengesahan skripsi', 'Asli bertanda tangan diserahkan ke staf prodi.', 'pdf', true, null],
            ['Kode program / sistem final (ZIP)', null, 'zip,rar,7z', false, 200, null, null, false],
        ]);
    }

    /** @param list<array> $baris */
    protected function isi(string $untuk, array $baris): void
    {
        if (Persyaratan::query()->where('untuk', $untuk)->exists()) {
            return;
        }
        $kunci = Schema::hasColumn('persyaratan', 'kunci');
        foreach ($baris as $i => $b) {
            [$nama, $ket, $tipe, $ttd, $maks] = $b;
            Persyaratan::query()->create(($kunci && $untuk !== 'akhir' && in_array($nama, self::SEKALI, true) ? ['kunci' => Str::slug($nama)] : []) + [
                'untuk' => $untuk, 'jalur' => $b[5] ?? null, 'kondisi' => $b[6] ?? null, 'nama' => $nama, 'keterangan' => $ket,
                'tipe' => $tipe, 'ttd_basah' => $ttd, 'maks_mb' => $maks, 'wajib' => $b[7] ?? true, 'urutan' => ($i + 1) * 10,
            ]);
        }
    }
}
