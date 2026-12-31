<?php

namespace Database\Seeders;

use App\Models\Panduan;
use Illuminate\Database\Seeder;
use Illuminate\Support\Arr;

/** Artikel Pusat Panduan bawaan. Dipanggil migrasi; artikel yang sudah diubah staf tidak ditimpa. */
class PanduanAwalSeeder extends Seeder
{
    /** md5 ringkasan/isi bawaan versi sebelumnya. */
    protected const BAWAAN_LAMA = [
        'f88f84982cf78ab36e852e4f5b49c783',
        '33bc0d616c6ea6151b7c22507ba907e1',
        'eefdd7e8e60f905e9c6516028ed387d5',
        '30724fa8ff6f882c3b0408d6cac61a26',
        'a95e7ff691d3689447c5956eec2c5d02',
        '812af533d52760497c2aedef59a38588',
        '256928f0874aae99e33730f1ff78433d',
        '7285bf11aeef9cd20ab6f5b0a4d4fad6',
        'c1974553addc9dd1fee756fa8351f0d6',
        '16127ca014f84df88781b91fe2b9ef1c',
        '818ba75562b9b08814f73b5d08107521',
        '5720648de3bcdb2042dcb697795e63e3',
        '5151f6c31905b3dc101d63d9f376bd69',
        '01009128332b7f05f0ed74e62586ef61',
        '1cb904cb8940c1f6edfc7a837a45e8bb',
        '9fb3074c9e2345f90305d077bd65adf5',
        '50fe33ca533a195f9e061efaf4c40e16',
        '0c8b6e5dbb6d6504283945d1ee7f419f',
        'e96ac6eb33ef2df2993953fe01de0d51',
        'aa010023725b415aedb47d4a6b0f0cba',
    ];

    public function run(): void
    {
        foreach (self::daftar() as $i => $p) {
            $slug = Panduan::slugBaru($p['judul']);
            if ($ada = Panduan::query()->where('judul', $p['judul'])->first()) {
                // Teks bawaan lama yang belum pernah diubah staf ikut diperbarui.
                $baru = array_filter(Arr::only($p, ['ringkasan', 'isi']), fn ($v, $k) => in_array(md5((string) $ada->$k), self::BAWAAN_LAMA, true), ARRAY_FILTER_USE_BOTH);
                $baru && $ada->update($baru);

                continue;
            }
            Panduan::query()->create($p + ['slug' => $slug, 'urutan' => ($i + 1) * 10]);
        }
    }

