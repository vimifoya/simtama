<?php

namespace App\Http\Controllers;

use App\Enums\Izin;
use App\Models\Berkas;
use App\Models\Unduhan;
use App\Services\PenyimpananBerkas;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BerkasController extends Controller
{
    public function __construct(protected PenyimpananBerkas $penyimpanan) {}

    /** Unduhan publik (beranda). */
    public function unduhan(Unduhan $unduhan): StreamedResponse
    {
        abort_unless($unduhan->publik, 404);
        $unduhan->increment('jumlah_unduh');

        return $this->penyimpanan->unduh($unduhan->berkas);
    }

    /** Tombol "Unduh Panduan" = berkas unduhan yang ditandai utama. */
    public function panduan(): StreamedResponse
    {
        $utama = Unduhan::query()->where('utama', true)->where('publik', true)->firstOrFail();

        return $this->unduhan($utama);
    }

    /** Unduhan berkas privat oleh pengguna yang berhak. */
    public function show(Request $request, Berkas $berkas): StreamedResponse
    {
        $user = $request->user();
        abort_unless(
            $berkas->diunggah_oleh === $user->id
                || $user->can(Izin::KelolaPengumuman->value)
                || $user->can(Izin::KelolaMaster->value),
            403,
        );

        return $this->penyimpanan->unduh($berkas, $request->boolean('lihat'));
    }
}
