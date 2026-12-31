<?php

namespace App\Http\Middleware;

use App\Services\FotoProfil;
use App\Support\Privasi;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/** Keluarkan akun yang dinonaktifkan; paksa ganti sandi bila ditandai; mahasiswa wajib berfoto profil; persetujuan privasi. */
class PastikanAkunAktif
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && ! $user->is_active) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors(['login' => 'Akun Anda dinonaktifkan. Hubungi Staf Prodi.']);
        }

        if ($user && $user->must_change_password && ! $request->session()->has('penyamar_id')
            && ! $request->routeIs('profile.*', 'password.update', 'logout', 'peran.ganti')) {
            return redirect()->route('profile.edit')
                ->with('status', 'Silakan ganti kata sandi awal Anda sebelum melanjutkan.');
        }

        if ($user && ! $user->foto_id && FotoProfil::wajib($user) && ! $request->session()->has('penyamar_id')
            && ! $request->routeIs('profile.*', 'foto.*', 'password.update', 'logout', 'peran.ganti')) {
            return redirect()->route('profile.edit')
                ->with('status', 'Unggah foto profil Anda dulu sebelum melanjutkan.');
        }

        if ($user && Privasi::wajib() && ! Privasi::sudahSetuju($user) && ! $request->session()->has('penyamar_id')
            && ! $request->routeIs('privasi.*', 'logout', 'profile.*', 'password.update', 'foto.*')) {
            return redirect()->route('privasi.setuju');
        }

        return $next($request);
    }
}
