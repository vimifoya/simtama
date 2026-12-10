<?php

use App\Http\Controllers\AccController;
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
Route::get('/verifikasi/{permohonan}', [AccController::class, 'verifikasi'])->name('verifikasi');

// ---- Masuk ------------------------------------------------------------------
Route::middleware('auth')->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::post('/peran', [DashboardController::class, 'gantiPeran'])->name('peran.ganti');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');

    Route::get('/berkas/{berkas}', [BerkasController::class, 'show'])->name('berkas.show');

    Route::get('/acc/{permohonan}/pdf', [AccController::class, 'pdf'])->name('acc.pdf');

    Route::livewire('/notifikasi', Livewire\Notifikasi\Index::class)->name('notifikasi.index');
    Route::get('/notifikasi/{id}', function (string $id) {
        $n = request()->user()->notifications()->findOrFail($id);
        $n->markAsRead();

        return redirect($n->data['url'] ?? route('notifikasi.index'));
    })->name('notifikasi.buka');

    // Mahasiswa (halaman mengecek sendiri akun terhubung ke data mahasiswa)
    Route::prefix('mahasiswa')->name('mahasiswa.')->group(function () {
        Route::livewire('/kompre', Livewire\Mahasiswa\Kompre::class)->name('kompre');
        Route::livewire('/skripsi', Livewire\Mahasiswa\Skripsi::class)->name('skripsi');
        Route::livewire('/bimbingan', Livewire\Mahasiswa\Bimbingan::class)->name('bimbingan');
    });

    // Dosen (peran kontekstual: PA, PU/PP, penguji)
    Route::prefix('dosen')->name('dosen.')->group(function () {
        Route::livewire('/kompre', Livewire\Dosen\Kompre::class)->name('kompre');
        Route::livewire('/bimbingan', Livewire\Dosen\Bimbingan::class)->name('bimbingan');
        Route::livewire('/persetujuan', Livewire\Dosen\Persetujuan::class)->name('persetujuan');
    });

    Route::middleware('permission:putuskan-judul')->prefix('koordinator')->name('koord.')->group(function () {
        Route::livewire('/judul', Livewire\Koordinator\Judul::class)->name('judul');
        Route::livewire('/pembimbing', Livewire\Koordinator\Pembimbing::class)->name('pembimbing');
        Route::livewire('/acc', Livewire\Koordinator\Acc::class)->name('acc');
    });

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

    Route::livewire('/kelola/kompre', Livewire\Staf\Kompre::class)->middleware('permission:kelola-kompre')->name('kelola.kompre');

    Route::prefix('pengaturan')->name('pengaturan.')->group(function () {
        Route::livewire('/umum', Livewire\Pengaturan\Umum::class)->middleware('permission:kelola-pengaturan')->name('umum');
        Route::livewire('/nilai', Livewire\Pengaturan\NilaiRevisi::class)->middleware('permission:kelola-pengaturan')->name('nilai');
        Route::livewire('/penyimpanan', Livewire\Pengaturan\Penyimpanan::class)->middleware('permission:kelola-penyimpanan')->name('penyimpanan');
    });
});

require __DIR__.'/auth.php';
