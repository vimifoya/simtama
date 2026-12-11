<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/** FAQ awal Asisten SIMTAMA dari Panduan Skripsi Informatika 2026. Hanya diisi bila tabel faq masih kosong. */
class FaqAwalSeeder extends Seeder
{
    public const DATA = [
        ['Apa syarat ikut Ujian Komprehensif (Kompre)?', "syarat kompre\nkapan daftar kompre\nkompre lulus berapa", 'Syarat Kompre: lulus minimal 120 SKS dan tidak ada nilai D/E. Pendaftaran dibuka tiap akhir bulan. Nilai akhir = 50% Klaster 1 + 50% Klaster 2, lulus bila nilai ≥ 70. Kompre harus lulus sebelum mengajukan judul dan daftar Sempro.', 'mahasiswa.kompre', 'Buka Kompre'],
        ['Kapan pendaftaran Sempro, Semhas, dan Sidang dibuka?', "kapan daftar seminar\njadwal pendaftaran ujian\nperiode daftar sidang", 'Pendaftaran Sempro, Semhas, dan Sidang dibuka tiap awal bulan (5 hari kerja pertama staf). Setelah periode ditutup, staf memeriksa berkas lalu menjadwalkan ujian.', 'mahasiswa.ujian', 'Buka Seminar & sidang'],
        ['Apa syarat daftar Seminar Proposal (Sempro)?', "syarat sempro\nsyarat seminar proposal\nbisa sempro kapan", 'Syarat Sempro: minimal 132 SKS, lulus Kompre, minimal 10 kali bimbingan disetujui, proposal di-ACC PU dan PP lalu Koordinator Skripsi, dan berkas syarat lengkap. Seminar sah bila dihadiri minimal 15 mahasiswa.', 'mahasiswa.ujian', 'Buka Seminar & sidang'],
        ['Apa syarat daftar Seminar Hasil (Semhas)?', "syarat semhas\nsyarat seminar hasil\nbatas waktu semhas", 'Syarat Semhas (jalur reguler): minimal 138 SKS, revisi Sempro selesai, rekomendasi PU dan PP, minimal 10 kali bimbingan penelitian. Semhas paling lambat 12 bulan setelah Sempro; lewat batas wajib surat keterangan PU & PP.', 'mahasiswa.ujian', 'Buka Seminar & sidang'],
        ['Apa syarat daftar Sidang skripsi?', "syarat sidang\nsyarat ujian akhir\ntoefl sidang berapa\nturnitin berapa persen", 'Syarat Sidang reguler: paling lambat 3 bulan setelah Semhas, TOEFL ≥ 430, Turnitin ≤ 20%, surat pernyataan penggunaan AI (Lamp. 21), dan rekomendasi pembimbing yang disetujui Koordinator Prodi.', 'mahasiswa.ujian', 'Buka Seminar & sidang'],
        ['Bagaimana alur jalur publikasi?', "jalur publikasi\nsidang dengan artikel\nloa jurnal\nkomitmen publikasi", 'Jalur publikasi: saat Sempro lampirkan komitmen publikasi (Lamp. 20). Setelah Sempro, tulis artikel, kirim ke jurnal, dan catat di menu Artikel. Setelah artikel diterima (wajib LoA), daftar Sidang 3–6 bulan setelah Sempro. Tidak ada Semhas.', 'mahasiswa.artikel', 'Buka Artikel'],
        ['Bagaimana nilai akhir skripsi dihitung?', "bobot nilai skripsi\nnilai durasi\nperhitungan nilai akhir", "Jalur reguler: Sempro 20% + Semhas 20% + Sidang 30% + durasi 30%.\nJalur publikasi: Sempro 20% + artikel 25% + Sidang 25% + durasi 30%.\nSkor durasi: ≤ 6 bulan 100, 6–12 bulan 74, 12–18 bulan 59, > 18 bulan 40.", null, null],
        ['Apa arti hasil Minor, Major, dan Ulang?', "hasil seminar\nrevisi minor major\nbatas revisi berapa hari", 'Minor = revisi kecil (batas bawaan 30 hari), Major = revisi besar (60 hari), Ulang = seminar/sidang diulang dengan mendaftar lagi. Revisi diperiksa dan disetujui PU dan PP.', 'mahasiswa.ujian', 'Buka Seminar & sidang'],
        ['Bagaimana cara mengganti judul skripsi?', "ganti judul\nubah judul skripsi\nperubahan judul lamp 24", 'Ajukan perubahan judul (Lamp. 24) di halaman Skripsi. Disetujui PU dan PP, lalu Koordinator Skripsi. Setelah disetujui Anda kembali ke bimbingan proposal dan Sempro diulang; log bimbingan bisa baru atau melanjutkan log lama.', 'mahasiswa.skripsi', 'Buka Skripsi'],
        ['Bisakah pindah jalur reguler ke publikasi atau sebaliknya?', "pindah jalur\nganti jalur publikasi\nubah jalur reguler", 'Bisa, ajukan pindah jalur di halaman Skripsi. Perlu persetujuan PU, PP, dan Koordinator Skripsi. Pindah ke publikasi wajib melampirkan komitmen publikasi (Lamp. 20). Tidak bisa saat ujian sedang berjalan atau sudah tahap Sidang.', 'mahasiswa.skripsi', 'Buka Skripsi'],
        ['Siapa yang bisa menjadi pembimbing?', "syarat pembimbing\nsyarat pu pp\nkuota pembimbing\nmemilih pembimbing", 'PU: dosen homebase minimal Lektor (atau Asisten Ahli bergelar S3). PP: minimal Asisten Ahli. Dosen homebase membimbing maksimal 50% dari mahasiswa aktif. Mahasiswa boleh mengusulkan, Koordinator Skripsi yang menetapkan.', 'mahasiswa.skripsi', 'Buka Skripsi'],
        ['Berapa minimal bimbingan sebelum ACC?', "minimal bimbingan\njumlah log bimbingan\nberapa kali bimbingan", 'Minimal 10 log bimbingan yang disetujui (gabungan PU dan PP) di setiap tahap sebelum meminta ACC.', 'mahasiswa.bimbingan', 'Buka Bimbingan'],
        ['Kapan seminar dianggap sah?', "kuorum seminar\nsyarat sah seminar\nberapa dosen harus hadir\nminimal audiens", 'Seminar sah bila minimal 3 dari 4 dosen (PU, PP, 2 penguji) hadir luring. Sempro juga wajib dihadiri minimal 15 mahasiswa audiens.', null, null],
        ['Kapan naskah fisik diserahkan?', "naskah fisik\nnaskah cetak\nkumpul naskah", 'Semua berkas digital, kecuali naskah fisik yang diserahkan paling lambat H-3 sebelum seminar/sidang.', 'mahasiswa.ujian', 'Buka Seminar & sidang'],
        ['Bagaimana mengisi data akademik (SKS, IPK)?', "data akademik\nupdate sks ipk\ntranskrip\nsks belum berubah", 'Isi SKS, IPK, dan nilai D/E beserta transkrip di menu Data akademik. Data disahkan Dosen PA. Perbarui setiap selesai Kompre atau ujian.', 'mahasiswa.akademik', 'Buka Data akademik'],
        ['Bagaimana cara memilih judul tawaran dosen?', "judul tawaran\njudul dari dosen\nminat judul dosen", 'Buka menu Judul tawaran, lalu klik "Berminat". Bisa setelah lulus Kompre dan belum punya skripsi aktif, maksimal 3 minat sekaligus. Bila dosen memilih Anda, ajukan judul itu ke Koordinator Skripsi.', 'mahasiswa.tawaran', 'Buka Judul tawaran'],
        ['Bagaimana menghubungi pembimbing?', "kontak dosen\nnomor wa dosen\njadwal bimbingan dosen", 'Lihat menu Dosen & jadwal: jadwal bimbingan, cara dihubungi (WhatsApp/email), dan pengumuman dari pembimbing.', 'mahasiswa.dosen', 'Buka Dosen & jadwal'],
        ['Saya lupa kata sandi', "lupa password\nreset sandi\ntidak bisa masuk", 'Gunakan "Lupa kata sandi" di halaman masuk bila akun Anda memiliki email. Bila tidak, hubungi Staf Prodi untuk mengatur ulang sandi.', null, null],
        ['Bagaimana mendapatkan akun SIMTAMA?', "buat akun\ndaftar akun\nbelum punya akun", 'Akun mahasiswa dibuat sendiri dengan memindai QR yang ditayangkan saat sosialisasi skripsi. Bila tidak hadir, hubungi Staf Prodi.', null, null],
        ['Bagaimana mengaktifkan notifikasi di HP?', "notifikasi hp\npasang aplikasi\npush notifikasi", 'Buka SIMTAMA di HP, pasang ke layar utama (Tambahkan ke layar utama), lalu tekan "Aktifkan notifikasi" di beranda atau profil.', 'profile.edit', 'Buka Profil'],
    ];

    public function run(): void
    {
        if (DB::table('faq')->exists()) {
            return;
        }
        foreach (self::DATA as [$tanya, $variasi, $jawab, $rute, $label]) {
            DB::table('faq')->insert(['pertanyaan' => $tanya, 'variasi' => $variasi, 'jawaban' => $jawab, 'rute' => $rute, 'label_rute' => $label,
                'publik' => true, 'aktif' => true, 'created_at' => now(), 'updated_at' => now()]);
        }
    }
}
