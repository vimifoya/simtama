<?php

use App\Http\Controllers\AccController;
use App\Http\Controllers\AktivasiController;
use App\Http\Controllers\BerkasController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DriveController;
use App\Http\Controllers\FotoController;
use App\Http\Controllers\JadwalController;
use App\Http\Controllers\KartuAkunController;
use App\Http\Controllers\KelulusanController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\LogSistemController;
use App\Http\Controllers\MasukSebagaiController;
use App\Http\Controllers\PanduanController;
use App\Http\Controllers\PrivasiController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Publik\ArsipController;
use App\Http\Controllers\Publik\BerandaController;
use App\Http\Controllers\PushController;
use App\Http\Controllers\UjianController;
use App\Livewire;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// ---- Publik -----------------------------------------------------------------
Route::get('/', [BerandaController::class, 'index'])->name('beranda');
Route::get('/arsip', [ArsipController::class, 'index'])->name('arsip');
Route::get('/pengumuman/{pengumuman}', [BerandaController::class, 'pengumuman'])->name('pengumuman.show');
Route::get('/unduh/panduan', [BerkasController::class, 'panduan'])->name('unduh.panduan');
Route::get('/unduh/{unduhan}', [BerkasController::class, 'unduhan'])->name('unduh.show');
Route::get('/verifikasi/{kode}', [AccController::class, 'verifikasi'])->name('verifikasi');
Route::get('/kebijakan-privasi', [PrivasiController::class, 'kebijakan'])->name('privasi.kebijakan');
Route::get('/aktivasi/{kode}', [AktivasiController::class, 'show'])->middleware('throttle:30,1')->name('aktivasi');
Route::post('/aktivasi', [AktivasiController::class, 'store'])->middleware('throttle:10,1')->name('aktivasi.store');
Route::get('/aktivasi-transisi/{kode}', [AktivasiController::class, 'showTransisi'])->middleware('throttle:30,1')->name('aktivasi.transisi');
Route::post('/aktivasi-transisi', [AktivasiController::class, 'storeTransisi'])->middleware('throttle:10,1')->name('aktivasi.transisi.store');

