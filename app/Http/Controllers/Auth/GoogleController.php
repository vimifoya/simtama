<?php

namespace App\Http\Controllers\Auth;

use App\Enums\Peran;
use App\Http\Controllers\Controller;
use App\Models\LogSistem;
use App\Models\User;
use App\Support\KlienGoogle;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Laravel\Socialite\Facades\Socialite;
use Throwable;

/**
 * "Masuk dengan Google": hanya untuk akun yang sudah ada (tidak membuat akun baru).
 * Sambungan pertama lewat email terdaftar, berikutnya lewat google_id. Dari profil bisa menghubungkan akun Google lain.
 */
class GoogleController extends Controller
{
    public function arahkan(Request $r): RedirectResponse
    {
        abort_unless(pengaturan('login.google') && KlienGoogle::ada(), 404);
        $r->session()->put('google.hubung', $r->boolean('hubung') && Auth::check());
        KlienGoogle::terapkan();

        return Socialite::driver('google')->scopes(['openid', 'email', 'profile'])->with(['prompt' => 'select_account'])->redirect();
    }

    public function kembali(Request $r): RedirectResponse
    {
        abort_unless(pengaturan('login.google') && KlienGoogle::ada(), 404);
        KlienGoogle::terapkan();
        $hubung = (bool) $r->session()->pull('google.hubung', false);

        try {
            $g = Socialite::driver('google')->user();
        } catch (Throwable) {
            return $this->gagal($hubung, 'Masuk dengan Google dibatalkan atau gagal. Coba lagi.');
        }
        $sub = (string) $g->getId();
        $email = mb_strtolower(trim((string) $g->getEmail()));

        if ($hubung && Auth::check()) {
            $u = Auth::user();
            if (User::query()->where('google_id', $sub)->whereKeyNot($u->id)->exists()) {
                return redirect()->route('profile.edit')->with('status', 'Akun Google itu sudah terhubung ke akun SIMTAMA lain.');
            }
            $u->forceFill(['google_id' => $sub, 'google_email' => $email])->saveQuietly();
            LogSistem::catat('akun', 'ubah', "Menghubungkan Google {$email}", $u);

            return redirect()->route('profile.edit')->with('status', 'Akun Google terhubung. Berikutnya Anda bisa masuk dengan Google.');
        }

        $u = User::query()->where('google_id', $sub)->first()
            ?? ($email !== '' && ($g->user['email_verified'] ?? true) ? User::query()->whereNull('google_id')->whereRaw('LOWER(email) = ?', [$email])->first() : null);
        if (! $u) {
            return $this->gagal(false, 'Email ini belum terhubung ke akun SIMTAMA. Hubungi Staf Prodi.');
        }
        if (! $u->is_active) {
            return $this->gagal(false, 'Akun Anda dinonaktifkan. Hubungi Staf Prodi.');
        }
        if (pengaturan('pemeliharaan.aktif') && ! $u->hasRole(Peran::Admin->value)) {
            return $this->gagal(false, 'SIMTAMA sedang dalam pemeliharaan. Silakan coba lagi nanti.');
        }
        if (! $u->google_id) {
            $u->forceFill(['google_id' => $sub, 'google_email' => $email])->saveQuietly();
        }

        Auth::login($u, true);
        $r->session()->regenerate();
        $u->forceFill(['last_login_at' => now()])->saveQuietly();
        LogSistem::catat('akun', 'login_google', 'Masuk dengan Google '.$email, $u);

        return redirect()->intended(route('dashboard', absolute: false));
    }

    public function putuskan(Request $r): RedirectResponse
    {
        $u = $r->user();
        $u->forceFill(['google_id' => null, 'google_email' => null])->saveQuietly();
        LogSistem::catat('akun', 'ubah', 'Memutus sambungan Google', $u);

        return redirect()->route('profile.edit')->with('status', 'Sambungan Google diputus.');
    }

    protected function gagal(bool $hubung, string $pesan): RedirectResponse
    {
        return $hubung
            ? redirect()->route('profile.edit')->with('status', $pesan)
            : redirect()->route('login')->withErrors(['login' => $pesan]);
    }
}
