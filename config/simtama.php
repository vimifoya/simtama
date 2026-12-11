<?php

return [
    /*
    | Disk yang boleh dipilih admin sebagai tujuan unggahan baru.
    | key = nama disk di config/filesystems.php, value = label tampilan.
    | `wajib` = kunci konfigurasi disk yang harus terisi agar disk dianggap siap
    | (`a|b` = salah satu cukup).
    */
    'disk_berkas' => [
        'gdrive' => [
            'label' => 'Google Drive (Shared Drive)',
            'wajib' => ['sharedDriveId', 'serviceAccountJson|refreshToken'],
        ],
        's3' => [
            'label' => 'S3-kompatibel (cadangan)',
            'wajib' => ['bucket', 'key', 'secret'],
        ],
        'berkas_lokal' => [
            'label' => 'Disk lokal server (hanya untuk uji coba)',
            'wajib' => [],
        ],
    ],

    // Disk default bila admin belum memilih.
    // Format NPM Informatika UNIB (G1A0 + 2 digit angkatan + 3 digit urut, mis. G1A022001 = angkatan 2022). Grup pertama = tahun angkatan.
    // Dipakai pendaftaran mandiri lewat QR untuk menolak salah ketik dan mengisi angkatan otomatis.
    'npm' => ['pola' => '/^G1A0(\d{2})\d{3}$/', 'contoh' => 'G1A022001'],

    // Foto profil wajib untuk akun mahasiswa (aturan prodi). Peran lain opsional.
    'foto_wajib_mahasiswa' => true,

    // Data akademik mahasiswa reguler (SKS, IPK, D/E) diisi mahasiswa + transkrip, wajib disahkan Dosen PA sebelum daftar ujian.
    'akademik_wajib_sah' => true,

    'disk_default' => env('BERKAS_DISK', 'berkas_lokal'),

    // Kuota bimbingan dosen homebase (keputusan prodi, bukan pengaturan admin):
    // maks 50% dari mahasiswa aktif, dihitung PU + PP.
    'kuota_bimbingan_persen' => 50,

    // Kelompok Bidang Keahlian (Panduan Skripsi 2026, Bab 2).
    'kbk' => [
        'Komputasi Cerdas dan Data Science',
        'Keamanan Siber dan Jaringan',
        'Rekayasa Perangkat Lunak',
        'Pengolahan Citra Digital',
    ],

    // Jabatan akademik dosen, urut dari terendah. Dipakai untuk syarat PU/PP.
    'jabatan' => [
        'aa' => 'Asisten Ahli',
        'lektor' => 'Lektor',
        'lk' => 'Lektor Kepala',
        'gb' => 'Guru Besar',
    ],
    'pendidikan' => ['s2' => 'S2', 's3' => 'S3'],

    // Rubrik penilaian seminar/sidang (Panduan 2026, Lampiran 25–27 & 29). Bobot dalam persen.
    'rubrik' => [
        'sempro' => [
            ['kode' => 'sistematika', 'nama' => 'Kualitas dan sistematika proposal', 'bobot' => 15],
            ['kode' => 'materi', 'nama' => 'Penguasaan materi dan landasan teori', 'bobot' => 20],
            ['kode' => 'metodologi', 'nama' => 'Ketepatan metodologi penelitian', 'bobot' => 25],
            ['kode' => 'penyampaian', 'nama' => 'Kejelasan penyampaian proposal', 'bobot' => 15],
            ['kode' => 'menjawab', 'nama' => 'Kemampuan menjawab pertanyaan', 'bobot' => 15],
            ['kode' => 'etika', 'nama' => 'Sikap dan etika akademik', 'bobot' => 10],
        ],
        // Lampiran 26 (bobot berjumlah 95; nilai dinormalisasi terhadap jumlah bobot).
        'semhas' => [
            ['kode' => 'sistematika', 'nama' => 'Kualitas dan sistematika laporan hasil', 'bobot' => 10],
            ['kode' => 'metodologi', 'nama' => 'Penguasaan materi dan metodologi', 'bobot' => 20],
            ['kode' => 'hasil', 'nama' => 'Hasil penelitian dan pembahasan', 'bobot' => 25],
            ['kode' => 'penyampaian', 'nama' => 'Kejelasan penyampaian hasil', 'bobot' => 15],
            ['kode' => 'menjawab', 'nama' => 'Kemampuan menjawab dan mempertahankan hasil', 'bobot' => 15],
            ['kode' => 'etika', 'nama' => 'Sikap dan etika akademik', 'bobot' => 10],
        ],
        // Lampiran 27 (bobot berjumlah 95; dinormalisasi).
        'sidang' => [
            ['kode' => 'naskah', 'nama' => 'Kualitas naskah skripsi', 'bobot' => 10],
            ['kode' => 'metodologi', 'nama' => 'Penguasaan materi dan metodologi', 'bobot' => 20],
            ['kode' => 'implementasi', 'nama' => 'Kualitas coding / implementasi sistem', 'bobot' => 25],
            ['kode' => 'tanggung_jawab', 'nama' => 'Kemampuan mempertanggungjawabkan hasil', 'bobot' => 15],
            ['kode' => 'presentasi', 'nama' => 'Presentasi dan kemampuan menjawab', 'bobot' => 15],
            ['kode' => 'etika', 'nama' => 'Sikap dan etika akademik', 'bobot' => 10],
        ],
    ],

    /*
    | Lampiran 30: penilaian publikasi ilmiah (jalur publikasi), diisi tiap dosen saat sidang bersama rubrik sidang.
    | Kode berawalan "a_" agar tidak bentrok dengan kode rubrik sidang.
    */
    'rubrik_artikel' => [
        ['kode' => 'a_kualitas', 'nama' => 'Kualitas dan kesesuaian artikel ilmiah', 'bobot' => 15],
        ['kode' => 'a_hasil', 'nama' => 'Kesesuaian artikel dengan hasil penelitian', 'bobot' => 20],
        ['kode' => 'a_metodologi', 'nama' => 'Kualitas metodologi dan pembahasan dalam artikel', 'bobot' => 15],
        ['kode' => 'a_template', 'nama' => 'Kesesuaian dengan templat & ketentuan jurnal/prosiding', 'bobot' => 10],
        ['kode' => 'a_korespondensi', 'nama' => 'Kelengkapan proses dan korespondensi publikasi', 'bobot' => 15],
        ['kode' => 'a_status', 'nama' => 'Status publikasi/LoA atau bukti penerbitan', 'bobot' => 10],
        ['kode' => 'a_peringkat', 'nama' => 'Peringkat jurnal / prosiding internasional', 'bobot' => 15],
    ],

    /*
    | Peringkat venue publikasi. Skor = isian awal indikator peringkat (Lamp. 30); null = dosen menilai sendiri.
    */
    'peringkat_publikasi' => [
        'sinta1' => ['Sinta 1', 100], 'sinta2' => ['Sinta 2', 100], 'sinta3' => ['Sinta 3', 74],
        'sinta4' => ['Sinta 4', null],
        'scopus' => ['Prosiding internasional terindeks Scopus', 100], 'non_scopus' => ['Prosiding internasional non-Scopus', 74],
    ],

    /*
    | Nilai akhir skripsi (Panduan 2026 §2.7). Komponen = nilai ujian (rata-rata dosen) yang lulus,
    | durasi = lama dari Seminar Proposal sampai Sidang. Skor durasi: bulan ≤ batas → skor.
    */
    'nilai_akhir' => [
        'bobot' => [
            'reguler' => ['sempro' => 20, 'semhas' => 20, 'sidang' => 30, 'durasi' => 30],
            'publikasi' => ['sempro' => 20, 'artikel' => 25, 'sidang' => 25, 'durasi' => 30],
        ],
        'durasi' => [[6, 100], [12, 74], [18, 59], [null, 40]],
    ],
];
