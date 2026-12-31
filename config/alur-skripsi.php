<?php

// Ringkasan alur skripsi untuk beranda publik (sesuai Panduan Skripsi Informatika UNIB 2026).
return [
    'bersama' => [
        ['Rekomendasi Dosen PA dan KRS Skripsi', 'Ambil MK TIF-4001 Skripsi (6 SKS) setelah mendapat rekomendasi Dosen PA.'],
        ['Pengajuan judul', 'Ajukan judul ke Koordinator Skripsi sesuai KBK dan visi misi prodi.'],
        ['Penetapan pembimbing', 'Koordinator Skripsi menetapkan Pembimbing Utama dan Pendamping. Mahasiswa boleh mengusulkan dosen yang memenuhi syarat.'],
        ['Bimbingan', 'Catat log bimbingan di sistem, minimal [[alur.log.sempro]] kali sebelum Sempro, disetujui pembimbing.'],
        ['Seminar Proposal', 'Syarat: [[alur.syarat.sempro]]. Minimal [[ujian.min_audiens]] audiens. Jalur Publikasi melampirkan surat komitmen publikasi.'],
        ['Ujian Komprehensif', 'Syarat: [[alur.syarat.kompre]]. Lulus bila nilai akhir minimal [[kompre.nilai_lulus]]. [[alur.kompre]].'],
    ],
    'jalur' => [
        'reguler' => [
            'label' => 'Jalur Reguler',
            'catatan' => 'Jalur Reguler: Seminar Proposal, Seminar Hasil, lalu Sidang.',
            'tahap' => [
                ['Seminar Hasil', 'Seminar Hasil [[alur.batas.semhas]]. Syarat: [[alur.syarat.semhas]].'],
                ['Sidang Skripsi', 'Sidang [[alur.batas.sidang]]. Syarat: [[alur.syarat.sidang]], pernyataan penggunaan AI.'],
                ['Revisi dan unggah naskah final', 'Revisi disetujui Pembimbing Utama dan Pendamping, lalu nilai keluar dan naskah final diunggah.'],
                ['Selesai', 'Bobot nilai: Sempro 20%, Semhas 20%, Sidang 30%, durasi pengerjaan 30%.'],
            ],
        ],
        'publikasi' => [
            'label' => 'Jalur Publikasi Ilmiah',
            'catatan' => 'Jalur Publikasi Ilmiah: Seminar Proposal, artikel sampai LoA, lalu Sidang tanpa Seminar Hasil. Pindah jalur setelah Sempro perlu persetujuan [[alur.rantai.pindah_jalur]].',
            'tahap' => [
                ['Penulisan dan submit artikel', 'Tulis artikel dari hasil penelitian bersama pembimbing, lalu submit ke jurnal.'],
                ['Letter of Acceptance (LoA)', 'Catat kabar dari jurnal dan unggah LoA saat artikel diterima.'],
                ['Sidang Skripsi', 'Sidang [[alur.batas.sidang.publikasi]]. Syarat: [[alur.syarat.sidang.publikasi]], pernyataan penggunaan AI.'],
                ['Revisi dan unggah naskah final', 'Revisi disetujui Pembimbing Utama dan Pendamping, lalu nilai keluar dan naskah final diunggah. Bobot nilai 20/25/25 ditambah durasi 30%.'],
            ],
        ],
    ],
];
