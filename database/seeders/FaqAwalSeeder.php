<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * FAQ awal Asisten SIMTAMA dari Panduan Skripsi Informatika 2026.
 * Angka yang diatur admin ditulis [[kunci.pengaturan]] (lihat `Faq::ANGKA`) agar ikut berubah.
 * `run()` hanya mengisi tabel kosong; `tambahBaru()` menambah FAQ yang belum ada dan memperbarui FAQ bawaan yang belum pernah diubah staf.
 */
class FaqAwalSeeder extends Seeder
{
    public const DATA = [
        // ── Kompre
        ['Apa syarat ikut Ujian Komprehensif (Kompre)?', "syarat kompre\nkompre lulus berapa\nboleh ikut kompre kalau sks kurang\nsyarat ujian komprehensif apa aja\nkompre butuh berapa sks", 'Syarat Kompre: lulus minimal [[kompre.sks_min]] SKS dan tidak ada nilai D/E. Nilai akhir = 50% Klaster 1 + 50% Klaster 2, lulus bila nilai ≥ [[kompre.nilai_lulus]]. Kompre harus lulus sebelum mengajukan judul dan daftar Sempro.', 'mahasiswa.kompre', 'Buka Kompre'],
        ['Kapan pendaftaran Kompre dibuka?', "kapan daftar kompre\nperiode kompre\njadwal kompre kapan\nkompre dibuka tanggal berapa\nkompre tiap bulan", 'Pendaftaran Kompre dibuka tiap akhir bulan ([[periode.kompre.hari_akhir_bulan]] hari kerja terakhir staf). Setelah ditutup, pendaftaran diperiksa Dosen PA dan staf, lalu dijadwalkan.', 'mahasiswa.kompre', 'Buka Kompre'],
        ['Bagaimana alur pendaftaran Kompre?', "cara daftar kompre\nalur kompre\nlangkah kompre\ndaftar ujian komprehensif gimana", 'Daftar di menu Kompre saat periode dibuka → disetujui Dosen PA → diverifikasi staf → staf menetapkan penguji dan jadwal → nilai diisi staf. Status bisa dipantau di menu Kompre.', 'mahasiswa.kompre', 'Buka Kompre'],
        ['Bagaimana jika tidak lulus Kompre?', "gagal kompre\ntidak lulus kompre\nkompre ngulang\nremedial kompre\nnilai kompre kurang", 'Daftar lagi pada periode Kompre berikutnya (akhir bulan). Selama belum lulus Kompre, judul skripsi belum bisa diajukan.', 'mahasiswa.kompre', 'Buka Kompre'],
        ['Kenapa pendaftaran Kompre saya dikembalikan?', "kompre dikembalikan\nkompre perbaikan\nkompre ditolak pa", 'Dosen PA atau staf mengembalikan pendaftaran dengan catatan. Baca catatannya di menu Kompre, perbaiki, lalu kirim ulang sebelum periode ditutup.', 'mahasiswa.kompre', 'Buka Kompre'],
        ['Di mana melihat nilai Kompre?', "nilai kompre\nhasil kompre\nlulus kompre belum\ncek nilai komprehensif\nnilai kompre sudah keluar belum", 'Nilai dan status Kompre tampil di menu Kompre setelah diisi staf. Kamu juga mendapat notifikasi.', 'mahasiswa.kompre', 'Buka Kompre'],

        // ── Alur umum & data akademik
        ['Bagaimana alur skripsi dari awal sampai lulus?', "alur skripsi\ntahapan skripsi\nlangkah skripsi\nurutan skripsi apa aja\nskripsi mulai dari mana", "1) Rekomendasi Dosen PA dan ambil MK Skripsi (TIF-4001, 6 SKS).\n2) Lulus Kompre.\n3) Ajukan judul + usulan PU/PP ke Koordinator Skripsi.\n4) Bimbingan proposal (min. [[bimbingan.min_log]] log) → ACC → Sempro.\n5) Reguler: penelitian → Semhas → Sidang. Publikasi: artikel → LoA → Sidang.\n6) Revisi, administrasi akhir, lulus.", 'mahasiswa.skripsi', 'Buka Skripsi'],
        ['Bagaimana mengisi data akademik (SKS, IPK)?', "data akademik\nupdate sks ipk\ntranskrip\nsks belum berubah\nisi ipk dimana\nunggah transkrip", 'Isi SKS, IPK, nilai D/E, dan unggah transkrip di menu Data akademik. Data disahkan Dosen PA. Perbarui setiap selesai Kompre atau ujian.', 'mahasiswa.akademik', 'Buka Data akademik'],
        ['Data akademik saya belum disahkan Dosen PA', "pa belum mengesahkan\ndata akademik menunggu\nsks belum disahkan\npa tidak merespon", 'Bila Dosen PA belum mengesahkan dalam [[akademik.batas_pa_hari]] hari kerja, Koordinator Skripsi, Koordinator Prodi, atau staf bisa mengesahkannya. Kamu juga bisa menghubungi Dosen PA lewat menu Dosen & jadwal.', 'mahasiswa.akademik', 'Buka Data akademik'],
        ['Kenapa data akademik saya diminta diperbarui?', "data akademik kedaluwarsa\nharus update transkrip lagi\nwajib perbarui sks", 'Data akademik harus diperbarui setelah setiap Kompre atau ujian agar SKS dan IPK terbaru dipakai untuk syarat berikutnya.', 'mahasiswa.akademik', 'Buka Data akademik'],

        // ── Judul & pembimbing
        ['Bagaimana cara mengajukan judul skripsi?', "ajukan judul\ndaftar judul\ncara usul judul\nsubmit judul skripsi\nngajuin judul gimana", 'Setelah lulus Kompre, buka menu Skripsi, isi judul, ringkasan, KBK, dan usulan PU/PP. Pengajuan diperiksa Koordinator Skripsi yang menyetujui, meminta revisi, atau menolak.', 'mahasiswa.skripsi', 'Buka Skripsi'],
        ['Kenapa judul saya tidak bisa diajukan?', "tidak bisa ajukan judul\ntombol judul tidak aktif\nbelum bisa daftar judul", 'Judul baru bisa diajukan setelah lulus Kompre dan data akademik disahkan. Mahasiswa transisi perlu menunggu riwayat skripsinya disahkan.', 'mahasiswa.skripsi', 'Buka Skripsi'],
        ['Judul saya dibilang mirip dengan judul lain', "judul mirip\nkemiripan judul\njudul sama dengan orang lain\npersen kemiripan judul", 'Sistem menampilkan judul lain yang mirip mulai [[kemiripan.ambang]]%, dan menandainya merah mulai [[kemiripan.merah]]%. Ini hanya peringatan; keputusan tetap di Koordinator Skripsi. Sebaiknya pertajam objek, metode, atau studi kasusnya.', 'mahasiswa.skripsi', 'Buka Skripsi'],
        ['Judul saya diminta revisi atau ditolak', "judul direvisi\njudul ditolak\nrevisi judul koordinator", 'Baca catatan Koordinator Skripsi di menu Skripsi. Bila diminta revisi, perbaiki lalu kirim ulang. Bila ditolak, ajukan judul baru.', 'mahasiswa.skripsi', 'Buka Skripsi'],
        ['Siapa yang bisa menjadi pembimbing?', "syarat pembimbing\nsyarat pu pp\nmemilih pembimbing\nboleh pilih dosen pembimbing", 'PU: dosen homebase minimal Lektor (atau Asisten Ahli bergelar S3). PP: minimal Asisten Ahli. Mahasiswa boleh mengusulkan, Koordinator Skripsi yang menetapkan.', 'mahasiswa.skripsi', 'Buka Skripsi'],
        ['Kenapa dosen yang saya pilih tidak bisa dipilih?', "kuota pembimbing\ndosen penuh\nkuota dosen\ndosen tidak bisa dipilih jadi pembimbing", 'Setiap dosen punya kuota sebagai PU dan sebagai PP yang diatur prodi. Dosen yang kuota PU atau PP-nya penuh, sedang tidak tersedia, atau belum memenuhi syarat jabatan tidak bisa dipilih.', 'mahasiswa.skripsi', 'Buka Skripsi'],
        ['Apa itu PU dan PP?', "pu itu apa\npp itu apa\npembimbing utama\npembimbing pendamping", 'PU = Pembimbing Utama, PP = Pembimbing Pendamping. Keduanya ditetapkan Koordinator Skripsi dan membimbing sampai Sidang.', null, null],
        ['Bagaimana cara mengganti pembimbing?', "ganti pembimbing\nganti dosen pembimbing\ntukar pu pp\npembimbing pindah", 'Penggantian pembimbing ditetapkan Koordinator Skripsi. Sampaikan alasannya ke Koordinator Skripsi; setelah diganti, data pembimbing di sistem ikut berubah.', 'mahasiswa.skripsi', 'Buka Skripsi'],
        ['Bagaimana cara memilih judul tawaran dosen?', "judul tawaran\njudul dari dosen\nminat judul dosen\ntopik dari dosen", 'Buka menu Judul tawaran, lalu klik "Berminat". Bisa setelah lulus Kompre dan belum punya skripsi aktif, maksimal 3 minat sekaligus. Bila dosen memilih kamu, ajukan judul itu ke Koordinator Skripsi.', 'mahasiswa.tawaran', 'Buka Judul tawaran'],
        ['Bagaimana cara mengganti judul skripsi?', "ganti judul\nubah judul skripsi\nperubahan judul lamp 24", 'Ajukan perubahan judul (Lamp. 24) di halaman Skripsi. Disetujui PU dan PP, lalu Koordinator Skripsi. Setelah disetujui kamu kembali ke bimbingan proposal dan Sempro diulang; log bimbingan bisa baru atau melanjutkan log lama.', 'mahasiswa.skripsi', 'Buka Skripsi'],

        // ── Bimbingan & ACC
        ['Berapa minimal bimbingan sebelum ACC?', "minimal bimbingan\njumlah log bimbingan\nberapa kali bimbingan\nbimbingan minimal berapa\nwajib bimbingan berapa kali sebelum minta acc", 'Minimal [[bimbingan.min_log]] log bimbingan yang disetujui (gabungan PU dan PP) di setiap tahap sebelum meminta ACC.', 'mahasiswa.bimbingan', 'Buka Bimbingan'],
        ['Bagaimana mencatat log bimbingan?', "isi log bimbingan\ncatat bimbingan\nkartu bimbingan\ntambah log", 'Buka menu Bimbingan, tambah log (tanggal, dosen, materi, hasil), lalu dosen yang bersangkutan menyetujuinya. Hanya log yang disetujui yang dihitung.', 'mahasiswa.bimbingan', 'Buka Bimbingan'],
        ['Log bimbingan saya belum disetujui dosen', "log belum disetujui\nlog menunggu\ndosen belum acc log", 'Ingatkan dosen yang bersangkutan lewat kontak di menu Dosen & jadwal. Log tetap tercatat dan dihitung setelah disetujui.', 'mahasiswa.dosen', 'Buka Dosen & jadwal'],
        ['Bagaimana cara meminta ACC proposal?', "acc proposal\nminta acc\npersetujuan proposal\nacc pembimbing", 'Setelah log disetujui ≥ [[bimbingan.min_log]], ajukan ACC di menu Bimbingan. Disetujui PU dan PP dulu, lalu Koordinator Skripsi. Lembar ACC ber-QR bisa diunduh setelah disetujui lengkap.', 'mahasiswa.bimbingan', 'Buka Bimbingan'],
        ['ACC saya ditolak pembimbing', "acc ditolak\npersetujuan ditolak\ndosen tolak acc", 'Penolakan selalu disertai catatan. Perbaiki sesuai catatan, lanjutkan bimbingan, lalu ajukan ACC lagi.', 'mahasiswa.bimbingan', 'Buka Bimbingan'],
        ['Bagaimana menghubungi pembimbing?', "kontak dosen\nnomor wa dosen\njadwal bimbingan dosen\nnomor hp pembimbing\nemail dosen", 'Lihat menu Dosen & jadwal: jadwal bimbingan, cara dihubungi (WhatsApp/email), dan pengumuman dari pembimbing.', 'mahasiswa.dosen', 'Buka Dosen & jadwal'],
        ['Pembimbing saya sedang tidak tersedia', "dosen cuti\npembimbing cuti\ndosen tidak ada\ndosen tugas luar", 'Masa tidak tersedia dosen tampil di menu Dosen & jadwal. Bila lama dan menghambat, sampaikan ke Koordinator Skripsi.', 'mahasiswa.dosen', 'Buka Dosen & jadwal'],

        // ── Pendaftaran seminar/sidang
        ['Kapan pendaftaran Sempro, Semhas, dan Sidang dibuka?', "kapan daftar seminar\njadwal pendaftaran ujian\nperiode daftar sidang\nkapan daftar sempro\nsempro dibuka kapan\npendaftaran ujian bulan ini\nkapan pendaftaran sidang", 'Pendaftaran Sempro, Semhas, dan Sidang dibuka tiap awal bulan ([[periode.ujian.hari_awal_bulan]] hari kerja pertama staf). Setelah periode ditutup, staf memeriksa berkas lalu menjadwalkan ujian.', 'mahasiswa.ujian', 'Buka Seminar & sidang'],
        ['Apa syarat daftar Seminar Proposal (Sempro)?', "syarat sempro\nsyarat seminar proposal\nbisa sempro kapan\nsempro butuh apa aja", 'Syarat Sempro: minimal [[sempro.sks_min]] SKS, lulus Kompre, minimal [[bimbingan.min_log]] log bimbingan disetujui, proposal di-ACC PU, PP, dan Koordinator Skripsi, dan berkas syarat lengkap (termasuk kartu hadir seminar minimal 15 tanda tangan).', 'mahasiswa.ujian', 'Buka Seminar & sidang'],
        ['Berkas apa saja untuk daftar Sempro?', "berkas sempro\ndokumen sempro\nupload apa untuk sempro\nfile sempro", 'Daftar berkas lengkap tampil di halaman Seminar & sidang, antara lain naskah proposal, formulir pendaftaran, surat KBK, KRS, bukti UKT, kartu hadir seminar, laporan PPL/KP. Pada jalur publikasi ditambah komitmen publikasi (Lamp. 20).', 'mahasiswa.ujian', 'Buka Seminar & sidang'],
        ['Apa syarat daftar Seminar Hasil (Semhas)?', "syarat semhas\nsyarat seminar hasil\nsemhas butuh apa", 'Syarat Semhas (jalur reguler): minimal [[semhas.sks_min]] SKS, revisi Sempro selesai, rekomendasi PU dan PP, minimal [[bimbingan.min_log]] log bimbingan penelitian, dan berkas lengkap.', 'mahasiswa.ujian', 'Buka Seminar & sidang'],
        ['Berapa lama batas waktu Semhas setelah Sempro?', "batas semhas\nsemhas paling lambat\nlewat 12 bulan semhas\nsemhas telat", 'Semhas paling lambat [[semhas.maks_bulan]] bulan setelah Sempro. Bila lewat, wajib melampirkan surat keterangan PU & PP berisi alasan dan rencana penyelesaian.', 'mahasiswa.ujian', 'Buka Seminar & sidang'],
        ['Apa syarat daftar Sidang skripsi?', "syarat sidang\nsyarat ujian akhir\nsidang butuh apa aja", 'Syarat Sidang reguler: minimal [[sidang.sks_min]] SKS, revisi Semhas selesai, TOEFL ≥ [[sidang.toefl_min]], Turnitin ≤ [[sidang.turnitin_maks]]%, surat pernyataan penggunaan AI (Lamp. 21), rekomendasi PU & PP yang disetujui Koordinator Prodi, dan berkas lengkap.', 'mahasiswa.ujian', 'Buka Seminar & sidang'],
        ['Berapa skor TOEFL dan Turnitin untuk Sidang?', "toefl sidang berapa\nturnitin berapa persen\nskor toefl minimal\nsimilarity turnitin maksimal\nplagiasi berapa persen", 'TOEFL minimal [[sidang.toefl_min]] (UPA Bahasa Inggris atau TOEFL ITP) dan similaritas Turnitin maksimal [[sidang.turnitin_maks]]% dengan formulir GKM (Lamp. 23).', 'mahasiswa.ujian', 'Buka Seminar & sidang'],
        ['Berapa lama batas waktu Sidang?', "batas sidang\nsidang paling lambat\nsidang telat\nlewat 3 bulan sidang", 'Reguler: Sidang paling lambat [[sidang.maks_bulan]] bulan setelah Semhas. Publikasi: [[sidang.publikasi_min_bulan]]–[[sidang.publikasi_maks_bulan]] bulan setelah Sempro. Lewat batas wajib surat keterangan PU & PP.', 'mahasiswa.ujian', 'Buka Seminar & sidang'],
        ['Apa itu surat pernyataan penggunaan AI?', "pernyataan ai\nlampiran 21\nsurat ai\nboleh pakai chatgpt", 'Surat pernyataan penggunaan AI (Lamp. 21) wajib dilampirkan saat daftar Sidang. Isinya menyatakan sejauh mana kamu memakai alat AI dalam penulisan skripsi.', 'mahasiswa.ujian', 'Buka Seminar & sidang'],
        ['Bagaimana cara daftar seminar atau sidang?', "cara daftar sempro\ncara daftar semhas\ncara daftar sidang\ndaftar ujian gimana", 'Saat periode dibuka, buka menu Seminar & sidang, unggah semua berkas syarat, lalu kirim. Staf memeriksa tiap berkas; berkas yang ditolak perlu diunggah ulang sebelum periode ditutup.', 'mahasiswa.ujian', 'Buka Seminar & sidang'],
        ['Berkas pendaftaran saya ditolak staf', "berkas ditolak\nberkas tidak valid\nupload ulang berkas\nperbaiki berkas", 'Lihat catatan pada berkas yang ditolak di menu Seminar & sidang, lalu unggah ulang. Perbaiki sebelum periode ditutup; bila belum valid saat tutup, pendaftaran gugur dan harus daftar di periode berikutnya.', 'mahasiswa.ujian', 'Buka Seminar & sidang'],
        ['Kenapa pendaftaran saya gugur?', "pendaftaran gugur\ndaftar batal\nujian gugur", 'Pendaftaran gugur bila berkas belum lengkap/valid saat periode ditutup. Daftar lagi pada periode berikutnya; berkas yang sudah valid dan cukup diunggah sekali tidak perlu diunggah ulang.', 'mahasiswa.ujian', 'Buka Seminar & sidang'],
        ['Apakah berkas harus diunggah ulang setiap ujian?', "berkas sekali unggah\nlaporan ppl upload lagi\nberkas sama sempro semhas", 'Berkas yang sama di setiap ujian (laporan PPL/KP dan sistemnya) cukup diunggah sekali; sistem memakai berkas valid terakhir kamu.', 'mahasiswa.ujian', 'Buka Seminar & sidang'],
        ['Kenapa tombol daftar ujian tidak aktif?', "tidak bisa daftar sempro\ntombol daftar mati\nbelum bisa daftar ujian\nkenapa tidak bisa daftar", 'Biasanya karena periode belum dibuka atau ada syarat yang belum terpenuhi (SKS, Kompre, log bimbingan, ACC, data akademik). Tanyakan "aku kurang apa untuk daftar ujian?" untuk melihat syarat kamu.', 'mahasiswa.ujian', 'Buka Seminar & sidang'],

        // ── Pelaksanaan
        ['Kapan jadwal seminar saya?', "jadwal sempro saya\njadwal ujian\nkapan saya sidang\njadwal seminar", 'Jadwal tampil di menu Seminar & sidang dan di beranda setelah staf menjadwalkan. Kamu juga mendapat notifikasi.', 'mahasiswa.ujian', 'Buka Seminar & sidang'],
        ['Siapa yang menentukan penguji?', "penguji siapa\nmenentukan penguji\nganti penguji\npenguji semhas sama", 'Penguji ditetapkan Koordinator Skripsi. Penguji Semhas dan Sidang biasanya sama dengan penguji seminar sebelumnya, tetapi bisa diganti.', null, null],
        ['Kapan seminar dianggap sah?', "kuorum seminar\nsyarat sah seminar\nberapa dosen harus hadir\nseminar batal dosen tidak datang", 'Seminar sah bila minimal 3 dari 4 dosen (PU, PP, 2 penguji) hadir luring. Bila tidak kuorum, seminar dijadwalkan ulang dengan berkas dan penguji yang sama.', null, null],
        ['Berapa minimal audiens seminar?', "minimal audiens\njumlah penonton seminar\naudiens sempro berapa\nperlu berapa mahasiswa hadir", 'Seminar wajib dihadiri minimal [[ujian.min_audiens]] mahasiswa audiens. Kehadiran dicatat staf.', null, null],
        ['Bagaimana mengisi kartu hadir seminar?', "kartu hadir seminar\nkartu menghadiri seminar\ntanda tangan hadir seminar\nlampiran 5", 'Sebelum daftar Sempro/Semhas kamu perlu kartu menghadiri seminar dengan minimal 15 tanda tangan (Lamp. 5/6), lalu diunggah sebagai berkas syarat.', 'mahasiswa.ujian', 'Buka Seminar & sidang'],
        ['Kapan naskah fisik diserahkan?', "naskah fisik\nnaskah cetak\nkumpul naskah\nprint naskah", 'Semua berkas digital, kecuali naskah fisik yang diserahkan paling lambat H-[[ujian.naskah_hari]] sebelum seminar/sidang.', 'mahasiswa.ujian', 'Buka Seminar & sidang'],
        ['Berapa lama seminar atau sidang berlangsung?', "durasi seminar\nlama sidang\nberapa menit seminar", 'Bawaan prodi [[ujian.durasi_menit]] menit per seminar/sidang.', null, null],
        ['Siapa yang mengisi nilai seminar dan sidang?', "nilai seminar\nsiapa isi nilai\nnilai sempro dimana\nberita acara", 'Nilai diisi Staf Prodi dari lembar penilaian dosen, lalu dikunci dengan scan berita acara bertanda tangan. Hasil dan nilai tampil di menu Seminar & sidang.', 'mahasiswa.ujian', 'Buka Seminar & sidang'],

        // ── Hasil & revisi
        ['Apa arti hasil Minor, Major, dan Ulang?', "hasil seminar\nrevisi minor major\narti minor\narti major\nhasil ulang", 'Minor = revisi kecil (batas [[revisi.minor_hari]] hari), Major = revisi besar ([[revisi.major_hari]] hari), Ulang = seminar/sidang diulang dengan mendaftar lagi. Revisi diperiksa dan disetujui PU dan PP.', 'mahasiswa.ujian', 'Buka Seminar & sidang'],
        ['Bagaimana mengunggah revisi?', "unggah revisi\nupload revisi\nkirim revisi\nrevisi ke siapa", 'Unggah naskah revisi di menu Seminar & sidang. Revisi hanya diperiksa PU dan PP; setelah keduanya menyetujui, kamu lanjut ke tahap berikutnya.', 'mahasiswa.ujian', 'Buka Seminar & sidang'],
        ['Bagaimana jika revisi melewati batas?', "revisi telat\nlewat batas revisi\nrevisi terlambat", 'Segera selesaikan dan komunikasikan dengan PU dan PP. Pengingat dikirim sebelum batas revisi; keterlambatan bisa memengaruhi skor durasi.', 'mahasiswa.ujian', 'Buka Seminar & sidang'],
        ['Bagaimana jika hasil seminar Ulang?', "seminar ulang\nsempro ulang\nsidang ulang\nharus mengulang", 'Daftar kembali pada periode berikutnya. Konsultasikan dulu perbaikannya dengan PU dan PP.', 'mahasiswa.ujian', 'Buka Seminar & sidang'],

        // ── Jalur publikasi
        ['Bagaimana alur jalur publikasi?', "jalur publikasi\nsidang dengan artikel\nskripsi jurnal\nalur publikasi", 'Jalur publikasi: saat Sempro lampirkan komitmen publikasi (Lamp. 20). Setelah Sempro, tulis artikel (ACC PU & PP), kirim ke jurnal, dan catat di menu Artikel. Setelah diterima (wajib LoA), daftar Sidang [[sidang.publikasi_min_bulan]]–[[sidang.publikasi_maks_bulan]] bulan setelah Sempro. Tidak ada Semhas.', 'mahasiswa.artikel', 'Buka Artikel'],
        ['Apa itu LoA dan di mana mengunggahnya?', "loa\nletter of acceptance\nunggah loa\nartikel diterima", 'LoA (Letter of Acceptance) adalah surat penerimaan artikel dari jurnal. Catat status artikel "diterima" dan unggah LoA di menu Artikel; setelah itu kamu bisa lanjut ke Sidang.', 'mahasiswa.artikel', 'Buka Artikel'],
        ['Jurnal apa yang diterima untuk jalur publikasi?', "jurnal sinta\nperingkat jurnal\njurnal apa saja\nsinta berapa", 'Pilih peringkat jurnal yang tersedia di formulir menu Artikel, sesuai Panduan Skripsi. Diskusikan jurnal tujuan dengan PU dan PP.', 'mahasiswa.artikel', 'Buka Artikel'],
        ['Artikel saya ditolak jurnal', "artikel ditolak\nreject jurnal\nganti jurnal", 'Catat status ditolak di menu Artikel, perbaiki bersama pembimbing, lalu kirim ke jurnal lain dan catat pengiriman barunya.', 'mahasiswa.artikel', 'Buka Artikel'],
        ['Bisakah pindah jalur reguler ke publikasi atau sebaliknya?', "pindah jalur\nganti jalur publikasi\nubah jalur reguler\nboleh pindah ke publikasi", 'Bisa, ajukan pindah jalur di halaman Skripsi. Perlu persetujuan PU, PP, dan Koordinator Skripsi. Pindah ke publikasi wajib melampirkan komitmen publikasi (Lamp. 20). Tidak bisa saat ujian sedang berjalan atau sudah tahap Sidang.', 'mahasiswa.skripsi', 'Buka Skripsi'],

        // ── Nilai & kelulusan
        ['Bagaimana nilai akhir skripsi dihitung?', "bobot nilai skripsi\nperhitungan nilai akhir\nnilai skripsi dari mana", "Jalur reguler: Sempro 20% + Semhas 20% + Sidang 30% + durasi 30%.\nJalur publikasi: Sempro 20% + artikel 25% + Sidang 25% + durasi 30%.", null, null],
        ['Apa itu nilai durasi?', "nilai durasi\nskor durasi\nlama skripsi pengaruh nilai", 'Durasi dihitung dari Sempro sampai Sidang. Skor: ≤ 6 bulan 100, 6–12 bulan 74, 12–18 bulan 59, > 18 bulan 40. Bobotnya 30% nilai akhir.', null, null],
        ['Apa yang dilakukan setelah Sidang?', "setelah sidang\nadministrasi akhir\nberkas akhir\nyudisium\nunggah naskah final", 'Selesaikan revisi Sidang sampai disetujui PU dan PP, lalu unggah berkas administrasi akhir (naskah final PDF & Word, lembar pengesahan, kode program) dan abstrak. Staf memeriksa lalu mengesahkan kelulusan.', 'mahasiswa.ujian', 'Buka Seminar & sidang'],
        ['Kapan saya dinyatakan lulus?', "kapan lulus\nstatus lulus\nlembar nilai\nnilai akhir keluar", 'Setelah staf mengesahkan berkas administrasi akhir. Nilai akhir dan lembar nilai ber-QR tampil di sistem dan status kamu menjadi lulus.', null, null],
        ['Bagaimana memastikan dokumen SIMTAMA asli?', "verifikasi dokumen\ncek qr\ndokumen asli\nscan qr acc\nfungsi qr di dokumen\nqr pada lembar acc dan berita acara untuk apa", 'Pindai QR pada lembar ACC, berita acara, atau lembar nilai. QR membuka halaman verifikasi SIMTAMA yang menampilkan data aslinya.', null, null],
        ['Di mana melihat skripsi yang sudah lulus?', "arsip skripsi\ncontoh skripsi\njudul skripsi lama\ncari skripsi kakak tingkat", 'Buka Arsip skripsi di beranda. Kamu bisa mencari berdasarkan judul, abstrak, nama, atau pembimbing, dan menyaring per KBK serta tahun.', 'arsip', 'Buka Arsip skripsi'],

        // ── Akun & aplikasi
        ['Bagaimana mendapatkan akun SIMTAMA?', "buat akun\ndaftar akun\nbelum punya akun\nregistrasi simtama", 'Akun mahasiswa dibuat sendiri dengan memindai QR yang ditayangkan saat sosialisasi skripsi. Bila tidak hadir, hubungi Staf Prodi.', null, null],
        ['Saya lupa kata sandi', "lupa password\nreset sandi\ntidak bisa masuk\nlupa pw", 'Gunakan "Lupa kata sandi" di halaman masuk bila akun kamu memiliki email. Bila tidak, hubungi Staf Prodi untuk mengatur ulang sandi.', null, null],
        ['Akun saya nonaktif atau tidak bisa masuk', "akun nonaktif\nakun diblokir\nakun terkunci\ngagal login", 'Akun yang dinonaktifkan atau belum ditinjau staf tidak bisa dipakai. Hubungi Staf Prodi. Bila salah memasukkan data berkali-kali, tunggu 15 menit lalu coba lagi.', null, null],
        ['Bagaimana mengganti kata sandi, email, atau nomor HP?', "ganti password\nubah sandi\nganti email\nganti nomor hp\nubah profil", 'Buka Profil, lalu ubah data atau kata sandi kamu.', 'profile.edit', 'Buka Profil'],
        ['Bagaimana mengganti foto profil?', "ganti foto\nfoto profil\nunggah foto\nfoto wajib", 'Buka Profil lalu unggah foto baru. Foto profil wajib bagi mahasiswa.', 'profile.edit', 'Buka Profil'],
        ['Saya mahasiswa angkatan lama (transisi), bagaimana?', "mahasiswa transisi\nangkatan lama\nskripsi sudah jalan sebelum simtama\ndata lama", 'Mahasiswa transisi mendaftar lewat QR khusus saat sosialisasi transisi (atau dibuatkan akun oleh staf), lalu melengkapi riwayat skripsi di menu Riwayat transisi untuk diverifikasi. Mahasiswa transisi wajib lulus Kompre sebelum daftar Sidang.', null, null],
        ['Bagaimana mengaktifkan notifikasi di HP?', "notifikasi hp\npasang aplikasi\npush notifikasi\ninstall simtama", 'Buka SIMTAMA di HP, pasang ke layar utama (Tambahkan ke layar utama), lalu tekan "Aktifkan notifikasi" di beranda atau profil.', 'profile.edit', 'Buka Profil'],
        ['Saya tidak menerima notifikasi', "notifikasi tidak masuk\nemail tidak masuk\ntidak dapat notif", 'Cek lonceng notifikasi di SIMTAMA dan folder spam email. Pastikan email di Profil benar, dan aktifkan notifikasi di HP bila ingin pemberitahuan langsung.', 'notifikasi.index', 'Buka Notifikasi'],
        ['Berapa ukuran maksimal unggahan?', "ukuran file maksimal\nbatas upload\nfile terlalu besar\nmaksimal mb", 'Batas umum [[penyimpanan.maks_mb]] MB per berkas; beberapa berkas punya batas dan format sendiri yang tertulis di samping tombol unggah. Kompres PDF bila terlalu besar.', null, null],
        ['Format berkas apa yang diterima?', "format file\nharus pdf\nboleh word\nformat unggahan", 'Sebagian besar berkas berformat PDF. Format yang diterima tertulis di setiap syarat berkas (mis. Word untuk naskah, ZIP untuk sistem).', null, null],
        ['Bagaimana menghubungi Staf Prodi?', "kontak staf\nnomor prodi\nemail prodi\nalamat prodi\nhubungi admin", 'Staf Prodi Informatika: [[prodi.alamat]]. Hari kerja staf Senin–Kamis.', null, null],
        ['Apa itu SIMTAMA?', "simtama itu apa\nkegunaan simtama\naplikasi apa ini", 'SIMTAMA (Sistem Informasi Tugas Akhir Mahasiswa) mengelola skripsi Prodi Informatika UNIB dari Kompre, judul, bimbingan, seminar, sidang, sampai kelulusan.', null, null],
        ['Mahasiswa transisi bisa memperbarui SKS dan IPK?', "transisi update sks\nsks transisi salah\nperbarui ipk transisi\nmahasiswa transisi data akademik\nsks riwayat transisi sudah berubah", 'Bisa. Setelah riwayat skripsimu disahkan, buka menu Data akademik, tekan Perbarui data, isi SKS, IPK, nilai D/E, dan unggah transkrip terbaru. Angka baru dipakai untuk syarat ujian setelah disahkan Dosen PA. Selama menunggu, pendaftaran ujianmu tidak diblokir.', 'mahasiswa.akademik', 'Buka Data akademik'],
    ];

    public function run(): void
    {
        if (DB::table('faq')->exists()) {
            return;
        }
        $this->tambahBaru();
    }

    /** Menambah FAQ bawaan yang belum ada (menurut pertanyaan) dan memperbarui FAQ bawaan yang belum pernah diubah staf. */
    public function tambahBaru(): void
    {
        $ada = DB::table('faq')->get(['id', 'pertanyaan', 'created_at', 'updated_at'])->keyBy(fn ($r) => mb_strtolower($r->pertanyaan));
        foreach (self::DATA as [$tanya, $variasi, $jawab, $rute, $label]) {
            $data = ['variasi' => $variasi, 'jawaban' => $jawab, 'rute' => $rute, 'label_rute' => $label, 'updated_at' => now()];
            $r = $ada[mb_strtolower($tanya)] ?? null;
            if (! $r) {
                DB::table('faq')->insert($data + ['pertanyaan' => $tanya, 'publik' => true, 'aktif' => true, 'created_at' => now()]);
            } elseif ((string) $r->created_at === (string) $r->updated_at) {
                DB::table('faq')->where('id', $r->id)->update($data + ['created_at' => $data['updated_at']]);
            }
        }
    }
}
