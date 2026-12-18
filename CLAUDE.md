# SIMTAMA — catatan untuk agen/pengembang

Sistem Informasi Tugas Akhir Mahasiswa, Prodi Informatika Universitas Bengkulu.
Bahasa antarmuka & penamaan domain: **Bahasa Indonesia** (model `Mahasiswa`, `Dosen`, `Pengumuman`, dst).

## Stack
Laravel 13, PHP 8.3+, Livewire 4 (komponen class di `app/Livewire`, view di `resources/views/livewire`),
Tailwind 3 (warna `navy` #151B54 + `gold`), MySQL 8 (tes pakai SQLite memory), spatie/laravel-permission.
Hosting harus portabel: **tanpa Redis/daemon**. Queue & cache = database, satu cron `schedule:run`.

## Konsep penting
- Peran akun = enum `App\Enums\Peran` (spatie role). Peran kontekstual (PA, PU/PP, penguji) diturunkan dari data, bukan role.
- Izin = enum `App\Enums\Izin`; peta peran→izin di `Izin::perPeran()`, disinkron oleh `PeranIzinSeeder`. Admin lolos semua via `Gate::before`.
- Registrasi mandiri hanya untuk mahasiswa lewat QR sesi pendaftaran (lihat Akun massal). Akun lain dibuat staf/admin atau otomatis dari data master (`App\Services\AkunOtomatis`), selalu dengan `must_change_password`.
- Pengaturan admin: `App\Support\Pengaturan` (tabel `settings`, default di `Pengaturan::DEFAULTS`), helper `pengaturan('kunci')`.
- Dua kalender kerja (staf & dosen) + hari libur: `App\Support\KalenderKerja`. Periode daftar: `App\Support\PeriodePendaftaran`.
- Berkas: selalu lewat `App\Services\PenyimpananBerkas`. Tiap baris `berkas` menyimpan `disk`; disk aktif untuk unggahan baru dipilih admin. Daftar disk di `config/simtama.php`.
  Kredensial cloud diisi admin di Pengaturan → Penyimpanan (`App\Support\KredensialPenyimpanan`, terenkripsi APP_KEY di `settings`), menimpa `.env` saat runtime lewat `terapkan()`. Disk cloud baru wajib lolos "Uji koneksi" (`penyimpanan.uji_ok.{disk}`) sebelum dijadikan aktif.
  Google Drive = banyak akun Gmail pribadi bergiliran (`App\Services\LayananDrive`, tabel `akun_drive`, refresh token terenkripsi): admin menekan "Hubungkan akun Google" (`DriveController`, Socialite, scope `drive.file`, callback tetap `/drive/callback`),
  tiap akun = disk `gdrive_{id}` (didaftarkan `LayananDrive::daftarkanDisk` dari `KredensialPenyimpanan::terapkan`, driver `google` dengan `akun_id`, root = folder SIMTAMA milik akun lewat opsi `sharedFolderId`).
  Disk aktif `gdrive` = kumpulan: `PenyimpananBerkas::tulis` memilih `akunUnggah()` (urutan, ikut giliran, tanpa galat, di bawah ambang `drive.ambang` %), `catatPakai` menambah kuota lokal (dicek ulang dari Google tiap 6 jam);
  tidak ada akun / Google gagal → disimpan di `berkas_lokal` + admin dikabari. Berkas mahasiswa di `berkas/{angkatan}/{NIM}/{jenis}/`. Akun yang masih menyimpan berkas tidak bisa diputus (keluarkan dari giliran saja).
- Cadangan database: `App\Services\CadanganDatabase` (dump SQL PHP murni MySQL/SQLite, tanpa isi tabel `TANPA_ISI`, zip AES-256 bila sandi `cadangan.sandi` diisi, storage/app/cadangan + salinan `backup/` di akun Drive giliran),
  tabel `cadangan`, pengaturan `cadangan.aktif/jam/simpan/ke_drive` (kartu di halaman Penyimpanan, skema `penyimpanan`), scheduler harian pada `cadangan.jam`, unduh admin `pengaturan.cadangan.unduh`.
- Kesehatan sistem `/admin/kesehatan` (`Livewire\Admin\Kesehatan`, admin): cron terakhir, antrean & gagal (coba ulang/buang), penyimpanan & kuota Drive, cadangan, versi/ekstensi PHP, galat terbaru laravel.log, cek keutuhan log; lencana admin dari `Tugas::masalahSistem()`.
  Kartu pengaturan tertanam (`Pengaturan\Aturan`) memeriksa izin per halaman (seminar = kelola-ujian, penyimpanan = kelola-penyimpanan, lainnya kelola-pengaturan).
- Aturan prodi = pengaturan admin, bukan config/kode (prinsip Agung 2026-12-17): nilai awal di `Pengaturan::DEFAULTS` (KBK `kbk.daftar`, rubrik `rubrik.*`, `publikasi.peringkat`,
  `nilai_akhir.bobot/durasi`, kuota, syarat pembimbing `pembimbing.*`, kuorum `ujian.kuorum_luring`, bobot Kompre, `tawaran.maks_minat`, login, laporan). Halaman pengaturan dibentuk dari
  `App\Support\SkemaPengaturan::HALAMAN` (halaman → kartu → isian bertipe) oleh `Livewire\Pengaturan\Aturan` (simpan per kartu, "Kembalikan ke bawaan" = `Pengaturan::kembalikan`),
  dipakai halaman Akademik & KBK / Judul & bimbingan / Akun & login dan disisipkan di Umum & Nilai. Aturan baru: tambahkan kunci di DEFAULTS + isian di skema, baca dengan `pengaturan()`.
  Tidak berlaku surut: rubrik disalin ke `ujian.rubrik` saat kuorum terpenuhi (`LayananUjian::rubrikUjian`), nilai akhir disimpan di `skripsi.rincian_nilai` saat disahkan.
  Yang tetap di config/.env hanya infrastruktur/rahasia + taksonomi jabatan.
- Kuota bimbingan: `App\Services\BebanBimbingan` (pengaturan `kuota.mode` jumlah|persen dibulatkan ke bawah, `kuota.pu`/`kuota.pp` terpisah, `kuota.berlaku` homebase|semua,
  `kuota.pengecualian` per dosen). `kuota(dosen, peran)` null = tanpa batas; penuh PU tidak menutup PP. Hanya bimbingan aktif yang dihitung.
- Log sistem (khusus admin, izin `lihat-log-sistem`): `App\Models\LogSistem::catat(modul, aksi, keterangan, subjek, sebelum, sesudah, data)`, tabel `log_sistem` tanpa FK,
  tidak bisa diubah/dihapus (model melempar exception), rantai hash `hash_sebelum`/`hash` + `cekKeutuhan()`, kunci rahasia disamarkan (`LogSistem::RAHASIA`).
  Sumber: trait `App\Models\Concerns\DicatatLog` di model penting (buat/ubah/hapus, `$modulLog`), `App\Listeners\CatatLogSistem` (login/gagal/keluar/reset, email/push, tugas terjadwal & antrean gagal,
  waktu cron terakhir di cache), `Pengaturan::set/kembalikan`, unduh berkas, `LogAdmin::catat` (kini menulis ke log_sistem modul admin; tabel log_admin = arsip lama).
  `LogSistem::tanpa(fn)` mematikan pencatatan model (DemoSeeder, koreksi admin). Tes mematikan pencatatan model (`simtama.log_model`) kecuali `LogSistemTest`.
  Halaman `/admin/log-sistem` (cari, filter, detail sebelum→sesudah, CSV, cek keutuhan), arsip tahunan `simtama:arsip-log` → storage/app/arsip-log.
- Mode pemeliharaan: pengaturan `pemeliharaan.*` (kartu di Umum), middleware `ModePemeliharaan` (hanya admin + halaman masuk; lainnya view `pemeliharaan` 503), login non-admin ditolak.
- Syarat PU/PP di `Dosen::alasanTidakMemenuhi()` dari pengaturan `pembimbing.*` (bawaan Panduan 2026: PU homebase & min. Lektor atau AA+S3; PP min. AA). Kolom `dosen.jabatan`/`pendidikan`.
- Periode bulanan disimpan di tabel `periode` saat pertama dibutuhkan (`Periode::untuk()`), dihitung dari `PeriodePendaftaran`.
- Kompre: `App\Services\LayananKompre` (daftar → Dosen PA → verifikasi staf → penguji/jadwal → nilai 50/50, lulus ≥ pengaturan). Status di enum `StatusKompre`.
- Judul & pembimbing: `App\Services\LayananJudul` (ajukan/revisi/tolak/setujui + tetapkan PU/PP, ganti pembimbing). Tabel `pengajuan_judul`, `skripsi` (enum `TahapSkripsi`), `pembimbing` (riwayat, `aktif`).
- Bimbingan & ACC: `App\Services\LayananBimbingan`. Log per fase (enum `FaseBimbingan`, `Skripsi::faseBimbingan()`), disetujui dosen yang dicatat; ACC butuh log disetujui ≥ `bimbingan.min_log` (gabungan PU+PP).
  ACC berjenjang di `permohonan_acc` + `persetujuan` (peran pu, pp, koord): PU & PP dulu, lalu Koordinator Skripsi. Tolak wajib catatan.
- Seminar/sidang: `App\Services\LayananUjian`, tabel generik `ujian` (jenis sempro|semhas|sidang, `percobaan_ke`), `ujian_dosen` (pu, pp, ketua, anggota + kehadiran, skor rubrik, status revisi), `ujian_berkas`, `kehadiran_audiens`, `revisi_ujian`. Status di enum `StatusUjian`, hasil `HasilUjian`.
  Alur: daftar di periode `ujian` (awal bulan) → staf verifikasi per berkas → Koord. Skripsi tetapkan ketua (syarat PU) & anggota (syarat PP) → staf jadwal lewat papan (lihat Penjadwalan; bentrok dosen/ruang ditolak, dosen tidak bisa = peringatan) → hari-H kuorum ≥ `ujian.kuorum_luring` luring → staf mengisi nilai rubrik tiap dosen (pengaturan `rubrik`, salinan per ujian) → staf mengunci Minor/Major/Ulang + scan BA → revisi disetujui PU & PP → tahap berikutnya. Batal kuorum: daftar ulang memakai berkas valid & penguji lama. Belum valid saat periode tutup → gugur (scheduler harian).
  Syarat berkas = tabel `persyaratan` (diatur di Pengaturan → Syarat, izin `kelola-ujian`), default dari `PersyaratanAwalSeeder`.
  Syarat ber-`kunci` sama ("Cukup unggah sekali", default laporan & sistem PPL/KP) memakai berkas valid terakhir mahasiswa itu (`LayananUjian::berkasTersimpan`):
  saat daftar baris `ujian_berkas` dibuat dengan `berkas_id` yang sama + status valid; tombol unggah mahasiswa nonaktif kecuali staf menolaknya. Satu `berkas` bisa dirujuk banyak ujian, jangan dihapus per ujian.
- Fase 4 (jalur reguler): persetujuan berjenjang umum di `PermohonanAcc::ATURAN` (acc_proposal → Koord. Skripsi; rekomendasi_semhas cukup PU+PP;
  rekomendasi_sidang → Koordinator Prodi, izin `setujui-sidang`, halaman `KoordinatorProdi\RekomendasiSidang`). Jenis dipilih dari tahap (`LayananBimbingan::jenisAcc`).
  `LayananUjian::hambatan/cek(m, jenis)` untuk Sempro/Semhas/Sidang; `jenisUntuk(skripsi)` menentukan ujian di halaman mahasiswa; batas waktu antar-tahap
  (`batasWaktu`) membuat syarat `persyaratan.kondisi = lewat_batas` wajib. Sidang menyimpan `skor_toefl`/`persen_turnitin`. Rubrik dinormalisasi terhadap jumlah bobot.
  Tahap: Sempro ok → Penelitian → (daftar) Semhas → ok → Sidang → ok → RevisiAkhir (administrasi akhir) → Lulus.
- Fase 5 (jalur publikasi): Sempro ok → tahap Artikel. Permohonan `acc_artikel` (PU+PP, log fase artikel) → mahasiswa mencatat pengiriman di `/mahasiswa/artikel`
  (`App\Services\LayananArtikel`, tabel `artikel` + `artikel_riwayat`; peringkat di pengaturan `publikasi.peringkat`). Status diterima wajib LoA → tahap Sidang.
  Sidang publikasi: ≥ `sidang.publikasi_min_bulan` (3) setelah Sempro, lewat `sidang.publikasi_maks_bulan` (6) → syarat lewat_batas; rekomendasi sidang memakai log fase artikel.
  Dosen menilai rubrik sidang + `rubrik.artikel` (Lamp. 30, kode `a_*`) → `ujian.nilai_artikel` = komponen "artikel" nilai akhir (20/25/25/30).
- Perubahan judul (Lamp. 24) & pindah jalur: `App\Services\LayananPerubahan`, permohonan `ganti_judul`/`pindah_jalur` (`PermohonanAcc::PERUBAHAN`, isi di `permohonan_acc.data`,
  tanpa syarat log) PU & PP → Koordinator Skripsi (halaman `koord.acc`), diterapkan di `LayananBimbingan::putuskanAcc` saat disetujui lengkap.
  Ganti judul: skripsi lama `aktif=false, berakhir=ganti_judul`, skripsi baru (`skripsi_asal_id`, PU/PP sama, tahap Proposal) → ACC proposal, Sempro diulang.
  Log: `data.log` baru (dari nol) | lama (log disetujui disalin ke skripsi baru); dipilih mahasiswa, bisa diubah Koordinator Skripsi sebelum ACC (`aturLog`).
  Pindah jalur: skripsi sama; `tahapPindah` Penelitian/Semhas ↔ Artikel; ke publikasi wajib lampiran Lamp. 20. Diblokir bila ujian berjalan/revisi belum selesai, permohonan lain menunggu, atau tahap ≥ Sidang (pindah) / ≥ administrasi akhir.
- Kelulusan: `App\Services\LayananKelulusan` (berkas syarat `untuk = akhir` di tabel `berkas_akhir`, staf periksa, sahkan → nilai akhir dari pengaturan `nilai_akhir.bobot/durasi`
  + huruf `SkalaNilai`, `skripsi.kode_lulus` untuk QR lembar nilai, mahasiswa.status = lulus). Halaman staf `/kelola/kelulusan` (izin `kelola-kelulusan`).
- Mahasiswa transisi: `Skripsi::isTransisi()` (kolom `transisi` null=otomatis/true/false; otomatis bila `data_migrasi` atau `tgl_mulai` < pengaturan `kompre.transisi_sebelum`).
  Kompre: syarat Sempro untuk biasa, syarat Sidang untuk transisi (`LayananUjian::cek`). Halaman staf `/kelola/transisi` (izin `kelola-master`) + impor CSV
  `App\Services\ImporMigrasi` (skripsi langsung ke tahapnya, Sempro/Semhas lama = ujian `data_migrasi` RevisiDisetujui, log kartu kertas opsional). Rekap: `transisiBelumKompre()`.
  Pendaftaran mahasiswa transisi: QR khusus (berganti, `AktivasiAkun::untuk('transisi')`, rahasia `transisi.*`, layar `/kelola/transisi/qr`, publik `/aktivasi-transisi/{kode}`)
  hanya membuat akun (langkah 1) + baris `riwayat_transisi` (draf). Tidak hadir sosialisasi → staf membuat akun di `/kelola/transisi` (`LayananTransisi::buatOlehStaf`, kartu akun).
  Langkah 2–5 (akademik+Kompre, skripsi+PU/PP, tahap terakhir: proposal/Sempro/Semhas/artikel+LoA, ringkasan+pernyataan) di `/mahasiswa/riwayat-transisi`
  (`Mahasiswa\RiwayatTransisi`, draf boleh belum lengkap; aturan per langkah di `LayananTransisi::aturan`, berkas di kolom `berkas` kunci→id, pemilik RiwayatTransisi).
  Verifikasi `/transisi/verifikasi` (`Transisi\Verifikasi`): Koord. Skripsi/staf/admin semua, Dosen PA & PU (isi.pu_id) miliknya; cukup satu; bisa koreksi, kembalikan (catatan), sahkan.
  Sahkan → `ImporMigrasi::bentuk` (skripsi `transisi=true`, ujian lama + penguji + scan BA; revisi belum selesai = ujian Selesai + PU/PP menunggu), Kompre lama `catatLama`, artikel/LoA.
  Selama belum sah (`Mahasiswa::menungguRiwayat`) judul diblokir; Kompre tidak diblokir tahap skripsi (ikut periode akhir bulan).
- Data akademik mahasiswa reguler: `App\Services\LayananAkademik` (tabel `data_akademik`, riwayat; `mahasiswa.ada_de`). Mahasiswa mengisi SKS/IPK/D-E + transkrip di `/mahasiswa/data-akademik`,
  disahkan di `/data-akademik/pengesahan` (`Akademik\Pengesahan`): Dosen PA kapan saja (sah / betulkan lalu sah, isian asli di `isian_awal` / kembalikan), Koord. Skripsi/Koord. Prodi/staf/admin
  hanya setelah `akademik.batas_pa_hari` hari kerja dosen (atau tanpa PA); scheduler harian `ingatkanLewatBatas`. Saat sah angka disalin ke `mahasiswa.sks_lulus/ipk/ada_de` (yang dibaca syarat ujian).
  `hambatan()` dipakai `LayananKompre::hambatan` & `LayananUjian::cek/hambatan`: menunggu, belum ada data sah, ada D/E, atau data sah lebih lama dari Kompre/ujian terakhir (wajib diperbarui).
  Mahasiswa transisi: `berlaku()` = false (tidak pernah memblokir ujian), tetapi `bisaPerbarui()` setelah riwayat transisi sah → halaman & menu Data akademik khusus pembaruan (angka riwayat tampil sebagai data sah terakhir), alur pengesahan sama; angka sah baru menggantikan angka riwayat. Hambatan SKS/IPK di halaman Kompre/ujian memberi tombol "Perbarui data akademik".
  `config('simtama.akademik_wajib_sah')`, dimatikan di `Tests\TestCase` kecuali `DataAkademikTest`.
- Jadwal, kontak & pengumuman dosen: `App\Services\LayananKontakDosen`. Kolom `dosen.kontak_email/kontak_wa/wa/kontak_jam/kontak_catatan` + masa tidak tersedia `cuti_dari/cuti_sampai/cuti_ket`
  (beda dari `kesediaan_dosen` per slot untuk jadwal ujian), tabel `jadwal_bimbingan` (hari ISO, jam, tempat), `pengumuman_dosen` + `pengumuman_dosen_penerima` (penerima ditetapkan saat dibuat; sasaran semua|skripsi|wali|pilih).
  Dosen mengatur di `/dosen/jadwal` (`Dosen\JadwalKontak`), staf untuk dosen lain di `/master/dosen/{dosen}/jadwal`. Dilihat (`bolehLihat`) mahasiswa bimbingan PU/PP skripsi aktif + mahasiswa wali PA,
  staf, admin, semua dosen; dosen berperan Koordinator Skripsi/Koordinator Prodi (`jabatan()`) terbuka untuk semua mahasiswa; tidak publik. Mahasiswa: `/mahasiswa/dosen` (`x-kartu-dosen`, tombol wa.me/mailto dengan pesan dari templat `kontak.templat_wa/templat_email` atau `dosen.templat_wa/templat_email`, `isiTemplat`: {dosen} {nama} {npm} {judul} {peran}, bagian [ ] hilang bila isian kosong) + kartu "Dari pembimbing" di beranda; dosen/staf: `/direktori-dosen`, `/profil-dosen/{dosen}`.
- Judul tawaran dosen: `App\Services\LayananTawaran` (tabel `tawaran_judul`, `minat_tawaran`). Dosen yang lolos `BebanBimbingan::alasanTidakBisa(pu)` menawarkan judul di `/dosen/tawaran`.
  Status `tawaran_judul.status` draf → menunggu → tayang / dikembalikan (`catatan_acc`): ACC Koordinator Skripsi di `/koordinator/tawaran` (`Koordinator\AccTawaran`, lencana di `Tugas`), termasuk tawaran miliknya sendiri.
  Setelah tayang: ubah kuota/deskripsi/syarat langsung berlaku, ubah judul/KBK kembali menunggu. `scopeTampil` = terbuka + tayang.
  Mahasiswa melihat di `/mahasiswa/tawaran-judul` (juga beranda publik tanpa tombol); "Berminat" hanya bila lulus Kompre, tanpa skripsi aktif & lolos syarat KBK tawaran itu, maks pengaturan `tawaran.maks_minat` menunggu (boleh di luar periode judul); tawaran penuh tetap tampil, tombol nonaktif.
  Dosen memilih peminat → minat lain mahasiswa itu batal, sisa peminat ditolak bila penuh → mahasiswa ke `/mahasiswa/skripsi?dariTawaran=id` (formulir terisi, usul PU = dosen, `pengajuan_judul.tawaran_judul_id`) → Koordinator Skripsi seperti biasa.
- Syarat KBK (Agung 2026-12-17): `App\Services\SyaratKbk` — boleh memilih KBK bila lulus ≥ `kbk.min_mk` MK pilihan ber-KBK itu dengan nilai ≥ `kbk.nilai_min` (huruf dari `SkalaNilai`); MK multi-KBK dihitung untuk semua; transisi tidak terkena.
  Master `mk_pilihan` (kode, nama, sks, kbk JSON) di `/kelola/mk-pilihan` (`Staf\MkPilihan`, izin kelola-master|putuskan-judul, CRUD + CSV `kode;nama;sks;kbk` dengan KBK dipisah `|`), contoh awal `MkPilihanAwalSeeder` (dipanggil migrasi).
  Mahasiswa mengisi nilai MK pilihan di formulir Data akademik (`data_akademik.mk_pilihan`), disalin ke `mahasiswa.mk_pilihan` saat disahkan. Pengecualian per mahasiswa+KBK oleh Koord. Skripsi (tabel `pengecualian_kbk`, tab di halaman yang sama, log aksi pengecualian).
  Formulir judul menonaktifkan KBK yang belum memenuhi (beserta alasan); `LayananJudul::ajukan` menolak (error `kbk`). `config('simtama.syarat_kbk')` dimatikan di `Tests\TestCase`.
- Syarat & periode pengajuan judul: `LayananJudul::hambatan(m, periode, kbk)` juga memeriksa data akademik sah (`judul.wajib_akademik_sah`), SKS minimal (`judul.sks_min`), syarat KBK, dan periode.
  Periode judul (`periode.judul.aktif`, `periode.judul.hari_awal_bulan` hari kerja staf pertama tiap bulan) memakai tabel `periode` jenis `judul` (`PeriodePendaftaran::judul`, `Periode::dibukaUntuk/berikutnyaUntuk`), `pengajuan_judul.periode_id`;
  perbaikan (revisi) kapan saja. Halaman `/kelola/periode-judul` (`Staf\PeriodeJudul`, izin kelola-ujian|putuskan-judul) + buka darurat jenis judul. Scheduler 07:05 `kabariPeriode` (hari buka → mahasiswa yang bisa mengajukan, hari tutup → Koord. Skripsi; sekali lewat `pengingat_tenggat`).
  `config('simtama.periode_judul')` dimatikan di `Tests\TestCase`. Kolom status akun di `users` = `is_active` (bukan `aktif`).
- Absen audiens QR (opsional, nonaktif default): `App\Services\HadirQr`. Diizinkan di pengaturan `ujian.qr_audiens` (halaman Syarat), staf menyalakan per seminar
  di hari-H (`ujian.qr_aktif`, rahasia baru tiap dinyalakan). Kode = HMAC(rahasia, slot `ujian.qr_detik`), sah 2 slot ke belakang; halaman `/hadir/{ujian.kode}/{kode}`
  (`Mahasiswa\Hadir`) → "Saya hadir" → `tambahAudiens(..., 'qr')`. QR memakai APP_URL, jadi APP_URL harus alamat yang bisa dibuka dari HP.
- Pengingat tenggat: `App\Services\LayananPengingat` (scheduler 07:15): batas revisi (ujian Selesai Minor/Major + `batas_revisi`) dan batas Semhas/Sidang (`LayananUjian::batasWaktu`, dilewati bila ujian itu sudah didaftarkan),
  ke mahasiswa + PU/PP pada H-n pengaturan `pengingat.hari` (bawaan [14, 3], diatur di kartu Batas revisi; kosong = mati). Sekali per H-n lewat tabel `pengingat_tenggat` (kunci jenis:id:batas:hari); scheduler terlewat → hanya yang terdekat dikirim.
- Fitur pintar lokal (tanpa layanan luar): `App\Support\TeksIndonesia` (kata dasar Sastrawi + stopword + `KATA_UMUM` judul, TF-IDF, cosine). Kolom `token` (kata dasar judul) di `skripsi`, `pengajuan_judul`, `tawaran_judul`, `arsip_judul`
  diisi trait `PunyaTokenJudul` saat judul berubah (update lewat query builder tidak mengisinya; `KemiripanJudul` menghitung ulang bila null).
  Cek kemiripan judul: `App\Services\KemiripanJudul` terhadap skripsi berjalan/lulus + pengajuan menunggu + arsip judul lama (`/kelola/arsip-judul`, impor CSV judul;nama;npm;tahun, izin kelola-master);
  tampil mulai pengaturan `kemiripan.ambang` (40%), merah mulai `kemiripan.merah` (70%), diatur di Nilai & revisi. Komponen `x-judul-mirip` di formulir judul/ganti judul mahasiswa (tanpa nama) dan halaman Koordinator Skripsi (dengan nama).
  Saran dosen `App\Services\RekomendasiDosen` (saran, bukan keputusan; komponen `x-saran-dosen` + metode `pakaiSaran`): `pembimbing()` = kemiripan dengan judul yang pernah dibimbing/ditawarkan + KBK sama, hanya yang lolos `BebanBimbingan::alasanTidakBisa` & tidak cuti
  (formulir judul mahasiswa + Koordinator Skripsi); `penguji()` = sama, lolos `alasanPenguji`, tidak cuti 30 hari ke depan/sampai jadwal, tidak berujian lain di tanggal yang sama, dikurangi beban menguji (halaman Penguji).
- Asisten SIMTAMA (chatbot lokal): `App\Services\AsistenSimtama::jawab()` urutan obrolan ringan (salam/terima kasih/siapa pembuat = pengaturan `aplikasi.kredit`) → kalimat dirapikan `App\Support\RapikanTanya` (huruf berulang, singkatan/gaul, klitik -ku, kata pengisi, salah ketik ke `kosakata()` FAQ+aturan+nama dosen, kamus Sastrawi `TeksIndonesia::diKamus`) → kelayakan angka SKS/IPK di kalimat → kontak & medsos prodi (`App\Support\KontakProdi`, pengaturan `prodi.instagram/website/email/telepon/alamat`, juga footer beranda) → kontak dosen (aturan `LayananKontakDosen::bolehLihat`, tombol WA/email) → ide judul (tawaran terbuka + arsip, urut topik) → status pribadi mahasiswa (syarat ujian dari `LayananUjian::cek/hambatan`, tahap, pembimbing+jadwal, batas revisi, periode, Kompre) → FAQ (`faq`, kalimat = pertanyaan + variasi per baris, TF-IDF tanpa `KATA_TANYA` + singkatan `KATA_PENDEK`, cocok ≥ `COCOK`, zona `MUNGKIN_JAWAB` dijawab "Mungkin maksud Anda"; jawaban boleh memuat `[[kunci]]` pengaturan dari `Faq::ANGKA`, FAQ bawaan baru lewat `FaqAwalSeeder::tambahBaru`) → navigasi (`NAVIGASI`, butuh kata "di mana/unggah/buka/…") → belum paham (dicatat di `tanya_tak_terjawab`, digabung per kata dasar).
  Skor FAQ hibrida: `BOBOT_KATA` × TF-IDF + `BOBOT_HURUF` × trigram huruf (Dice), kalimat FAQ ikut dirapikan (`RapikanTanya::FRASA`/`SINGKATAN` = sinonim), dikali faktor cakupan kata yang dikenal; `KATA_LEMAH` saja tidak cukup menjawab.
  Sadar peran: `peranLain` (akun bukan mahasiswa bertanya "pembimbingku" → dijelaskan; dosen: daftar bimbingan/wali), `cariMahasiswa` (nama/NPM, izin lihat-master semua, dosen hanya bimbingan+wali), tombol `/mahasiswa/*` disaring untuk non-mahasiswa, `saranAwal` per peran.
  Percakapan lanjutan: `jawab(..., $konteks)` mengembalikan `konteks` (pertanyaan dirapikan + `ENTITAS`), "kalau semhas?"/"syaratnya?" digabung dengan pertanyaan sebelumnya (`lanjutan`).
  Setiap pertanyaan tercatat di `asisten_log` (jenis, faq_id, umpan balik 👍/👎 `nilai`, `ditangani`; dipangkas > 1 tahun). Set uji akurasi `tests/Fixtures/asisten-uji.php` (ambang 90%) + `asisten-uji-baru.php` (kalimat baru, 80%) di `AsistenUjiTest`; tambahkan kalimat ke sana saat memperbaiki.
  Komponen `Livewire\Asisten` (tombol mengambang) di layout aplikasi + layout publik untuk tamu (hanya FAQ `publik`). FAQ awal `FaqAwalSeeder` (dipanggil migrasi bila kosong). Staf kelola di `/kelola/faq` (`Kelola\FaqIndex`, izin kelola-pengumuman): FAQ, "Coba tanya", belum terjawab & "Kurang tepat" (👎) → "Jadikan FAQ" atau "Tambahkan" ke FAQ yang ada (jadi variasi kalimat), tab Statistik 30 hari.
- Panduan penggunaan (5 lapis): tur interaktif driver.js (`resources/js/tur.js`, langkah di `App\Support\Tur::DAFTAR`: `awal.{peran}` pengenalan login pertama di beranda sekali per akun
  (`users.tur_selesai`, POST `/tur/{kunci}/selesai`), `hal.{route}` tur halaman; selektor CSS `[data-tur=…]` di layout (`menu:{route}`, lonceng, bantuan, asisten, judul, langkah, tugas) atau `teks:Label`;
  langkah yang elemennya tidak ada dilewati; mulai lewat event `tur-mulai` {kunci}, `?tur=kunci`, atau `#tur-auto`). Tombol "?" `x-panel-bantuan` di kepala halaman (artikel dengan `halaman` berisi route aktif + tur halaman).
  Peta alur `/panduan/alur` (`App\Support\PetaAlur`, angka dari pengaturan) + "Kamu di sini" dari `App\Services\LangkahBerikutnya` (juga kartu `x-langkah-berikutnya` di beranda mahasiswa: aksi/tunggu/terkunci + kendala dari hambatan asli;
  `kendala(m, aksi)` dipakai asisten). Pusat Panduan `/panduan` (`Panduan\Pusat`, per peran, PDF per artikel/peran `pdf.panduan` dengan kop) + `/kelola/panduan` (`Kelola\PanduanIndex`, izin kelola-pengumuman):
  model `Panduan` (isi: `1.` langkah, `-` poin, `**tebal**`, `[gambar N]`, `[[kunci]]` pengaturan; gambar = berkas pemilik Panduan; `rute` tombol halaman, `tur` tombol Tunjukkan, `variasi` untuk asisten). Bawaan `PanduanAwalSeeder` (dipanggil migrasi).
  Asisten pemandu: sadar halaman (`Asisten::$halaman` → `konteks.halaman`, `saranAwal(user, halaman)`), aturan `terkunci` ("kenapa tombol … terkunci?" → `LangkahBerikutnya::kendala`, aksi dari kalimat atau `AKSI_HALAMAN`),
  `tunjukkanHalaman`, cara pakai = `cariPanduan` (TF-IDF judul+variasi, `COCOK_PANDUAN`) → jawaban langkah + tombol Tunjukkan (`tunjuk`: kunci, url, sini); FAQ yang yakin tetap menang kecuali kalimat meminta panduan/tunjukkan.
- Arsip skripsi publik: `/arsip` (`Publik\ArsipController`, cari judul/abstrak/nama/pembimbing, frasa utuh atau semua kata dasarnya; filter KBK & tahun) + bagian "Arsip skripsi" di beranda. Skripsi lulus dengan `skripsi.arsip_publik` (staf bisa menyembunyikan di Kelulusan);
  abstrak = `skripsi.abstrak` (diisi mahasiswa saat administrasi akhir) atau `ringkasan`. NPM tidak ditampilkan.
- Kesediaan & penjadwalan seminar: `App\Services\LayananJadwal`. Slot jam `jadwal.slot`, masa pelaksanaan = `jadwal.lama_hari` hari kerja dosen mulai `jadwal.jeda_hari` setelah pendaftaran tutup (`hari(periode)`, `periodeAktif()`), kartu "Jadwal seminar" di halaman Syarat (skema halaman `seminar`).
  Dosen menandai TIDAK bisa (default bersedia) di `/dosen/kesediaan` (`Dosen\Kesediaan`; staf atas nama di `/kelola/kesediaan/{dosen}`): tabel `kesediaan_dosen` (tanggal+jam, jam null = sehari penuh; rutin = `hari_iso` + `berlaku_dari/sampai`), tombol "sudah sesuai" = `konfirmasi_kesediaan` per periode (lencana `perluKonfirmasi`); ubah setelah konfirmasi → staf dikabari. Scheduler 07:10 `kabariKesediaan` (sekali saat periode tutup + pengingat `jadwal.ingat_hari`, kunci di `pengingat_tenggat`). Rekap konfirmasi `/kelola/kesediaan` (`Staf\Kesediaan`).
  Papan `/kelola/jadwal` (`Staf\Penjadwalan`, preferensi mode papan/daftar di `users.preferensi`): kartu `siap()` (status penguji, termasuk yang ditunda), `nilaiSel` hijau/kuning (dosen tidak bisa tapi kuorum, naskah mepet)/merah (bentrok ruang/dosen termasuk draf lain, di bawah kuorum)/abu, `tempatkan` = draf (`ujian.draf_mulai/draf_ruang`), `susunOtomatis` (greedy, sebar beban dosen), `terbitkan` → `LayananUjian::jadwalkan` + `riwayat_jadwal` terbit.
  Ubah jadwal mendadak (`ubah`): pindah (alternatif slot hijau, naskah mepet perlu "Tetap lanjut"), daring/hibrid (`ujian.mode` + tautan), tetap jalan dengan dosen berhalangan (harus kuorum), tunda (kembali ke kartu, `ditunda_at`); wajib alasan, semua dikabari, `ujian.diubah_at` → label "Jadwal diubah" (mahasiswa, dosen, beranda publik), tercatat `riwayat_jadwal` + log sistem. Cetak PDF/CSV `/kelola/jadwal/cetak|ekspor` (`JadwalController`, per semua/hari/dosen). Rekap perubahan di Laporan tab Seminar (`LaporanProdi::perubahanJadwal`, CSV `perubahan`).
  Data lama `dosen_tidak_tersedia` dipindah ke `kesediaan_dosen` oleh migrasi (tabel lama tidak dipakai lagi).
- Rekap & laporan: `App\Services\LaporanProdi` (ringkasan tahap, perlu perhatian = batas antar-tahap lewat/≤30 hari atau tanpa log disetujui > 60 hari,
  ujian per bulan periode, lulusan, kinerja dosen). Tab "Statistik" (`statistik()`: lama skripsi rata-rata/median, sebaran durasi, rata-rata per tahap, `macet()` = tahap tidak maju ≥ 6 bulan, beban dosen vs kuota, `akreditasi()` rekap 5 tahun; CSV `macet`/`akreditasi`), ringkasannya juga kartu di beranda Koordinator Prodi/admin. Halaman `/laporan` (`Livewire\Laporan\Index`) + CSV `/laporan/{jenis}.csv` (pemisah `;` + BOM), izin `lihat-laporan`.
- Batas ukuran unggahan: syarat berkas ujian/akhir pakai `persyaratan.maks_mb` (`Persyaratan::maksKb()`); unggahan lain pakai `App\Support\BatasUnggah::kb('jenis')`
  (jenis di `BatasUnggah::JENIS`, nilai di pengaturan `penyimpanan.maks_per_jenis`, diatur di kartu "Batas ukuran unggahan" halaman Syarat). Kosong = batas umum `penyimpanan.maks_mb`.
- Dosen tanpa akun (mis. luar prodi): `AkunOtomatis::untukDosen()` membuat akun (login NIP/NIDN) saat dosen ditetapkan PU/PP/penguji; ber-email → diarahkan ke "Lupa kata sandi", tanpa email/NIP/NIDN → staf diberi tahu.
- Keputusan prodi 2026-12 (menggantikan alur dosen menilai & ketua mengunci): setelah dijadwalkan staf mencetak BA kosong + lembar penilaian per dosen
  (`/ujian/{ujian}/ba-kosong`, `pdf/ba-kosong`, kop dari pengaturan `prodi.*`, penanda tangan dari akun aktif berperan Koordinator Prodi lewat `App\Support\KoordinatorProdi`). SEMUA nilai diisi staf di halaman hari-H
  (`LayananUjian::nilaiAtasNama`, `ujian_dosen.dinilai_oleh`); hasil dikunci staf dengan scan BA bertanda tangan basah wajib (`kunciOlehStaf`, `ujian.ba_scan_id/dikunci_oleh`).
  PDF `ujian.berita-acara` kini "Rekap nilai". Revisi hanya diperiksa PU & PP (`UjianDosen::PERAN_REVISI`); staf bisa mencatat keputusan revisi dengan scan (`revisiAtasNama`).
  Penguji Semhas/Sidang otomatis = penguji ujian sebelumnya (`ujianSebelumnya`), Koordinator Skripsi bisa mengganti di halaman Penguji.
- Kontrol admin: "Masuk sebagai" pengguna lain (`MasukSebagaiController`, session `penyamar_id`, banner + tombol kembali; tidak bisa ke admin lain/berantai; sandi awal tidak memaksa),
  koreksi data `/admin/koreksi` (`Livewire\Admin\Koreksi`: tahap/jalur/judul skripsi, status/hasil/jadwal ujian, status/nilai Kompre; tanpa notifikasi, wajib alasan),
  semua tercatat di log sistem modul admin (`LogAdmin::catat`, sebelum→sesudah), `/admin/log` dialihkan ke `/admin/log-sistem?modul=admin`. Periode: buka darurat staf (`Staf\BukaDarurat`, `periode.darurat_*`),
  periode dipersingkat menyimpan `periode.batas_proses` agar pendaftar lama tetap diproses (`Periode::untukPendaftar`, gugur memakai `batasProses()`).
- Reset sandi oleh staf/admin (tunggal & massal): `App\Support\SandiReset::terapkan` = tanggal lahir ddmmyyyy (mahasiswa `tgl_lahir`, dosen 8 digit awal NIP yyyymmdd), tanpa tanggal sah = kode acak.
  Kartu akun/CSV menulis `SandiReset::KETERANGAN`, bukan sandinya. `users.sandi_sementara_sampai` = sekarang + pengaturan `akun.sandi_sementara_hari` (3); lewat → login ditolak, dihapus saat sandi diganti (sandi baru wajib beda).
  Login: salah sandi dihitung per akun (`LoginRequest::throttleKey`, pengaturan `akun.login_maks_salah` kali → kunci `akun.login_kunci_menit` menit), bukan per IP.
- Akun belum terdata: akun berperan Mahasiswa/Dosen wajib punya baris `mahasiswa`/`dosen` (menu & halaman membacanya). `App\Support\AkunTerdata` (`kurang/belum/saring/jumlah`). Formulir Akun pengguna (`Akun\Index`) menampilkan isian data master sesuai peran (mahasiswa: NPM = username, angkatan dari NPM, PA, tgl lahir; dosen: NIP/NIDN, gelar, homebase/instansi, jabatan, pendidikan), menautkan baris master tanpa akun dengan NPM/NIP sama, menolak yang sudah milik akun lain, satu transaksi + log `tautkan_master`. Lencana/filter "Belum terdata" + tombol Lengkapi, tugas staf "Akun belum terdata", kartu `x-belum-terdata` di beranda akun itu, aturan asisten `belumTerdata`.
- Akun massal: impor CSV bisa membuat akun (sandi sementara → `App\Support\KartuAkun` di sesi → `/akun/kartu` cetak + CSV), sandi massal untuk akun
  belum aktif tanpa email (halaman Akun), undangan email lewat antrean `users.undangan_antri_at` dikirim scheduler `AkunOtomatis::kirimAntrean`
  maks `email.undangan_per_jam` (broker sandi `undangan`, 7 hari). Pendaftaran mandiri mahasiswa lewat QR saat sosialisasi (`AktivasiAkun::daftar`, layar staf `/kelola/aktivasi`,
  publik `/aktivasi/{kode}`): HMAC per `aktivasi.qr_detik`; mahasiswa mengisi NPM, nama, email, HP, Dosen PA (dropdown dosen aktif homebase), data verifikasi
  `aktivasi.verifikasi` (tgl_lahir | nik4), foto, sandi. NPM/nama dirapikan `App\Support\FormatData` (pola NPM & angkatan di `config('simtama.npm')`, juga dipakai form/impor staf).
  NPM yang sudah ada di master dengan data verifikasi harus cocok; sekali per NPM (`users.diaktifkan_at`); 5 salah = kunci 15 menit.
  Staf meninjau `mahasiswa.daftar_mandiri_at` tanpa `ditinjau_at` (Sesuai / Nonaktifkan) di layar yang sama.
- Foto profil: `App\Services\FotoProfil` (browser memotong/atur posisi lewat komponen `x-unggah-foto` tanpa Alpine, server selalu mengompres ulang ke JPEG 600×600 q78 ≈ 40–70 KB),
  `users.foto_id` → `berkas` (folder `foto`, pemilik User), tampil lewat `/foto/{uuid}` dengan salinan lokal `storage/app/foto-cache`. Avatar `x-avatar` (tampil di data master/akun; `ubah` = tautan ke `/akun/{user}/foto`, staf/admin mengganti/menghapus foto akun lain, tercatat di log sistem aksi ganti_foto, foto admin hanya oleh admin).
  Wajib untuk mahasiswa (`config('simtama.foto_wajib_mahasiswa')`): aktivasi QR mewajibkan foto, middleware `PastikanAkunAktif` mengarahkan mahasiswa tanpa foto ke profil. Tes mematikannya di `Tests\TestCase`.
- Akses unduh berkas privat: `Berkas::bolehDilihat()` menurut pemiliknya (Ujian, Skripsi, Mahasiswa, Persyaratan).
- PDF: barryvdh/laravel-dompdf (view di `resources/views/pdf`). SEMUA surat/dokumen wajib kop & huruf seragam (aturan prodi, sama persis dengan BA resmi): `@include('pdf.partials.gaya')` (Times New Roman, hitam) + `@include('pdf.partials.kop')` (`App\Support\KopSurat`: logo kiri, 6 baris dari pengaturan `prodi.*`, garis ganda; logo unggahan admin `prodi.logo_kop` → storage/app/kop/logo.*, bawaan public/img/logo-unib-hd.png). Contoh di Pengaturan → Umum (`pengaturan.kop`). Hanya karakter Latin-1 di PDF (font Times bawaan dompdf).
  QR lewat `App\Support\KodeQr::dataUri()` (chillerlan/php-qrcode, perlu ekstensi GD). Verifikasi publik `/verifikasi/{kode}` (ACC proposal atau berita acara ujian).
- Notifikasi: `App\Notifications\Pemberitahuan` (database langsung + email lewat antrean bila ada email + push bila user punya langganan). Lonceng di layout, halaman `/notifikasi`.
- PWA + push: `public/manifest.webmanifest`, `public/sw.js` (offline untuk navigasi GET, push, klik notifikasi → `data.url`), ikon `public/img/ikon-*.png`, `x-meta-pwa` di semua layout.
  Push lewat laravel-notification-channels/webpush (tabel `push_subscriptions`, `User` pakai `HasPushSubscriptions`). Kunci VAPID `App\Support\KunciPush`: .env bila diisi, selain itu dibuat sekali
  & disimpan di pengaturan `push.vapid` (privat terenkripsi), dipasang ke config sebelum `WebPushChannel` dibuat. Opt-in per perangkat lewat `x-tombol-push` + `resources/js/push.js`
  (POST/DELETE `/push/langganan`, sinkron ulang ke akun yang sedang masuk); langganan kedaluwarsa dihapus otomatis oleh paket. Wajib HTTPS (kecuali localhost).
  Pasang aplikasi (HP & desktop): manifest tanpa orientation + `shortcuts` (ikon `public/img/pintasan-*.png`, `/dashboard?tanya=1` membuka Asisten) + `screenshots` wide/narrow (`public/img/layar-*.webp`).
  `resources/js/pasang.js` (diimpor app.js, entri Vite sendiri untuk layout publik): `beforeinstallprompt` → 1 klik (Chromium), iPhone/iPad & Safari Mac → modal `x-petunjuk-pasang`, lainnya/terpasang → disembunyikan.
  Tombol `x-tombol-pasang` jenis ikon/ikon-gelap (bar atas, kepala halaman, beranda publik), menu (menu profil), banner (beranda, bisa ditutup, localStorage).
- Jarak aman iPhone (PWA, status bar `black-translucent` + `viewport-fit=cover` di semua layout): utilitas `pt-aman`/`pb-aman`/`px-aman`/`px-aman-isi`/`bar-aman` (bar atas HP)/`top-bar-aman`/`bawah-aman`/`kanan-aman` di `resources/css/app.css` (env(safe-area-inset-*)). Elemen fixed/sticky baru di tepi layar wajib memakainya.
- Tombol Kembali + jejak halaman di kepala `layouts.app`: `App\Support\Navigasi::untuk` (halaman menu sidebar akun itu = tanpa Kembali, jejak grup › halaman; turunan → induk dari `Navigasi::induk()` (string atau closure → route / [route, param]); halaman lain → Beranda). Halaman turunan baru: tambahkan induknya di peta itu, jangan membuat tautan kembali sendiri di view.
- Halaman mahasiswa/dosen tidak memakai role middleware: komponen mengecek `user->mahasiswa`/`user->dosen` (403 bila tidak ada).
- Menu samping: `App\Support\Menu` (grup per peran, satu rute hanya muncul sekali: kemunculan pertama menang). Grup bisa dilipat (bukan "Utama"), status lipat per akun di `users.preferensi.menu_tutup`
  (POST `/preferensi/menu`), grup berisi halaman aktif selalu terbuka, lipatan menampilkan jumlah lencana. Asisten: tombol bulat kecil, memudar saat menggulir/mengetik/ada modal, bisa disembunyikan ke tab tepi kanan
  (localStorage `asisten.sembunyi`); di HP aplikasi tombol mengambang disembunyikan, dibuka dari bar atas / laci ("Tanya SIMTAMA") lewat event `asisten-buka`.
- Masuk dengan Google: `App\Support\KlienGoogle` (client OAuth di pengaturan `google.oauth` terenkripsi, fallback `.env`; dipakai juga Google Drive), diisi admin di Pengaturan → Akun & login (kartu Client Google + redirect URI).
  `Auth\GoogleController` (laravel/socialite): hanya mencocokkan akun yang ada (google_id, lalu email), tidak pernah membuat akun; tombol tampil bila `login.google` + client ada. Profil: Hubungkan/Putuskan.
  Email akun diganti → `google_id` dilepas + pemberitahuan ke email lama & baru (`User::booted`).
- Kebijakan privasi (UU PDP): `App\Support\Privasi` (pengaturan `privasi.wajib/versi/judul/isi`, kartu di Akun & login), halaman publik `/kebijakan-privasi`, persetujuan di aktivasi QR (`setuju_privasi`) dan
  `/privasi/setuju` (middleware `PastikanAkunAktif` mengarahkan akun yang belum setuju versi terbaru; naikkan versi = semua setuju ulang). `users.privasi_setuju_at/privasi_versi`. `config('simtama.privasi')` dimatikan di `Tests\TestCase`.
- Templat pesan notifikasi: `App\Support\TemplatPesan::DAFTAR` (kode → judul/isi bawaan + variabel `{nama}` `{prodi}` …), diubah admin di Pengaturan → Notifikasi (`Pengaturan\Notifikasi`, pratinjau, kembalikan),
  disimpan di pengaturan `templat.{kode}`; salam/penutup/kaki email `templat.email.*`. Kirim dengan `Pemberitahuan::dari(kode, data, url, ikon)`; pesan baru: tambahkan kode di DAFTAR, jangan menulis teks di layanan.

## Hosting
- Rilis: `.github/workflows/rilis-hosting.yml` (push ke branch `vars.CABANG_HOSTING`, bawaan `claude/project-thread-ccn3en`): tes PHP `vars.PHP_HOSTING` (8.5) → composer --no-dev + `npm run build` → satu commit force-push ke branch `rilis` (berisi vendor + public/build, tanpa tests). Opsional SSH ke hosting (`vars.SSH_OTOMATIS=ya` + secret `HOSTING_SSH_*`).
- Hosting: `deploy/pasang.sh` (pemasangan pertama), `deploy/tarik.sh` (cron 5 menit: fetch `rilis` → down → reset → migrate → optimize → up, gagal = kembali ke commit lama, log `storage/logs/deploy.log`). Panduan `deploy/PANDUAN-HOSTING.md`.
- Data contoh di luar lokal: `SIMTAMA_DATA_CONTOH=true` (`config('simtama.data_contoh')`). DemoSeeder menghapus antrean email yang dibuatnya (alamat contoh palsu). DemoSeeder berjalan di produksi tanpa paket dev: jangan pakai Faker di sana.

## Perintah
- `composer install && npm install && npm run build`
- `php artisan migrate --seed` (lokal: `APP_ENV=local` ikut membuat data contoh, sandi `password`)
- `php artisan test` · `./vendor/bin/pint`
