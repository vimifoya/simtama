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
    ],
];
