<?php

namespace App\Http\Controllers;

use App\Support\KartuAkun;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Kartu akun siap cetak & CSV dari sandi sementara yang baru dibuat (tersimpan di sesi staf saja). */
class KartuAkunController extends Controller
{
    public function show(): View
    {
        return view('akun.kartu', ['daftar' => KartuAkun::semua()]);
    }

    public function csv(): StreamedResponse
    {
        $daftar = KartuAkun::semua();

        return response()->streamDownload(function () use ($daftar) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Nama pengguna', 'Nama', 'Peran', 'Sandi sementara', 'Alamat masuk'], ';');
            foreach ($daftar as $r) {
                fputcsv($out, [$r['username'], $r['nama'], $r['peran'], $r['sandi'], route('login')], ';');
            }
            fclose($out);
        }, 'akun-simtama-'.now()->format('Ymd-Hi').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function kosongkan(): RedirectResponse
    {
        KartuAkun::kosongkan();

        return redirect()->route('akun.index')->with('status', 'Daftar sandi sementara dihapus dari sesi.');
    }
}
