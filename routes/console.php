<?php

use App\Models\AsistenLog;
use App\Services\AkunOtomatis;
use App\Services\CadanganDatabase;
use App\Services\LayananAkademik;
use App\Services\LayananDrive;
use App\Services\LayananJadwal;
use App\Services\LayananJudul;
use App\Services\LayananLaporanMasalah;
use App\Services\LayananPengingat;
use App\Services\LayananPeriode;
use App\Services\LayananReviewJudul;
use App\Services\LayananUjian;
use Illuminate\Support\Facades\Schedule;

/*
| Hosting tanpa daemon: cukup satu cron per menit
|   * * * * * cd /path/simtama && php artisan schedule:run >> /dev/null 2>&1
| Antrean (email, notifikasi) diproses dari scheduler, bukan worker permanen.
*/
Schedule::command('queue:work --stop-when-empty --tries=3 --max-time=50')
    ->everyMinute()
    ->withoutOverlapping();

Schedule::command('queue:prune-failed --hours=720')->daily();

// Pendaftaran seminar yang belum valid saat periode ditutup menjadi gugur.
Schedule::call(fn () => app(AkunOtomatis::class)->kirimAntrean())->everyTenMinutes()->name('akun:undangan')->withoutOverlapping();
Schedule::call(fn () => app(LayananAkademik::class)->ingatkanLewatBatas())->dailyAt('07:00')->name('akademik:ingatkan')->withoutOverlapping();
Schedule::call(fn () => app(LayananUjian::class)->gugurkan())->dailyAt('00:30')->name('ujian:gugurkan')->withoutOverlapping();
Schedule::call(fn () => app(LayananJadwal::class)->kabariKesediaan())->dailyAt('07:10')->name('jadwal:kesediaan')->withoutOverlapping();
Schedule::call(fn () => app(LayananJudul::class)->kabariPeriode())->dailyAt('07:05')->name('judul:periode')->withoutOverlapping();
Schedule::call(fn () => app(LayananLaporanMasalah::class)->tutupOtomatis())->dailyAt('03:10')->name('laporan:tutup')->withoutOverlapping();
Schedule::call(fn () => app(LayananPeriode::class)->ingatkan())->dailyAt('07:25')->name('kalender:ingatkan')->withoutOverlapping();
Schedule::call(fn () => app(LayananReviewJudul::class)->pengingat())->dailyAt('07:20')->name('judul:review')->withoutOverlapping();
Schedule::call(fn () => app(LayananPengingat::class)->kirim())->dailyAt('07:15')->name('pengingat:tenggat')->withoutOverlapping();
Schedule::call(fn () => AsistenLog::query()->where('created_at', '<', now()->subYear())->delete())->dailyAt('01:10')->name('asisten:pangkas');

// Log sistem: arsip tahunan ke berkas (baris di database tetap utuh).
Schedule::command('simtama:arsip-log')->yearlyOn(1, 1, '02:00')->name('log:arsip');

// Cadangan database harian (jam diatur admin) + cek kuota akun Google Drive tiap 6 jam.
Schedule::call(fn () => app(CadanganDatabase::class)->otomatis())
    ->dailyAt(rescue(fn () => (string) pengaturan('cadangan.jam'), '01:00', false) ?: '01:00')
    ->name('cadangan:database')->withoutOverlapping(120);
Schedule::call(fn () => app(LayananDrive::class)->cekSemuaKuota())->everySixHours()->name('drive:kuota')->withoutOverlapping();
