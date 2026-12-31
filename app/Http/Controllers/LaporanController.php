<?php

namespace App\Http\Controllers;

use App\Services\LaporanProdi;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Unduhan CSV laporan prodi (pemisah titik koma + BOM agar langsung terbuka rapi di Excel). */
class LaporanController extends Controller
{
    public function __invoke(Request $request, LaporanProdi $laporan, string $jenis): StreamedResponse
    {
        $tahun = (int) $request->integer('tahun', (int) date('Y'));
        abort_unless($tahun >= 2000 && $tahun <= 2100, 404);
        $baris = $laporan->csv($jenis, $tahun);

        return response()->streamDownload(function () use ($baris) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            foreach ($baris as $b) {
                fputcsv($out, $b, ';', '"', '');
            }
            fclose($out);
        }, "laporan-{$jenis}-{$tahun}.csv", ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