    /** @return list<array<string, mixed>> */
    public static function daftar(): array
    {
        $m = ['mahasiswa'];
        $d = ['dosen'];
        $ks = ['koordinator-skripsi'];
        $kp = ['koordinator-prodi'];
        $st = ['staf', 'admin'];

        return [
            // ---- Mahasiswa ----
            ['judul' => 'Mengisi data akademik', 'peran' => $m, 'rute' => 'mahasiswa.akademik', 'tur' => 'hal.mahasiswa.akademik', 'halaman' => ['mahasiswa.akademik'],
                'ringkasan' => 'SKS, IPK, dan transkrip yang disahkan Dosen PA menjadi dasar syarat Kompre dan ujian.',
                'isi' => "1. Buka menu **Data akademik**.\n2. Isi SKS lulus, IPK, dan tandai bila masih ada nilai D/E.\n3. Unggah transkrip terbaru.\n4. Tekan **Kirim ke Dosen PA** dan tunggu pengesahan.\n\nPerbarui data ini setiap selesai Kompre atau seminar. Bila Dosen PA belum merespons dalam [[akademik.batas_pa_hari]] hari kerja, Koordinator Skripsi atau staf prodi dapat mengesahkan.",
                'variasi' => "cara isi sks ipk\ncara unggah transkrip\ndata akademik belum disahkan"],
            ['judul' => 'Mendaftar Ujian Komprehensif', 'peran' => $m, 'rute' => 'mahasiswa.kompre', 'tur' => 'hal.mahasiswa.kompre', 'halaman' => ['mahasiswa.kompre'],
                'ringkasan' => 'Pendaftaran Kompre [[jadwal.kompre]]. Syarat: [[alur.syarat.kompre]].',
                'isi' => "1. Pastikan data akademikmu sudah disahkan Dosen PA.\n2. Buka menu **Ujian Kompre** saat periode pendaftaran dibuka.\n3. Lengkapi isian lalu tekan **Kirim ke Dosen PA**.\n4. Setelah Dosen PA setuju, staf memeriksa berkas dan menetapkan kamu sebagai peserta.\n5. Jadwal dan penguji muncul di halaman yang sama. Lulus bila nilai minimal [[kompre.nilai_lulus]].",
                'variasi' => "cara daftar kompre\nkapan kompre dibuka\nbagaimana mendaftar ujian komprehensif"],
            ['judul' => 'Mengajukan judul dan pembimbing', 'peran' => $m, 'rute' => 'mahasiswa.skripsi', 'tur' => 'hal.mahasiswa.skripsi', 'halaman' => ['mahasiswa.skripsi', 'mahasiswa.tawaran'],
                'ringkasan' => 'Ajukan judul beserta usulan PU dan PP ke Koordinator Skripsi. Pengajuan judul [[jadwal.judul]].',
                'isi' => "1. Buka menu **Pengajuan judul**.\n2. Isi judul, ringkasan (latar belakang, tujuan, metode), dan KBK.\n3. Pilih usulan PU dan PP. Saran dosen yang cocok tampil di bawah isian.\n4. Perhatikan peringatan kemiripan judul bila muncul.\n5. Tekan **Kirim ke Koordinator Skripsi**.\n\nSyarat: [[alur.syarat.judul]]. Bisa juga memilih judul tawaran dosen di menu **Judul tawaran dosen**: tekan Berminat, dan bila dosen memilihmu formulir judul terisi otomatis.",
                'variasi' => "cara mengajukan judul\ncara memilih pembimbing\nbagaimana ajukan judul skripsi"],
            ['judul' => 'Mencatat bimbingan dan meminta ACC', 'peran' => $m, 'rute' => 'mahasiswa.bimbingan', 'tur' => 'hal.mahasiswa.bimbingan', 'halaman' => ['mahasiswa.bimbingan'],
                'ringkasan' => 'Minimal [[alur.log.sempro]] log bimbingan disetujui (gabungan PU dan PP) sebelum meminta ACC proposal.',
                'isi' => "1. Setelah bertemu pembimbing, buka menu **Bimbingan** dan tekan **Catat bimbingan**.\n2. Isi tanggal, pembimbing, topik, dan uraian hasil bimbingan.\n3. Pembimbing menyetujui log dari akunnya.\n4. Bila log disetujui sudah cukup, isi bagian permohonan lalu tekan **Kirim permohonan**.\n5. ACC proposal disetujui [[alur.rantai.acc_proposal]]. PDF ber-QR bisa diunduh setelah lengkap.",
                'variasi' => "cara isi log bimbingan\ncara minta acc proposal\nbagaimana catat bimbingan"],
            ['judul' => 'Mendaftar Sempro, Semhas, atau Sidang', 'peran' => $m, 'rute' => 'mahasiswa.ujian', 'tur' => 'hal.mahasiswa.ujian', 'halaman' => ['mahasiswa.ujian'],
                'ringkasan' => 'Pendaftaran Sempro [[jadwal.sempro]], Semhas [[jadwal.semhas]], Sidang [[jadwal.sidang]].',
                'isi' => "1. Buka menu **Seminar & sidang**. Pastikan semua **Syarat otomatis** bercentang hijau.\n2. Unggah setiap berkas syarat. Template tersedia di samping syarat.\n3. Tekan **Kirim ke staf prodi** selama periode dibuka.\n4. Staf memeriksa berkas. Berkas yang ditolak perlu diunggah ulang sebelum periode tutup.\n5. Setelah penguji dan jadwal ditetapkan, serahkan naskah fisik paling lambat H-[[ujian.naskah_hari]] lalu tekan **Naskah sudah saya serahkan**.",
                'variasi' => "cara daftar sempro\ncara daftar semhas\ncara daftar sidang\nbagaimana mendaftar seminar"],
            ['judul' => 'Mengunggah revisi setelah seminar', 'peran' => $m, 'rute' => 'mahasiswa.ujian', 'tur' => 'hal.mahasiswa.ujian', 'halaman' => ['mahasiswa.ujian'],
                'ringkasan' => 'Revisi Minor paling lama [[revisi.minor_hari]] hari, Major [[revisi.major_hari]] hari, diperiksa PU dan PP.',
                'isi' => "1. Buka menu **Seminar & sidang** setelah hasil seminar diumumkan.\n2. Unggah naskah revisi lalu tekan **Kirim revisi**.\n3. PU dan PP memeriksa. Bila diminta perbaikan, unggah lagi.\n4. Setelah keduanya setuju, tahap skripsimu otomatis maju.",
                'variasi' => "cara upload revisi\nbatas waktu revisi\nbagaimana mengirim revisi"],
            ['judul' => 'Mengganti judul atau pindah jalur', 'peran' => $m, 'rute' => 'mahasiswa.skripsi', 'tur' => 'hal.mahasiswa.skripsi', 'halaman' => ['mahasiswa.skripsi'],
                'ringkasan' => 'Perubahan judul (Lamp. 24) disetujui [[alur.rantai.ganti_judul]]; pindah jalur disetujui [[alur.rantai.pindah_jalur]].',
                'isi' => "1. Buka menu **Pengajuan judul**, bagian **Perubahan judul & jalur**.\n2. Pilih **Ganti judul** atau **Pindah jalur** dan isi alasannya.\n3. Untuk ganti judul, pilih log bimbingan baru atau melanjutkan log lama.\n4. Untuk pindah ke jalur publikasi, lampirkan komitmen publikasi (Lamp. 20).\n5. Tekan **Kirim ke PU & PP**. Ganti judul berarti Sempro diulang.",
                'variasi' => "cara ganti judul\ncara pindah jalur publikasi\nbagaimana mengubah judul skripsi"],
            ['judul' => 'Mencatat artikel dan LoA (jalur publikasi)', 'peran' => $m, 'rute' => 'mahasiswa.artikel', 'halaman' => ['mahasiswa.artikel'],
                'ringkasan' => 'Sidang jalur publikasi [[alur.batas.sidang.publikasi]].',
                'isi' => "1. Minta ACC artikel ([[alur.rantai.acc_artikel]]) di menu **Bimbingan**.\n2. Buka menu **Artikel & LoA** lalu tekan **Catat pengiriman**: jurnal, peringkat, dan naskah.\n3. Perbarui status setiap ada kabar dari jurnal.\n4. Saat diterima, unggah LoA. Tahap skripsimu maju ke Sidang.",
                'variasi' => "cara catat artikel\ncara upload loa\nbagaimana jalur publikasi"],
            ['judul' => 'Menghubungi dosen dan melihat jadwal bimbingan', 'peran' => $m, 'rute' => 'mahasiswa.dosen', 'halaman' => ['mahasiswa.dosen'],
                'ringkasan' => 'Jadwal, kontak, dan pengumuman pembimbing serta Dosen PA ada di satu halaman.',
                'isi' => "1. Buka menu **Dosen & jadwal**.\n2. Lihat jadwal bimbingan dan masa tidak tersedia tiap dosen.\n3. Tekan tombol WhatsApp atau Email. Pesan pembuka sudah terisi dengan nama dan judulmu.",
                'variasi' => "cara hubungi pembimbing\njadwal bimbingan dosen"],

            // ---- Dosen ----
            ['judul' => 'Menyetujui log bimbingan dan ACC', 'peran' => $d, 'rute' => 'dosen.persetujuan', 'tur' => 'hal.dosen.persetujuan', 'halaman' => ['dosen.persetujuan', 'dosen.bimbingan'],
                'ringkasan' => 'Semua log, ACC proposal, dan rekomendasi yang menunggu Anda ada di halaman Persetujuan.',
                'isi' => "1. Buka menu **Persetujuan**.\n2. Periksa log bimbingan, lalu setujui satu per satu atau pilih beberapa dan tekan **Setujui semua**.\n3. Untuk ACC proposal atau rekomendasi, buka berkasnya lalu setujui. Penolakan wajib memakai catatan.\n4. Setelah giliran Anda selesai, permohonan diteruskan otomatis ke penyetuju berikutnya.",
                'variasi' => "cara acc proposal\ncara setujui log bimbingan\nbagaimana menyetujui bimbingan"],
            ['judul' => 'Memeriksa revisi seminar', 'peran' => $d, 'rute' => 'dosen.ujian', 'halaman' => ['dosen.ujian'],
                'ringkasan' => 'Revisi Sempro, Semhas, dan Sidang diperiksa PU dan PP.',
                'isi' => "1. Buka menu **Seminar & ujian**, tab Berjalan.\n2. Buka naskah revisi mahasiswa.\n3. Tekan **Setujui revisi**, atau **Perlu perbaikan** dengan catatan.\n4. Isi tanggal tidak tersedia di tab yang sama agar tidak dijadwalkan pada hari itu.",
                'variasi' => "cara setujui revisi\ncara periksa revisi mahasiswa"],
            ['judul' => 'Mengatur jadwal bimbingan dan pengumuman', 'peran' => $d, 'rute' => 'dosen.jadwal', 'halaman' => ['dosen.jadwal'],
                'ringkasan' => 'Jadwal dan kontak Anda tampil untuk mahasiswa bimbingan dan wali.',
                'isi' => "1. Buka menu **Jadwal & pengumuman**.\n2. Tambahkan jadwal bimbingan per hari, jam, dan tempat.\n3. Isi kontak WhatsApp/email dan masa tidak tersedia bila cuti atau dinas.\n4. Kirim pengumuman ke semua mahasiswa bimbingan, wali, atau pilihan tertentu.",
                'variasi' => "cara isi jadwal bimbingan\ncara kirim pengumuman ke mahasiswa"],
            ['judul' => 'Mengesahkan data akademik mahasiswa wali', 'peran' => $d, 'rute' => 'akademik.pengesahan', 'halaman' => ['akademik.pengesahan'],
                'ringkasan' => 'Sahkan SKS, IPK, dan transkrip mahasiswa wali sebelum mereka mendaftar Kompre atau ujian.',
                'isi' => "1. Buka menu **Data akademik PA**.\n2. Cocokkan isian dengan transkrip.\n3. Sahkan, betulkan angka lalu sahkan, atau kembalikan dengan catatan.",
                'variasi' => "cara sahkan data akademik\ncara sahkan transkrip"],
            ['judul' => 'Menawarkan judul skripsi', 'peran' => $d, 'rute' => 'dosen.tawaran', 'halaman' => ['dosen.tawaran'],
                'ringkasan' => 'Judul tawaran langsung tampil untuk mahasiswa; Anda memilih peminatnya.',
                'isi' => "1. Buka menu **Tawaran judul** dan tekan **Tawaran baru**.\n2. Isi judul, deskripsi, KBK, dan kuota.\n3. Saat ada peminat, pilih mahasiswa yang cocok. Mahasiswa itu lalu mengajukan judul seperti biasa dengan Anda sebagai usulan PU.",
                'variasi' => "cara menawarkan judul\ncara pilih peminat tawaran"],

            // ---- Koordinator Skripsi ----
            ['judul' => 'Memutuskan pengajuan judul', 'peran' => $ks, 'rute' => 'koord.judul', 'tur' => 'hal.koord.judul', 'halaman' => ['koord.judul'],
                'ringkasan' => 'Setujui judul sekaligus tetapkan PU dan PP, minta revisi, atau tolak.',
                'isi' => "1. Buka menu **Pengajuan judul**.\n2. Periksa ringkasan, kemiripan dengan judul lain, dan saran pembimbing.\n3. Pilih PU dan PP. Sistem menolak dosen yang tidak memenuhi syarat jabatan atau kuota.\n4. Tekan **Setujui & tetapkan PU/PP**, atau **Minta revisi** / **Tolak** dengan catatan.",
                'variasi' => "cara setujui judul\ncara menetapkan pembimbing"],
            ['judul' => 'Menetapkan penguji seminar', 'peran' => $ks, 'rute' => 'koord.penguji', 'tur' => 'hal.koord.penguji', 'halaman' => ['koord.penguji'],
                'ringkasan' => 'Penguji ditetapkan setelah berkas seminar dinyatakan valid oleh staf.',
                'isi' => "1. Buka menu **Penetapan penguji**, bagian **Perlu penguji**.\n2. Pilih ketua (syarat PU) dan anggota (syarat PP). Semhas dan Sidang otomatis memakai penguji sebelumnya.\n3. Tekan **Tetapkan & kabari**. Staf lalu menjadwalkan.",
                'variasi' => "cara tetapkan penguji\nbagaimana memilih penguji"],
            ['judul' => 'Menyetujui ACC, ganti judul, dan pindah jalur', 'peran' => $ks, 'rute' => 'koord.acc', 'halaman' => ['koord.acc'],
                'ringkasan' => 'Permohonan sampai ke Anda setelah pembimbing setuju.',
                'isi' => "1. Buka menu **ACC & perubahan**.\n2. Periksa permohonan dan lampirannya.\n3. Untuk ganti judul, Anda dapat mengubah pilihan log (baru atau lama) sebelum menyetujui.\n4. Setujui, atau tolak dengan catatan.",
                'variasi' => "cara acc ganti judul\ncara setujui pindah jalur"],

            // ---- Koordinator Prodi ----
            ['judul' => 'Menyetujui rekomendasi sidang', 'peran' => $kp, 'rute' => 'kaprodi.sidang', 'halaman' => ['kaprodi.sidang'],
                'ringkasan' => 'Permohonan sampai ke Anda setelah penyetuju sebelumnya setuju.',
                'isi' => "1. Buka menu **Persetujuan & rekomendasi**.\n2. Periksa naskah dan riwayat bimbingan.\n3. Setujui, atau tolak dengan catatan.",
                'variasi' => 'cara setujui rekomendasi sidang'],
            ['judul' => 'Membaca rekap dan statistik', 'peran' => array_merge($kp, $st), 'rute' => 'laporan', 'halaman' => ['laporan'],
                'ringkasan' => 'Rekap tahap, mahasiswa perlu perhatian, kinerja dosen, dan data akreditasi.',
                'isi' => "1. Buka menu **Rekap & laporan**.\n2. Tab Statistik menampilkan lama skripsi, mahasiswa yang macet, dan beban dosen.\n3. Unduh CSV untuk diolah di spreadsheet.",
                'variasi' => "cara lihat laporan\ncara unduh rekap akreditasi"],

            // ---- Staf ----
            ['judul' => 'Mengisi kalender pendaftaran', 'peran' => array_merge($st, $ks), 'rute' => 'kelola.kalender', 'halaman' => ['kelola.kalender'],
                'ringkasan' => 'Tanggal pendaftaran judul, Kompre, Sempro, Semhas, dan Sidang ditentukan di kalender.',
                'isi' => "1. Buka menu **Kalender pendaftaran**.\n2. Klik satu tanggal, atau tarik dari tanggal buka sampai tanggal tutup.\n3. Pilih jenis pendaftarannya lalu simpan. Rentang pelaksanaan boleh dikosongkan.\n4. Geser periode ke tanggal lain untuk memindahkannya.\n5. Pakai **Salin bulan lalu** atau **Isi otomatis** supaya tidak mengisi satu per satu.\n\nBulan yang kosong berarti pendaftaran ditutup.",
                'variasi' => "cara isi kalender pendaftaran\ncara buka pendaftaran sempro\ncara atur jadwal pendaftaran"],
            ['judul' => 'Mengatur alur dan syarat skripsi', 'peran' => ['admin'], 'rute' => 'pengaturan.alur', 'halaman' => ['pengaturan.alur'],
                'ringkasan' => 'Tentukan syarat tiap tahap dan siapa yang menyetujui.',
                'isi' => "1. Buka menu **Alur skripsi** di Pengaturan.\n2. Centang atau isi angka di tabel. Kosong berarti tidak disyaratkan.\n3. Pilih **Jalur publikasi** atau **Mahasiswa transisi** bila aturannya berbeda dari aturan umum.\n4. Di tab **Siapa yang menyetujui**, centang penyetuju tiap permohonan.\n\nMahasiswa yang sudah mendaftar tetap memakai aturan lama.",
                'variasi' => "cara ubah syarat sempro\ncara atur kompre jadi syarat sempro\ncara ubah alur skripsi"],
            ['judul' => 'Memverifikasi berkas dan menjadwalkan seminar', 'peran' => $st, 'rute' => 'kelola.ujian', 'tur' => 'hal.kelola.ujian', 'halaman' => ['kelola.ujian'],
                'ringkasan' => 'Verifikasi berkas selama periode, lalu jadwalkan setelah penguji ditetapkan.',
                'isi' => "1. Buka menu **Seminar & sidang** (Layanan prodi).\n2. Buka pendaftar, periksa tiap berkas: valid atau tolak dengan catatan. **Tandai sisanya valid** mempercepat.\n3. Setelah Koordinator Skripsi menetapkan penguji, buka **Penjadwalan seminar**: pilih kartu, ketuk slot hijau (atau **Susun otomatis**), lalu **Terbitkan**.\n4. Cetak BA kosong dan lembar penilaian dari halaman pendaftar.",
                'variasi' => "cara jadwalkan sidang\ncara verifikasi berkas seminar\nbagaimana menjadwalkan sempro"],
            ['judul' => 'Hari pelaksanaan: kehadiran, nilai, dan kunci hasil', 'peran' => $st, 'rute' => 'kelola.ujian', 'halaman' => ['kelola.ujian.hari'],
                'ringkasan' => 'Semua nilai diisi staf dari lembar penilaian, lalu hasil dikunci dengan scan BA.',
                'isi' => "1. Buka seminar dari **Seminar & sidang** (Layanan prodi) pada hari pelaksanaan.\n2. Catat kehadiran dosen (sah bila minimal 3 dari 4 hadir luring) dan audiens.\n3. Isi nilai rubrik tiap dosen sesuai lembar penilaian lalu **Simpan nilai**.\n4. Pilih hasil (Minor/Major/Ulang), unggah scan BA bertanda tangan basah, lalu **Kunci hasil**.",
                'variasi' => "cara isi nilai sidang\ncara kunci hasil seminar\ncara catat kehadiran audiens"],
            ['judul' => 'Mengelola Kompre', 'peran' => $st, 'rute' => 'kelola.kompre', 'tur' => 'hal.kelola.kompre', 'halaman' => ['kelola.kompre'],
                'ringkasan' => 'Periksa berkas, tetapkan peserta, penguji, jadwal, dan nilai Kompre.',
                'isi' => "1. Buka menu **Kompre** (Layanan prodi).\n2. Pendaftar yang disetujui Dosen PA: **Valid, jadikan peserta** atau **Perlu perbaikan**.\n3. Tetapkan penguji, jadwal, dan ruang lalu **Simpan & kabari**.\n4. Setelah ujian, isi nilai kedua klaster lalu **Simpan nilai**.",
                'variasi' => "cara kelola kompre\ncara isi nilai kompre"],
            ['judul' => 'Membuat akun dan mereset sandi', 'peran' => $st, 'rute' => 'akun.index', 'tur' => 'hal.akun.index', 'halaman' => ['akun.index'],
                'ringkasan' => 'Reset sandi memakai tanggal lahir (ddmmyyyy) dan berlaku [[akun.sandi_sementara_hari]] hari.',
                'isi' => "1. Buka menu **Akun**.\n2. Untuk akun yang lupa sandi, tekan **Reset sandi**. Sandi baru = tanggal lahir (ddmmyyyy); dosen dari 8 digit awal NIP.\n3. Pengguna wajib mengganti sandi setelah masuk. Lewat dari masa berlaku, reset ulang.\n4. Untuk akun tanpa email yang belum pernah masuk, gunakan **Sandi baru & cetak kartu**.",
                'variasi' => "cara reset password\ncara buat akun\nlupa sandi mahasiswa"],
            ['judul' => 'Memeriksa administrasi akhir dan kelulusan', 'peran' => $st, 'rute' => 'kelola.kelulusan', 'halaman' => ['kelola.kelulusan'],
                'ringkasan' => 'Setelah Sidang dan revisi selesai, mahasiswa mengunggah berkas akhir untuk diperiksa.',
                'isi' => "1. Buka menu **Kelulusan**.\n2. Periksa tiap berkas akhir: valid atau tolak dengan catatan.\n3. Setelah lengkap, sahkan kelulusan. Nilai akhir dan lembar nilai ber-QR dibuat otomatis.",
                'variasi' => "cara sahkan kelulusan\ncara periksa berkas akhir"],
            ['judul' => 'Menulis panduan dan FAQ', 'peran' => $st, 'rute' => 'kelola.panduan', 'halaman' => ['kelola.panduan', 'kelola.faq'],
                'ringkasan' => 'Artikel panduan tampil di Pusat Panduan, tombol ? halaman terkait, dan jawaban asisten.',
                'isi' => "1. Buka menu **Kelola panduan** di Informasi publik.\n2. Tulis langkah sebagai daftar bernomor (1. 2. 3.). Apit kata dengan dua tanda bintang untuk menebalkan.\n3. Unggah gambar lalu sisipkan dengan [gambar 1], [gambar 2], dst.\n4. Pilih peran pembaca, halaman tempat panduan muncul, dan tur untuk tombol Tunjukkan.\n5. Isi contoh pertanyaan agar asisten bisa menemukan artikel ini.",
                'variasi' => "cara menulis panduan\ncara tambah faq"],
        ];
    }
}
