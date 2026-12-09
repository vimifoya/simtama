<?php

use App\Http\Controllers\BerkasController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Publik\BerandaController;
use App\Livewire;
use Illuminate\Support\Facades\Route;

// ---- Publik -----------------------------------------------------------------
Route::get('/', [BerandaController::class, 'index'])->name('beranda');
Route::get('/pengumuman/{pengumuman}', [BerandaController::class, 'pengumuman'])->name('pengumuman.show');
Route::get('/unduh/panduan', [BerkasController::class, 'panduan'])->name('unduh.panduan');
Route::get('/unduh/{unduhan}', [BerkasController::class, 'unduhan'])->name('unduh.show');

// ---- Masuk ------------------------------------------------------------------
Route::middleware('auth')->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::post('/peran', [DashboardController::class, 'gantiPeran'])->name('peran.ganti');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');

    Route::get('/berkas/{berkas}', [BerkasController::class, 'show'])->name('berkas.show');

    Route::middleware('permission:kelola-akun')->group(function () {
        Route::livewire('/akun', Livewire\Akun\Index::class)->name('akun.index');
    });

    Route::middleware('permission:lihat-master')->prefix('master')->name('master.')->group(function () {
        Route::livewire('/mahasiswa', Livewire\Master\MahasiswaIndex::class)->name('mahasiswa');
        Route::livewire('/dosen', Livewire\Master\DosenIndex::class)->name('dosen');
    });

    Route::middleware('permission:kelola-pengumuman')->prefix('kelola')->name('kelola.')->group(function () {
        Route::livewire('/pengumuman', Livewire\Kelola\PengumumanIndex::class)->name('pengumuman');
        Route::livewire('/unduhan', Livewire\Kelola\UnduhanIndex::class)->name('unduhan');
    });

    Route::prefix('pengaturan')->name('pengaturan.')->group(function () {
        Route::livewire('/umum', Livewire\Pengaturan\Umum::class)->middleware('permission:kelola-pengaturan')->name('umum');
        Route::livewire('/nilai', Livewire\Pengaturan\NilaiRevisi::class)->middleware('permission:kelola-pengaturan')->name('nilai');
        Route::livewire('/penyimpanan', Livewire\Pengaturan\Penyimpanan::class)->middleware('permission:kelola-penyimpanan')->name('penyimpanan');
    });
});

require __DIR__.'/auth.php';
