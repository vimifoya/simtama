<?php

return [
    /*
    | Disk yang boleh dipilih admin sebagai tujuan unggahan baru.
    | key = nama disk di config/filesystems.php, value = label tampilan.
    | `wajib` = kunci konfigurasi disk yang harus terisi agar disk dianggap siap
    | (`a|b` = salah satu cukup).
    */
    'disk_berkas' => [
        // Akun Google (Gmail) yang dihubungkan admin, diisi bergiliran (App\Services\LayananDrive).
        'gdrive' => [
            'label' => 'Google Drive',
            'wajib' => [],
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

    // Draf proposal wajib saat mengajukan judul (bila pengaturan judul.wajib_draf_proposal aktif). Dimatikan di Tests\TestCase.
    'draf_proposal_wajib' => true,

    // Data akademik mahasiswa reguler (SKS, IPK, D/E) diisi mahasiswa + transkrip, wajib disahkan Dosen PA sebelum daftar ujian.
    'akademik_wajib_sah' => true,

    'disk_default' => env('BERKAS_DISK', 'berkas_lokal'),

    // Data contoh (DemoSeeder, sandi "password") ikut dibuat saat seed di luar lokal, mis. hosting uji coba. Jangan di produksi.
    'data_contoh' => (bool) env('SIMTAMA_DATA_CONTOH', false),

    // Syarat KBK (MK pilihan) & periode pengajuan judul; dimatikan di tes kecuali tes khususnya.
    'syarat_kbk' => true,
    'periode_judul' => true,
    // null = ikut pengaturan `periode.otomatis`; tes menyalakannya agar periode terbentuk dari pola.
    'periode_otomatis' => null,
    // Persetujuan kebijakan privasi (UU PDP); dimatikan di tes kecuali PrivasiTest.
    'privasi' => true,

    // Pencatatan otomatis perubahan data ke Log sistem (dimatikan di tes kecuali LogSistemTest).
    'log_model' => true,

    // Jabatan akademik dosen, urut dari terendah. Dipakai untuk syarat PU/PP.
    'jabatan' => [
        'aa' => 'Asisten Ahli',
        'lektor' => 'Lektor',
        'lk' => 'Lektor Kepala',
        'gb' => 'Guru Besar',
    ],
    'pendidikan' => ['s2' => 'S2', 's3' => 'S3'],

    // Aturan prodi lain (KBK, rubrik, peringkat publikasi, bobot nilai akhir, kuota, dll.) kini pengaturan admin: App\Support\Pengaturan::DEFAULTS.
];
