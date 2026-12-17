<?php

namespace App\Http\Controllers;

use App\Models\Cadangan;
use App\Models\LogSistem;
use App\Services\CadanganDatabase;
use App\Services\LayananDrive;
use App\Support\KlienGoogle;
use Google\Service\Drive;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

/** Menghubungkan akun Google Drive (OAuth, scope drive.file) dan mengunduh cadangan database. */
class DriveController extends Controller
{
    public function hubungkan(): RedirectResponse
    {
        if (! KlienGoogle::ada()) {
            return redirect()->route('pengaturan.penyimpanan')->with('status', 'Isi Client Google dulu di Pengaturan → Akun & login.');
        }
        KlienGoogle::terapkan();

        return Socialite::driver('google')->redirectUrl(route('drive.callback'))
            ->scopes(['openid', 'email', 'profile', Drive::DRIVE_FILE])
            ->with(['access_type' => 'offline', 'prompt' => 'consent select_account'])
            ->redirect();
    }

    public function kembali(LayananDrive $drive): RedirectResponse
    {
        abort_unless(KlienGoogle::ada(), 404);
        KlienGoogle::terapkan();
        $ke = redirect()->route('pengaturan.penyimpanan');

        try {
            $g = Socialite::driver('google')->redirectUrl(route('drive.callback'))->user();
        } catch (Throwable) {
            return $ke->with('status', 'Menghubungkan akun Google dibatalkan atau gagal. Coba lagi.');
        }

        $izin = (array) ($g->approvedScopes ?? []);
        if ($izin && ! in_array(Drive::DRIVE_FILE, $izin, true)) {
            return $ke->with('status', 'Izin Google Drive tidak dicentang. Ulangi dan centang izin "lihat, edit, buat, dan hapus berkas Google Drive yang dipakai aplikasi ini".');
        }
        if (blank($g->refreshToken)) {
            return $ke->with('status', 'Google tidak memberi izin akses jangka panjang. Hapus akses SIMTAMA di myaccount.google.com/permissions lalu hubungkan lagi.');
        }

        try {
            $akun = $drive->hubungkan((string) $g->getEmail(), $g->getName(), $g->refreshToken);
        } catch (Throwable $e) {
            report($e);

            return $ke->with('status', 'Akun terhubung, tetapi folder SIMTAMA belum bisa dibuat: '.Str::limit($e->getMessage(), 160));
        }

        return $ke->with('status', 'Akun Google Drive '.$akun->email.' terhubung.');
    }

    public function unduhCadangan(Cadangan $cadangan, CadanganDatabase $layanan): StreamedResponse
    {
        abort_unless($cadangan->status === 'ok', 404);
        $aliran = $layanan->aliran($cadangan);
        abort_unless($aliran, 404);
        LogSistem::catat('sistem', 'unduh_cadangan', 'Mengunduh cadangan database '.$cadangan->nama);

        return response()->streamDownload(function () use ($aliran) {
            fpassthru($aliran);
            is_resource($aliran) && fclose($aliran);
        }, $cadangan->nama, ['Content-Type' => 'application/zip']);
    }
}
