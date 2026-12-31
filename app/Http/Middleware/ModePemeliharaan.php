<?php

namespace App\Http\Middleware;

use App\Enums\Peran;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\Response;

/**
 * Mode pemeliharaan (pengaturan admin, Pengaturan → Umum): hanya admin yang bisa memakai sistem.
 * Halaman masuk tetap terbuka agar admin bisa masuk; selain itu pengunjung melihat pesan + perkiraan selesai.
 */
class ModePemeliharaan
{
    public const LOLOS = ['login', 'logout', 'livewire/*', 'up', 'manifest.webmanifest', 'sw.js'];

    public function handle(Request $request, Closure $next): Response
    {
        if (! pengaturan('pemeliharaan.aktif') || $request->is(...self::LOLOS)) {
            return $next($request);
        }
        $user = $request->user();
        if ($user?->hasRole(Peran::Admin->value) || $request->session()->get('penyamar_id')) {
            return $next($request);
        }

        return response()->view('pemeliharaan', [
            'pesan' => pengaturan('pemeliharaan.pesan'),
            'sampai' => pengaturan('pemeliharaan.sampai') ? Carbon::parse(pengaturan('pemeliharaan.sampai')) : null,
            'masuk' => (bool) $user,
        ], 503)->header('Retry-After', '600');
    }
}
