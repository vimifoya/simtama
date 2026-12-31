# SIMTAMA

Sistem Informasi Tugas Akhir Mahasiswa — Program Studi Informatika, Fakultas Teknik, Universitas Bengkulu.

Alur mengikuti Panduan Skripsi Informatika 2026: Kompre → judul → pembimbing → bimbingan → Seminar Proposal →
(Reguler: Seminar Hasil → Sidang) / (Publikasi: artikel → LoA → Sidang).

## Status

**Fase 1 (fondasi)** — sudah ada:

- Beranda publik: pengumuman, alur skripsi per jalur, unduh panduan + template, kartu periode pendaftaran, tombol Masuk.
- Masuk dengan NIM / NIP / email. Tanpa registrasi mandiri; akun dibuat Staf/Admin dengan kata sandi sementara yang wajib diganti.
- Peran: Admin, Staf Prodi, Koordinator Prodi, Koordinator Skripsi, Dosen, Mahasiswa (satu akun bisa punya beberapa peran, ada pemilih peran aktif).
- Data master mahasiswa & dosen (homebase / luar homebase), termasuk impor CSV yang sekaligus membuat akun.
- Pengaturan: identitas prodi, dua kalender hari kerja (staf Senin–Kamis, dosen Senin–Jumat), hari libur, jendela pendaftaran awal/akhir bulan, batas revisi Minor/Mayor, konversi nilai huruf.
- Penyimpanan multi-disk: Google Drive (Shared Drive) sebagai disk utama, S3-kompatibel sebagai cadangan, disk lokal untuk uji coba.

Fase berikutnya: Kompre & judul/pembimbing, bimbingan, pendaftaran & penjadwalan seminar/sidang, penilaian, notifikasi.

## Kebutuhan server

PHP 8.3+ (ekstensi pdo_mysql, mbstring, intl, gd, zip, curl), MySQL 8, Composer, Node 20+ (hanya untuk build aset).
Tidak butuh Redis, Supervisor, atau websocket.

## Instalasi

```bash
git clone https://github.com/vimifoya/simtama.git && cd simtama
composer install --no-dev --optimize-autoloader
npm ci && npm run build          # bisa dilakukan di komputer lain lalu unggah folder public/build
cp .env.example .env && php artisan key:generate
# isi DB_*, MAIL_*, APP_URL, kredensial penyimpanan di .env
php artisan migrate --seed       # mencetak username & sandi admin awal
php artisan storage:link
```

Cron (satu-satunya proses latar):

```
* * * * * cd /path/ke/simtama && php artisan schedule:run >> /dev/null 2>&1
```

**Hosting cPanel dengan update otomatis dari GitHub** (tanpa Node/Composer di hosting): lihat
[deploy/PANDUAN-HOSTING.md](deploy/PANDUAN-HOSTING.md). GitHub Actions membangun branch `rilis`, hosting menariknya lewat cron (`deploy/tarik.sh`).
Data contoh di hosting uji coba: `SIMTAMA_DATA_CONTOH=true`.

Untuk mencoba di lokal dengan data contoh: `APP_ENV=local`, `DB_CONNECTION=sqlite`, `BERKAS_DISK=berkas_lokal`,
lalu `php artisan migrate:fresh --seed && php artisan serve`. Semua akun contoh bersandi `password`
(admin: `admin`, staf: `staf`, mahasiswa: `G1A021001` dst).

## Penyimpanan berkas (Google Drive)

Semua berkas disimpan di cloud, bukan di disk hosting. Setiap berkas mencatat disk-nya, sehingga admin bisa
mengganti disk aktif (Pengaturan → Penyimpanan) tanpa memutus berkas lama.

Cara yang disarankan (service account + Shared Drive):

1. Di Google Cloud Console buat project, aktifkan **Google Drive API**, buat **service account**, unduh kunci JSON-nya.
2. Di Google Drive kampus buat **Shared Drive** (mis. "SIMTAMA"), tambahkan email service account sebagai **Content manager**.
3. Simpan file JSON di server di luar folder publik, lalu isi `.env`:
   ```
   BERKAS_DISK=gdrive
   GOOGLE_DRIVE_SERVICE_ACCOUNT_JSON=/home/akun/kunci/simtama-sa.json
   GOOGLE_DRIVE_SHARED_DRIVE_ID=<ID dari URL Shared Drive>
   GOOGLE_DRIVE_FOLDER=SIMTAMA
   ```
4. Buka Pengaturan → Penyimpanan, klik **Uji koneksi** pada Google Drive.

Cadangan S3-kompatibel (Cloudflare R2, Wasabi, MinIO, dll.): `composer require league/flysystem-aws-s3-v3`, isi `AWS_*`,
lalu disk `s3` bisa dipilih. Disk lain dapat ditambah di `config/filesystems.php` + `config/simtama.php`.

## Format impor CSV

Mahasiswa: `nim, nama, angkatan, nip_pa, sks_lulus, ipk, status, email, hp`
Dosen: `nip, nidn, nama, gelar_depan, gelar_belakang, homebase, instansi, kbk, email, hp` (`homebase` = 1/0)

Pemisah koma atau titik koma (ekspor Excel Indonesia). Baris dengan NIM/NIP yang sudah ada diperbarui.

## Pengembangan

```bash
php artisan test
./vendor/bin/pint
```
