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
- Tidak ada registrasi mandiri. Akun dibuat staf/admin atau otomatis dari data master (`App\Services\AkunOtomatis`), selalu dengan `must_change_password`.
- Pengaturan admin: `App\Support\Pengaturan` (tabel `settings`, default di `Pengaturan::DEFAULTS`), helper `pengaturan('kunci')`.
- Dua kalender kerja (staf & dosen) + hari libur: `App\Support\KalenderKerja`. Periode daftar: `App\Support\PeriodePendaftaran`.
- Berkas: selalu lewat `App\Services\PenyimpananBerkas`. Tiap baris `berkas` menyimpan `disk`; disk aktif untuk unggahan baru dipilih admin. Daftar disk di `config/simtama.php`.
  Kredensial cloud diisi admin di Pengaturan → Penyimpanan (`App\Support\KredensialPenyimpanan`, terenkripsi APP_KEY di `settings`), menimpa `.env` saat runtime lewat `terapkan()`. Disk cloud baru wajib lolos "Uji koneksi" (`penyimpanan.uji_ok.{disk}`) sebelum dijadikan aktif.
- Kuota bimbingan dosen homebase 50% mahasiswa aktif adalah aturan prodi (`config/simtama.php`), bukan pengaturan admin.

## Perintah
- `composer install && npm install && npm run build`
- `php artisan migrate --seed` (lokal: `APP_ENV=local` ikut membuat data contoh, sandi `password`)
- `php artisan test` · `./vendor/bin/pint`
