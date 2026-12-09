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
];
