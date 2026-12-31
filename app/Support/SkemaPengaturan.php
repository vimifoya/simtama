<?php

namespace App\Support;

use App\Models\SkalaNilai;

/**
 * Skema halaman pengaturan admin yang dibentuk otomatis (komponen Livewire\Pengaturan\Aturan).
 * Halaman → kartu → isian. Tiap isian = satu kunci Pengaturan::DEFAULTS.
 *
 * Tipe isian: angka, desimal, ya_tidak, pilihan (opsi), daftar (satu per baris), tanggal, waktu, teks, teks_panjang,
 * dan isian khusus: pengecualian (kuota per dosen), bobot_akhir, durasi, rubrik, peringkat.
 */
class SkemaPengaturan
{
    public const HALAMAN = [
        'akademik' => [
            [
                'kunci' => 'kbk', 'judul' => 'Kelompok Bidang Keahlian (KBK)', 'ikon' => 'layers',
                'sub' => 'Dipakai di pengajuan judul, Kompre, tawaran judul, dan arsip.',
                'isian' => [
                    ['kbk.daftar', 'Daftar KBK (satu per baris)', 'daftar', 'min' => 1, 'lebar' => 'penuh'],
                ],
            ],
            [
                'kunci' => 'syarat_kbk', 'judul' => 'Syarat memilih KBK', 'ikon' => 'check-circle',
                'sub' => 'Mahasiswa boleh memilih KBK bila lulus minimal sekian MK pilihan KBK itu. Mahasiswa transisi tidak terkena. Daftar MK pilihan dikelola di Data master.',
                'isian' => [
                    ['kbk.min_mk', 'Minimal MK pilihan lulus', 'angka', 'min' => 0, 'max' => 10, 'bantuan' => 'Isi 0 untuk mematikan syarat ini.'],
                    ['kbk.nilai_min', 'Nilai minimal', 'pilihan', 'opsi' => 'huruf'],
                ],
            ],
            [
                'kunci' => 'kompre', 'judul' => 'Syarat & nilai Kompre', 'ikon' => 'clipboard',
                'sub' => 'Panduan Skripsi 2026: 120 SKS, IPK 2,75, lulus bila nilai akhir ≥ 70 (50% Klaster 1 + 50% Klaster 2).',
                'isian' => [
                    ['kompre.sks_min', 'SKS minimum', 'angka', 'min' => 0, 'max' => 200],
                    ['kompre.ipk_min', 'IPK minimum', 'desimal', 'min' => 0, 'max' => 4],
                    ['kompre.nilai_lulus', 'Nilai lulus', 'desimal', 'min' => 0, 'max' => 100],
                    ['kompre.bobot_klaster1', 'Bobot Klaster 1 (%)', 'angka', 'min' => 0, 'max' => 100, 'bantuan' => 'Klaster 2 = sisanya.'],
                ],
            ],
            [
                'kunci' => 'data_akademik', 'judul' => 'Data akademik & mahasiswa transisi', 'ikon' => 'graduation',
                'isian' => [
                    ['akademik.batas_pa_hari', 'Batas Dosen PA mengesahkan (hari kerja)', 'angka', 'min' => 1, 'max' => 30, 'bantuan' => 'Lewat batas ini, Koordinator Skripsi, Koordinator Prodi, staf, atau admin boleh mengesahkan.'],
                    ['kompre.transisi_sebelum', 'Mahasiswa transisi: skripsi dimulai sebelum', 'tanggal', 'bantuan' => 'Kompre cukup lulus sebelum daftar Sidang. Kosongkan bila tidak ada.'],
                ],
            ],
        ],
        'judul' => [
            [
                'kunci' => 'judul', 'judul' => 'Pengajuan judul & bimbingan', 'ikon' => 'send',
                'isian' => [
                    ['judul.wajib_akademik_sah', 'Pengajuan judul wajib data akademik sudah disahkan', 'ya_tidak'],
                    ['judul.sks_min', 'SKS minimal untuk mengajukan judul', 'angka', 'min' => 0, 'max' => 200, 'bantuan' => 'Isi 0 bila tidak ada syarat SKS.'],
                    ['bimbingan.min_log', 'Log bimbingan disetujui per fase', 'angka', 'min' => 1, 'max' => 50],
                    ['tawaran.maks_minat', 'Maks minat tawaran judul sekaligus', 'angka', 'min' => 1, 'max' => 10],
                    ['kemiripan.ambang', 'Judul mirip ditampilkan mulai (%)', 'angka', 'min' => 10, 'max' => 95],
                    ['kemiripan.merah', 'Ditandai sangat mirip mulai (%)', 'angka', 'min' => 10, 'max' => 100],
                ],
            ],
            [
                'kunci' => 'reviewer', 'judul' => 'Dosen reviewer judul', 'ikon' => 'users',
                'sub' => 'Koordinator Skripsi menyerahkan judul + draf proposal ke calon PU/PP. Hasil review kembali ke Koordinator Skripsi sebelum diteruskan ke mahasiswa.',
                'isian' => [
                    ['judul.reviewer.aktif', 'Pengajuan judul direview calon pembimbing', 'ya_tidak', 'bantuan' => 'Mati = Koordinator Skripsi langsung menetapkan PU/PP.'],
                    ['judul.wajib_draf_proposal', 'Draf proposal wajib diunggah saat mengajukan judul', 'ya_tidak'],
                    ['judul.reviewer.jumlah', 'Jumlah reviewer maksimal', 'angka', 'min' => 1, 'max' => 2],
                    ['judul.reviewer.tenggat_hari', 'Tenggat review (hari kerja dosen)', 'angka', 'min' => 1, 'max' => 30],
                    ['judul.reviewer.maks_revisi', 'Batas revisi judul', 'angka', 'min' => 0, 'max' => 20, 'bantuan' => 'Isi 0 bila tanpa batas.'],
                    ['judul.reviewer.acc_otomatis', 'Langsung disetujui bila semua reviewer ACC', 'ya_tidak', 'bantuan' => 'Reviewer langsung menjadi PU/PP tanpa menunggu Koordinator Skripsi.'],
                ],
            ],
            [
                'kunci' => 'periode_judul', 'judul' => 'Periode pengajuan judul', 'ikon' => 'calendar',
                'sub' => 'Pengajuan judul baru hanya diterima saat periode dibuka. Perbaikan judul yang diminta Koordinator Skripsi tetap bisa dikirim kapan saja.',
                'isian' => [
                    ['periode.judul.aktif', 'Pengajuan judul memakai periode', 'ya_tidak'],
                    ['periode.judul.hari_awal_bulan', 'Dibuka hari kerja staf pertama tiap bulan', 'angka', 'min' => 1, 'max' => 20],
                ],
            ],
            [
                'kunci' => 'kuota', 'judul' => 'Kuota bimbingan dosen', 'ikon' => 'gauge',
                'sub' => 'Hanya bimbingan aktif yang dihitung. Menurunkan kuota tidak mengganggu bimbingan yang sedang berjalan.',
                'isian' => [
                    ['kuota.mode', 'Cara menghitung', 'pilihan', 'opsi' => ['jumlah' => 'Jumlah tetap', 'persen' => 'Persen dari mahasiswa aktif (dibulatkan ke bawah)']],
                    ['kuota.pu', 'Kuota sebagai PU', 'angka', 'min' => 0, 'max' => 500],
                    ['kuota.pp', 'Kuota sebagai PP', 'angka', 'min' => 0, 'max' => 500],
                    ['kuota.berlaku', 'Berlaku untuk', 'pilihan', 'opsi' => ['homebase' => 'Dosen homebase saja', 'semua' => 'Semua dosen']],
                    ['kuota.pengecualian', 'Pengecualian per dosen', 'pengecualian', 'lebar' => 'penuh', 'bantuan' => 'Kosongkan PU atau PP untuk mengikuti kuota umum. Isi 0 bila dosen tidak menerima bimbingan baru (mis. tugas belajar).'],
                ],
            ],
            [
                'kunci' => 'pembimbing', 'judul' => 'Syarat pembimbing', 'ikon' => 'user-check',
                'sub' => 'Panduan Skripsi 2026: PU homebase & minimal Lektor (atau Asisten Ahli bergelar S3), PP minimal Asisten Ahli. Penguji ketua mengikuti syarat PU, anggota mengikuti syarat PP.',
                'isian' => [
                    ['pembimbing.pu_homebase', 'PU wajib dosen homebase', 'ya_tidak'],
                    ['pembimbing.pu_jabatan_min', 'Jabatan minimal PU', 'pilihan', 'opsi' => 'jabatan'],
                    ['pembimbing.pu_aa_s3', 'Di bawah jabatan minimal tetap boleh jadi PU bila S3', 'ya_tidak'],
                    ['pembimbing.pp_jabatan_min', 'Jabatan minimal PP', 'pilihan', 'opsi' => 'jabatan'],
                ],
            ],
            [
                'kunci' => 'laporan', 'judul' => 'Tanda di rekap & laporan', 'ikon' => 'gauge',
                'isian' => [
                    ['laporan.hari_tanpa_bimbingan', 'Perlu perhatian bila tanpa bimbingan disetujui (hari)', 'angka', 'min' => 7, 'max' => 365],
                    ['laporan.bulan_macet', 'Macet bila tahap tidak maju (bulan)', 'angka', 'min' => 1, 'max' => 36],
                ],
            ],
        ],
        'nilai' => [
            [
                'kunci' => 'tasted', 'judul' => 'Berita acara & TASTED', 'ikon' => 'file',
                'sub' => 'TASTED = sistem kampus yang diisi staf. Mahasiswa dan dosen tidak melihat bagian ini.',
                'isian' => [
                    ['ba.sumber', 'Berita acara dicetak dari', 'pilihan', 'opsi' => ['tasted' => 'TASTED (sistem kampus)', 'simtama' => 'SIMTAMA']],
                    ['tasted.catat_nilai', 'Staf juga mencatat nilai di TASTED', 'ya_tidak'],
                ],
            ],
            [
                'kunci' => 'nilai_akhir', 'judul' => 'Bobot nilai akhir skripsi', 'ikon' => 'award',
                'sub' => 'Panduan 2026 §2.7. Tiap jalur berjumlah 100%. Hanya berlaku untuk kelulusan yang disahkan setelah diubah.',
                'isian' => [
                    ['nilai_akhir.bobot', 'Bobot per jalur', 'bobot_akhir', 'lebar' => 'penuh'],
                    ['nilai_akhir.durasi', 'Skor durasi Sempro → Sidang', 'durasi', 'lebar' => 'penuh'],
                ],
            ],
            [
                'kunci' => 'rubrik', 'judul' => 'Rubrik penilaian seminar & sidang', 'ikon' => 'clipboard',
                'sub' => 'Lampiran 25–27 & 30. Bobot dinormalisasi terhadap jumlahnya. Ujian yang sudah dimulai tetap memakai rubrik saat itu.',
                'isian' => [
                    ['rubrik', 'Rubrik', 'rubrik', 'lebar' => 'penuh'],
                ],
            ],
            [
                'kunci' => 'peringkat', 'judul' => 'Peringkat publikasi (jalur publikasi)', 'ikon' => 'book',
                'sub' => 'Skor awal indikator peringkat Lamp. 30. Kosongkan skor bila dosen menilai sendiri.',
                'isian' => [
                    ['publikasi.peringkat', 'Peringkat', 'peringkat', 'lebar' => 'penuh'],
                ],
            ],
        ],
        'akun' => [
            [
                'kunci' => 'login', 'judul' => 'Masuk & sandi', 'ikon' => 'key',
                'isian' => [
                    ['akun.login_maks_salah', 'Salah sandi sebelum dikunci (kali)', 'angka', 'min' => 3, 'max' => 20],
                    ['akun.login_kunci_menit', 'Lama dikunci (menit)', 'angka', 'min' => 1, 'max' => 1440],
                    ['akun.sandi_sementara_hari', 'Sandi sementara berlaku (hari)', 'angka', 'min' => 1, 'max' => 30],
                    ['login.google', 'Tampilkan tombol "Masuk dengan Google"', 'ya_tidak', 'bantuan' => 'Hanya untuk akun yang emailnya sudah terdaftar. Isi client Google di kartu di bawah.'],
                ],
            ],
            [
                'kunci' => 'aktivasi', 'judul' => 'Pendaftaran akun mahasiswa (QR)', 'ikon' => 'user-check',
                'isian' => [
                    ['aktivasi.verifikasi', 'Data pencocokan untuk NPM yang sudah ada', 'pilihan', 'opsi' => ['tgl_lahir' => 'Tanggal lahir', 'nik4' => '4 digit akhir NIK']],
                    ['aktivasi.qr_detik', 'QR berganti tiap (detik)', 'angka', 'min' => 15, 'max' => 600],
                    ['email.undangan_per_jam', 'Email undangan akun per jam', 'angka', 'min' => 1, 'max' => 1000, 'bantuan' => 'Sesuaikan dengan batas kirim email dari hosting.'],
                ],
            ],
            [
                'kunci' => 'privasi', 'judul' => 'Kebijakan privasi (UU PDP)', 'ikon' => 'lock',
                'sub' => 'Pengguna menyetujui kebijakan saat mendaftar dan saat pertama masuk. Naikkan versi agar semua pengguna menyetujui ulang.',
                'isian' => [
                    ['privasi.wajib', 'Wajib menyetujui kebijakan privasi', 'ya_tidak'],
                    ['privasi.versi', 'Versi kebijakan', 'teks', 'max' => 20],
                    ['privasi.judul', 'Judul halaman', 'teks', 'max' => 120],
                    ['privasi.isi', 'Isi kebijakan (baris "- " jadi butir, **tebal**)', 'teks_panjang', 'lebar' => 'penuh', 'max' => 10000, 'baris' => 14],
                ],
            ],
        ],
        'seminar' => [
            [
                'kunci' => 'jadwal', 'judul' => 'Slot & masa penjadwalan', 'ikon' => 'calendar',
                'sub' => 'Dipakai papan penjadwalan dan isian kesediaan dosen. Durasi seminar diatur di kartu aturan seminar.',
                'isian' => [
                    ['jadwal.slot', 'Jam mulai slot (satu per baris, JJ:MM)', 'daftar'],
                    ['jadwal.jeda_hari', 'Pelaksanaan mulai setelah pendaftaran ditutup (hari kerja dosen)', 'angka', 'min' => 0, 'max' => 30],
                    ['jadwal.lama_hari', 'Lama masa pelaksanaan (hari kerja dosen)', 'angka', 'min' => 1, 'max' => 40],
                    ['jadwal.ingat_hari', 'Pengingat kesediaan sebelum penjadwalan (hari kerja)', 'angka', 'min' => 0, 'max' => 10],
                ],
            ],
        ],
        'penyimpanan' => [
            [
                'kunci' => 'drive', 'judul' => 'Giliran akun Google Drive', 'ikon' => 'cloud',
                'sub' => 'Unggahan masuk ke akun teratas yang belum penuh. Bila terisi sampai ambang, otomatis pindah ke akun berikutnya.',
                'isian' => [
                    ['drive.ambang', 'Pindah akun saat terisi (%)', 'angka', 'min' => 50, 'max' => 99],
                ],
            ],
            [
                'kunci' => 'cadangan', 'judul' => 'Cadangan database', 'ikon' => 'database',
                'sub' => 'Dibuat otomatis tiap malam, disimpan di server dan disalin ke Google Drive.',
                'isian' => [
                    ['cadangan.aktif', 'Buat cadangan otomatis tiap hari', 'ya_tidak'],
                    ['cadangan.ke_drive', 'Salin ke Google Drive', 'ya_tidak'],
                    ['cadangan.jam', 'Jam pembuatan', 'pilihan', 'opsi' => 'jam'],
                    ['cadangan.simpan', 'Simpan cadangan terakhir (jumlah)', 'angka', 'min' => 1, 'max' => 90],
                ],
            ],
        ],
        'umum' => [
            [
                'kunci' => 'masalah', 'judul' => 'Laporan masalah sistem', 'ikon' => 'alert',
                'sub' => 'Semua pemilik akun bisa melaporkan masalah sistem; hanya admin yang menangani.',
                'isian' => [
                    ['masalah.aktif', 'Terima laporan masalah', 'ya_tidak'],
                    ['masalah.per_hari', 'Batas laporan per akun per hari', 'angka', 'min' => 1, 'max' => 50],
                    ['masalah.tutup_hari', 'Tutup otomatis bila pelapor tidak menjawab (hari)', 'angka', 'min' => 1, 'max' => 60],
                    ['masalah.jenis', 'Jenis masalah (satu per baris)', 'daftar', 'min' => 1],
                ],
            ],
            [
                'kunci' => 'pemeliharaan', 'judul' => 'Mode pemeliharaan', 'ikon' => 'lock',
                'sub' => 'Saat aktif hanya admin yang bisa masuk. Pengunjung lain melihat pesan di bawah.',
                'isian' => [
                    ['pemeliharaan.aktif', 'Aktifkan mode pemeliharaan', 'ya_tidak'],
                    ['pemeliharaan.sampai', 'Perkiraan selesai', 'waktu'],
                    ['pemeliharaan.pesan', 'Pesan untuk pengguna', 'teks_panjang', 'lebar' => 'penuh', 'max' => 500],
                ],
            ],
        ],
    ];

    /** @return list<array<string, mixed>> */
    public static function kartu(string $halaman): array
    {
        return self::HALAMAN[$halaman] ?? [];
    }

    /** Isian berbentuk asosiatif: [kunci, label, tipe, ...opsi]. */
    public static function isian(array $i): array
    {
        return ['kunci' => $i[0], 'label' => $i[1], 'tipe' => $i[2]] + array_filter($i, 'is_string', ARRAY_FILTER_USE_KEY);
    }

    public static function opsi(array $i): array
    {
        $o = $i['opsi'] ?? [];

        return match ($o) {
            'jabatan' => ['' => 'Tanpa syarat jabatan'] + config('simtama.jabatan'),
            'jam' => collect(range(0, 23))->mapWithKeys(fn ($j) => [sprintf('%02d:00', $j) => sprintf('%02d.00', $j)])->all(),
            'huruf' => SkalaNilai::query()->orderByDesc('nilai_min')->pluck('huruf', 'huruf')->all() ?: ['C' => 'C'],
            default => $o,
        };
    }
}
