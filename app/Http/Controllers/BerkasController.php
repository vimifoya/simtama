<?php

namespace App\Http\Controllers;

use App\Models\Berkas;
use App\Models\LogSistem;
use App\Models\Unduhan;
use App\Services\PenyimpananBerkas;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Membuka berkas: PDF/gambar tampil dulu di halaman pratinjau (tombol unduh terpisah),
 * jenis lain langsung diunduh. Parameter: ?unduh=1 paksa unduh, ?tampil=1 isi mentah inline untuk pratinjau.
 */
class BerkasController extends Controller
{
    public function __construct(protected PenyimpananBerkas $penyimpanan) {}

    /** Unduhan publik (beranda). */
    public function unduhan(Request $request, Unduhan $unduhan): StreamedResponse|View
    {
        abort_unless($unduhan->publik, 404);

        return $this->buka($request, $unduhan->berkas, fn (array $q) => route('unduh.show', [$unduhan] + $q), $unduhan->judul,
            fn () => $unduhan->increment('jumlah_unduh'));
    }

    /** Tombol "Unduh Panduan" = berkas unduhan yang ditandai utama (langsung diunduh). */
    public function panduan(): StreamedResponse
    {
        $utama = Unduhan::query()->where('utama', true)->where('publik', true)->firstOrFail();
        $utama->increment('jumlah_unduh');

        return $this->penyimpanan->unduh($utama->berkas);
    }

    /** Berkas privat oleh pengguna yang berhak. */
    public function show(Request $request, Berkas $berkas): StreamedResponse|View
    {
        abort_unless($berkas->bolehDilihat($request->user()), 403);
        if (! $request->boolean('tampil')) {
            LogSistem::catat('berkas', 'unduh', ($request->boolean('unduh') ? 'Mengunduh' : 'Membuka').' berkas '.$berkas->nama_asli, $berkas);
        }

        return $this->buka($request, $berkas, fn (array $q) => route('berkas.show', [$berkas] + $q));
    }

    protected function buka(Request $request, Berkas $berkas, \Closure $url, ?string $judul = null, ?\Closure $catat = null): StreamedResponse|View
    {
        $jenis = $berkas->jenisPratinjau();

        if ($request->boolean('tampil') && $jenis) {
            return $this->penyimpanan->unduh($berkas, true);
        }

        if ($request->boolean('unduh') || ! $jenis) {
            // Berkas yang bisa dipratinjau sudah tercatat saat halaman pratinjau dibuka.
            ! $jenis && $catat && $catat();

            return $this->penyimpanan->unduh($berkas);
        }

        $catat && $catat();

        return view('berkas.pratinjau', [
            'berkas' => $berkas,
            'jenis' => $jenis,
            'judul' => $judul ?? $berkas->nama_asli,
            'urlTampil' => $url(['tampil' => 1]),
            'urlUnduh' => $url(['unduh' => 1]),
            'kembali' => url()->previous() !== url()->current() ? url()->previous() : null,
        ]);
    }
}
