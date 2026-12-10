<?php

namespace Database\Seeders;

use App\Models\Persyaratan;
use Illuminate\Database\Seeder;

/**
 * Syarat administrasi Seminar Proposal awal (Panduan Skripsi 2026 §2.3).
 * Surat rekomendasi (ACC) dan kartu bimbingan tidak diunggah: sudah tercatat di sistem.
 * Hanya diisi bila belum ada syarat sama sekali; selanjutnya prodi mengubahnya sendiri.
 */
class PersyaratanAwalSeeder extends Seeder
{
    public function run(): void
    {
        if (Persyaratan::query()->where('untuk', 'sempro')->exists()) {
            return;
        }

        $sempro = [
            ['Naskah proposal', 'Naskah yang sudah di-ACC pembimbing, tanpa cap ACC reviewer di sampul.', 'pdf', false, null],
            ['Formulir pendaftaran Seminar Proposal', null, 'pdf', true, null],
            ['Surat kesesuaian KBK PU dengan judul', 'Lampiran 8 / Lampiran 10.', 'pdf', true, null],
            ['Surat verifikasi PP dengan judul', null, 'pdf', true, null],
            ['Surat kesesuaian judul dengan visi misi Informatika', 'Lampiran 3.', 'pdf', true, null],
            ['Bukti pembayaran UKT terakhir', null, 'pdf,jpg,jpeg,png', false, null],
            ['KRS terakhir', 'Ditandatangani mahasiswa, Dosen PA, dan Wakil Dekan Akademik.', 'pdf', true, null],
            ['Kartu menghadiri Seminar Proposal', 'Minimal 15 tanda tangan (Lampiran 5).', 'pdf', true, null],
            ['Laporan PPL (Capstone Project) — PDF', 'Dengan halaman persetujuan & pengesahan bertanda tangan.', 'pdf', false, null],
            ['Laporan PPL (Capstone Project) — Word', null, 'doc,docx', false, null],
            ['Laporan KP — PDF', 'Dengan halaman persetujuan & pengesahan bertanda tangan.', 'pdf', false, null],
            ['Laporan KP — Word', null, 'doc,docx', false, null],
            ['Sistem/aplikasi PPL & KP (ZIP)', 'Pastikan bisa dijalankan; staf memeriksa saat verifikasi.', 'zip,rar,7z', false, 200],
            ['PPT presentasi PPL & KP', null, 'ppt,pptx,pdf,zip', false, 50],
        ];

        foreach ($sempro as $i => [$nama, $ket, $tipe, $ttd, $maks]) {
            Persyaratan::query()->create([
                'untuk' => 'sempro', 'jalur' => null, 'nama' => $nama, 'keterangan' => $ket, 'tipe' => $tipe,
                'ttd_basah' => $ttd, 'maks_mb' => $maks, 'wajib' => true, 'urutan' => ($i + 1) * 10,
            ]);
        }

        Persyaratan::query()->create([
            'untuk' => 'sempro', 'jalur' => 'publikasi', 'nama' => 'Pernyataan komitmen jalur publikasi ilmiah',
            'keterangan' => 'Lampiran 20.', 'tipe' => 'pdf', 'ttd_basah' => true, 'wajib' => true, 'urutan' => 15,
        ]);
    }
}
