<?php

// Ringkasan alur skripsi untuk beranda publik (sesuai Panduan Skripsi Informatika UNIB 2026).
return [
    'bersama' => [
        ['Rekomendasi Dosen PA dan KRS Skripsi', 'Ambil MK TIF-4001 Skripsi (6 SKS) setelah mendapat rekomendasi Dosen PA.'],
        ['Pengajuan judul', 'Ajukan judul ke Koordinator Skripsi sesuai KBK dan visi misi prodi.'],
        ['Penetapan pembimbing', 'Koordinator Skripsi menetapkan Pembimbing Utama dan Pendamping. Mahasiswa boleh mengusulkan dosen yang memenuhi syarat.'],
        ['Bimbingan', 'Catat log bimbingan di sistem, minimal 10 kali per tahap, disetujui pembimbing.'],
        ['Seminar Proposal', 'Minimal 132 SKS. Daftar awal bulan, minimal 15 audiens. Jalur Publikasi melampirkan surat komitmen publikasi.'],
        ['Ujian Komprehensif (dapat diambil terpisah)', 'Dapat diambil kapan saja, tidak wajib sebelum mengajukan judul, Sempro, atau Semhas. Harus lulus sebelum mendaftar Sidang. Minimal 120 SKS, tanpa nilai D/E, dan nilai akhir minimal 70.'],
    ],
    'jalur' => [
        'reguler' => [
            'label' => 'Jalur Reguler',
            'catatan' => 'Jalur Reguler: Seminar Proposal, Seminar Hasil, lalu Sidang.',
            'tahap' => [
                ['Seminar Hasil', 'Minimal 138 SKS, paling lambat 12 bulan setelah Sempro. Cukup persetujuan Pembimbing Utama dan Pendamping.'],
                ['Sidang Skripsi', 'Paling lambat 3 bulan setelah Semhas. Syarat: TOEFL minimal 430, Turnitin maksimal 20%, bukti lulus Kompre, pernyataan penggunaan AI.'],
                ['Revisi dan unggah naskah final', 'Revisi disetujui Pembimbing Utama dan Pendamping, lalu nilai keluar dan naskah final diunggah.'],
                ['Selesai', 'Bobot nilai: Sempro 20%, Semhas 20%, Sidang 30%, durasi pengerjaan 30%.'],
            ],
        ],
        'publikasi' => [
            'label' => 'Jalur Publikasi Ilmiah',
            'catatan' => 'Jalur Publikasi Ilmiah: Seminar Proposal, artikel sampai LoA, lalu Sidang tanpa Seminar Hasil. Pindah jalur setelah Sempro perlu persetujuan Koordinator Skripsi.',
            'tahap' => [
                ['Penulisan dan submit artikel', 'Tulis artikel dari hasil penelitian bersama pembimbing, lalu submit ke jurnal.'],
                ['Letter of Acceptance (LoA)', 'LoA dari jurnal wajib ada sebelum mendaftar Sidang.'],
                ['Sidang Skripsi', 'Paling cepat 3 dan paling lambat 6 bulan setelah Sempro. Syarat: LoA, TOEFL minimal 430, Turnitin maksimal 20%, bukti lulus Kompre, pernyataan penggunaan AI.'],
                ['Revisi dan unggah naskah final', 'Revisi disetujui Pembimbing Utama dan Pendamping, lalu nilai keluar dan naskah final diunggah. Bobot nilai 20/25/25 ditambah durasi 30%.'],
            ],
        ],
    ],
];