// ---- Masuk ------------------------------------------------------------------
Route::middleware('auth')->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::post('/peran', [DashboardController::class, 'gantiPeran'])->name('peran.ganti');
    Route::get('/privasi/setuju', [PrivasiController::class, 'formulir'])->name('privasi.setuju');
    Route::post('/privasi/setuju', [PrivasiController::class, 'setuju'])->name('privasi.simpan');
    Route::middleware('permission:kelola-akun|kelola-master')->prefix('akun/kartu')->name('akun.kartu')->group(function () {
        Route::get('/', [KartuAkunController::class, 'show']);
        Route::get('/csv', [KartuAkunController::class, 'csv'])->name('.csv');
        Route::post('/hapus', [KartuAkunController::class, 'kosongkan'])->name('.hapus');
    });
    Route::middleware('permission:kelola-akun|kelola-master')->prefix('akun/{user}/foto')->name('akun.foto')->group(function () {
        Route::get('/', [FotoController::class, 'editAkun']);
        Route::post('/', [FotoController::class, 'updateAkun'])->middleware('throttle:30,1')->name('.simpan');
        Route::delete('/', [FotoController::class, 'destroyAkun'])->name('.hapus');
    });
    Route::post('/masuk-sebagai/kembali', [MasukSebagaiController::class, 'kembali'])->name('masuk-sebagai.kembali');
    Route::post('/masuk-sebagai/{user}', [MasukSebagaiController::class, 'mulai'])->middleware('role:admin')->name('masuk-sebagai');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::post('/profile/foto', [FotoController::class, 'update'])->middleware('throttle:20,1')->name('profile.foto');
    Route::delete('/profile/foto', [FotoController::class, 'destroy'])->name('profile.foto.hapus');
    Route::get('/foto/{uuid}', [FotoController::class, 'show'])->name('foto.show');

    Route::get('/berkas/{berkas}', [BerkasController::class, 'show'])->name('berkas.show');

    // Panduan penggunaan: tur interaktif, Pusat Panduan, peta alur.
    Route::get('/tur/{kunci}', [PanduanController::class, 'tur'])->name('tur');
    Route::post('/tur/{kunci}/selesai', [PanduanController::class, 'turSelesai'])->name('tur.selesai');
    Route::post('/preferensi/menu', function (Request $r) {
        $grup = array_values(array_unique(array_filter((array) $r->input('tutup'), fn ($g) => is_string($g) && mb_strlen($g) <= 40)));
        $r->user()->aturPreferensi('menu_tutup', array_slice($grup, 0, 30));

        return response()->noContent();
    })->name('preferensi.menu');
    Route::livewire('/panduan', Livewire\Panduan\Pusat::class)->name('panduan.index');
    Route::get('/panduan/alur', [PanduanController::class, 'alur'])->name('panduan.alur');
    Route::get('/panduan/unduh', [PanduanController::class, 'pdfPeran'])->name('panduan.pdf-peran');
    Route::get('/panduan/{panduan}', [PanduanController::class, 'show'])->name('panduan.show');
    Route::get('/panduan/{panduan}/pdf', [PanduanController::class, 'pdf'])->name('panduan.pdf');

    Route::get('/acc/{permohonan}/pdf', [AccController::class, 'pdf'])->name('acc.pdf');
    Route::get('/ujian/{ujian}/berita-acara', [UjianController::class, 'beritaAcara'])->name('ujian.berita-acara');
    Route::get('/ujian/{ujian}/ba-kosong', [UjianController::class, 'baKosong'])->name('ujian.ba-kosong');

    Route::livewire('/notifikasi', Livewire\Notifikasi\Index::class)->name('notifikasi.index');
    Route::livewire('/laporan-masalah', Livewire\LaporanMasalah\Index::class)->name('laporan.masalah');
    Route::get('/notifikasi/{id}', function (string $id) {
        $n = request()->user()->notifications()->findOrFail($id);
        $n->markAsRead();

        return redirect($n->data['url'] ?? route('notifikasi.index'));
    })->name('notifikasi.buka');

    // Mahasiswa (halaman mengecek sendiri akun terhubung ke data mahasiswa)
    Route::livewire('/hadir/{ujian}/{kode}', Livewire\Mahasiswa\Hadir::class)->middleware('throttle:30,1')->name('hadir');

    Route::prefix('mahasiswa')->name('mahasiswa.')->group(function () {
        Route::livewire('/kompre', Livewire\Mahasiswa\Kompre::class)->name('kompre');
        Route::livewire('/skripsi', Livewire\Mahasiswa\Skripsi::class)->name('skripsi');
        Route::livewire('/bimbingan', Livewire\Mahasiswa\Bimbingan::class)->name('bimbingan');
        Route::livewire('/seminar', Livewire\Mahasiswa\Ujian::class)->name('ujian');
        Route::livewire('/artikel', Livewire\Mahasiswa\Artikel::class)->name('artikel');
        Route::livewire('/riwayat-transisi', Livewire\Mahasiswa\RiwayatTransisi::class)->name('transisi');
        Route::livewire('/tawaran-judul', Livewire\Mahasiswa\TawaranJudul::class)->name('tawaran');
        Route::livewire('/data-akademik', Livewire\Mahasiswa\DataAkademik::class)->name('akademik');
        Route::livewire('/dosen', Livewire\Mahasiswa\DosenSaya::class)->name('dosen');
    });

    // Dosen (peran kontekstual: PA, PU/PP, penguji)
    Route::prefix('dosen')->name('dosen.')->group(function () {
        Route::livewire('/kompre', Livewire\Dosen\Kompre::class)->name('kompre');
        Route::livewire('/bimbingan', Livewire\Dosen\Bimbingan::class)->name('bimbingan');
        Route::livewire('/persetujuan', Livewire\Dosen\Persetujuan::class)->name('persetujuan');
        Route::livewire('/ujian', Livewire\Dosen\Ujian::class)->name('ujian');
        Route::livewire('/tawaran', Livewire\Dosen\Tawaran::class)->name('tawaran');
        Route::livewire('/review-judul', Livewire\Dosen\ReviewJudul::class)->name('review');
        Route::livewire('/jadwal', Livewire\Dosen\JadwalKontak::class)->name('jadwal');
        Route::livewire('/kesediaan', Livewire\Dosen\Kesediaan::class)->name('kesediaan');
    });

    Route::middleware('permission:putuskan-judul')->prefix('koordinator')->name('koord.')->group(function () {
        Route::livewire('/judul', Livewire\Koordinator\Judul::class)->name('judul');
        Route::livewire('/pembimbing', Livewire\Koordinator\Pembimbing::class)->name('pembimbing');
        Route::livewire('/acc', Livewire\Koordinator\Acc::class)->name('acc');
        Route::livewire('/penguji', Livewire\Koordinator\Penguji::class)->name('penguji');
        Route::livewire('/tawaran', Livewire\Koordinator\AccTawaran::class)->name('tawaran');
    });

    Route::middleware('permission:kelola-akun')->group(function () {
        Route::livewire('/akun', Livewire\Akun\Index::class)->name('akun.index');
    });

    Route::middleware('permission:lihat-master')->prefix('master')->name('master.')->group(function () {
        Route::livewire('/mahasiswa', Livewire\Master\MahasiswaIndex::class)->name('mahasiswa');
        Route::livewire('/dosen', Livewire\Master\DosenIndex::class)->name('dosen');
        Route::livewire('/dosen/{dosen}/jadwal', Livewire\Dosen\JadwalKontak::class)->middleware('permission:kelola-master')->name('dosen.jadwal');
    });

    Route::middleware('permission:kelola-pengumuman')->prefix('kelola')->name('kelola.')->group(function () {
        Route::livewire('/pengumuman', Livewire\Kelola\PengumumanIndex::class)->name('pengumuman');
        Route::livewire('/unduhan', Livewire\Kelola\UnduhanIndex::class)->name('unduhan');
        Route::livewire('/faq', Livewire\Kelola\FaqIndex::class)->name('faq');
        Route::livewire('/panduan', Livewire\Kelola\PanduanIndex::class)->name('panduan');
    });

    Route::livewire('/kelola/kompre', Livewire\Staf\Kompre::class)->middleware('permission:kelola-kompre')->name('kelola.kompre');
    Route::livewire('/kelola/aktivasi', Livewire\Staf\Aktivasi::class)->middleware('permission:kelola-master')->name('kelola.aktivasi');
    Route::livewire('/kelola/aktivasi/layar', Livewire\Staf\AktivasiLayar::class)->middleware('permission:kelola-master')->name('kelola.aktivasi.layar');
    Route::livewire('/kelola/arsip-judul', Livewire\Staf\ArsipJudul::class)->middleware('permission:kelola-master')->name('kelola.arsip-judul');
    Route::livewire('/kelola/kalender', Livewire\Staf\KalenderPendaftaran::class)->middleware('permission:kelola-ujian|kelola-kompre|putuskan-judul')->name('kelola.kalender');
    Route::livewire('/kelola/periode-judul', Livewire\Staf\PeriodeJudul::class)->middleware('permission:kelola-ujian|putuskan-judul')->name('kelola.periode-judul');
    Route::livewire('/kelola/mk-pilihan', Livewire\Staf\MkPilihan::class)->middleware('permission:kelola-master|putuskan-judul')->name('kelola.mk-pilihan');
    Route::livewire('/kelola/transisi', Livewire\Staf\Transisi::class)->middleware('permission:kelola-master')->name('kelola.transisi');
    Route::livewire('/kelola/transisi/qr', Livewire\Staf\AktivasiTransisi::class)->middleware('permission:kelola-master')->name('kelola.transisi.qr');
    Route::livewire('/kelola/transisi/qr/layar', Livewire\Staf\AktivasiTransisiLayar::class)->middleware('permission:kelola-master')->name('kelola.transisi.layar');
    Route::livewire('/transisi/verifikasi', Livewire\Transisi\Verifikasi::class)->name('transisi.verifikasi');
    Route::post('/push/langganan', [PushController::class, 'simpan'])->name('push.simpan');
    Route::delete('/push/langganan', [PushController::class, 'hapus'])->name('push.hapus');
    Route::livewire('/profil-dosen/{dosen}', Livewire\Dosen\Profil::class)->name('dosen.profil');
    Route::livewire('/direktori-dosen', Livewire\Dosen\Direktori::class)->name('dosen.direktori');
    Route::livewire('/data-akademik/pengesahan', Livewire\Akademik\Pengesahan::class)->name('akademik.pengesahan');
    Route::livewire('/koordinator-prodi/rekomendasi-sidang', Livewire\KoordinatorProdi\RekomendasiSidang::class)->middleware('permission:setujui-sidang')->name('kaprodi.sidang');
    Route::livewire('/kelola/kelulusan', Livewire\Staf\Kelulusan::class)->middleware('permission:kelola-kelulusan|setujui-sidang')->name('kelola.kelulusan');
    Route::get('/kelulusan/{skripsi}/lembar-nilai', [KelulusanController::class, 'lembarNilai'])->name('kelulusan.pdf');
    Route::middleware('permission:lihat-laporan')->group(function () {
        Route::livewire('/laporan', Livewire\Laporan\Index::class)->name('laporan');
        Route::get('/laporan/{jenis}.csv', LaporanController::class)->whereIn('jenis', ['tahap', 'perhatian', 'transisi', 'kompre-sidang', 'ujian', 'kelulusan', 'dosen', 'macet', 'akreditasi', 'perubahan'])->name('laporan.csv');
    });
    Route::middleware('permission:kelola-ujian')->group(function () {
        Route::livewire('/kelola/seminar', Livewire\Staf\Ujian::class)->name('kelola.ujian');
        Route::livewire('/kelola/seminar/{ujian}', Livewire\Staf\HariH::class)->name('kelola.ujian.hari');
        Route::livewire('/kelola/jadwal', Livewire\Staf\Penjadwalan::class)->name('kelola.jadwal');
        Route::get('/kelola/jadwal/cetak', [JadwalController::class, 'cetak'])->name('kelola.jadwal.cetak');
        Route::get('/kelola/jadwal/ekspor', [JadwalController::class, 'ekspor'])->name('kelola.jadwal.ekspor');
        Route::livewire('/kelola/tasted', Livewire\Staf\Tasted::class)->name('kelola.tasted');
        Route::get('/kelola/tasted.csv', [JadwalController::class, 'tasted'])->name('kelola.tasted.csv');
        Route::livewire('/kelola/kesediaan', Livewire\Staf\Kesediaan::class)->name('kelola.kesediaan');
        Route::livewire('/kelola/kesediaan/{dosen}', Livewire\Dosen\Kesediaan::class)->name('kelola.kesediaan.dosen');
        Route::livewire('/pengaturan/syarat', Livewire\Pengaturan\Syarat::class)->name('pengaturan.syarat');
    });

    // Alamat balik OAuth Google Drive (didaftarkan di Google Cloud Console; tetap, tanpa awalan pengaturan).
    Route::get('/drive/callback', [DriveController::class, 'kembali'])->middleware(['permission:kelola-penyimpanan', 'throttle:20,1'])->name('drive.callback');

    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
        Route::livewire('/koreksi', Livewire\Admin\Koreksi::class)->name('koreksi');
        Route::livewire('/kesehatan', Livewire\Admin\Kesehatan::class)->name('kesehatan');
        Route::livewire('/laporan-masalah', Livewire\Admin\LaporanMasalah::class)->middleware('permission:kelola-laporan-masalah')->name('laporan-masalah');
        Route::redirect('/log', '/admin/log-sistem?modul=admin')->name('log');
        Route::livewire('/log-sistem', Livewire\Admin\LogSistem::class)->middleware('permission:lihat-log-sistem')->name('log-sistem');
        Route::get('/log-sistem.csv', [LogSistemController::class, 'csv'])->middleware('permission:lihat-log-sistem')->name('log-sistem.csv');
        Route::get('/log-sistem/arsip/{nama}', [LogSistemController::class, 'arsip'])->middleware('permission:lihat-log-sistem')->name('log-sistem.arsip');
    });

    Route::prefix('pengaturan')->name('pengaturan.')->group(function () {
        Route::livewire('/umum', Livewire\Pengaturan\Umum::class)->middleware('permission:kelola-pengaturan')->name('umum');
        Route::get('/kop-pratinjau', fn () => Pdf::loadView('pdf.contoh-kop')->setPaper('a4')->stream('contoh-kop.pdf'))->middleware('permission:kelola-pengaturan')->name('kop');
        Route::livewire('/alur', Livewire\Pengaturan\Alur::class)->middleware('permission:kelola-pengaturan')->name('alur');
        Route::livewire('/nilai', Livewire\Pengaturan\NilaiRevisi::class)->middleware('permission:kelola-pengaturan')->name('nilai');
        Route::livewire('/akademik', Livewire\Pengaturan\Akademik::class)->middleware('permission:kelola-pengaturan')->name('akademik');
        Route::livewire('/judul-bimbingan', Livewire\Pengaturan\JudulBimbingan::class)->middleware('permission:kelola-pengaturan')->name('judul');
        Route::livewire('/akun-login', Livewire\Pengaturan\AkunLogin::class)->middleware('permission:kelola-pengaturan')->name('akun');
        Route::livewire('/notifikasi', Livewire\Pengaturan\Notifikasi::class)->middleware('permission:kelola-pengaturan')->name('notifikasi');
        Route::livewire('/penyimpanan', Livewire\Pengaturan\Penyimpanan::class)->middleware('permission:kelola-penyimpanan')->name('penyimpanan');
        Route::get('/penyimpanan/drive/hubungkan', [DriveController::class, 'hubungkan'])->middleware('permission:kelola-penyimpanan')->name('drive.hubungkan');
        Route::get('/penyimpanan/cadangan/{cadangan}/unduh', [DriveController::class, 'unduhCadangan'])->middleware('role:admin')->name('cadangan.unduh');
    });
});

require __DIR__.'/auth.php';
