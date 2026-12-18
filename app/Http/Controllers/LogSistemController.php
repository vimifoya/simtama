<?php

namespace App\Http\Controllers;

use App\Livewire\Admin\LogSistem as Halaman;
use App\Models\LogSistem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LogSistemController extends Controller
{
    /** Ekspor CSV hasil pencarian (pemisah ; + BOM agar terbaca Excel). */
    public function csv(Request $request): StreamedResponse
    {
        $q = Halaman::saring($request->only(['q', 'modul', 'aksi', 'peran', 'pelaku', 'objek', 'dari', 'sampai']));
        LogSistem::catat('admin', 'unduh', 'Mengekspor log sistem ke CSV', data: $request->only(['q', 'modul', 'aksi', 'peran', 'pelaku', 'objek', 'dari', 'sampai']));

        return response()->streamDownload(function () use ($q) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['ID', 'Waktu', 'Pelaku', 'Peran', 'Modul', 'Aksi', 'Objek', 'Keterangan', 'Sebelum', 'Sesudah', 'IP', 'Perangkat'], ';');
            $q->chunk(1000, function ($baris) use ($out) {
                foreach ($baris as $l) {
                    fputcsv($out, [
                        $l->id, $l->created_at->format('Y-m-d H:i:s'), $l->pelaku_nama ?? 'Sistem', $l->peran, $l->modul_label, $l->aksi_label,
                        $l->subjek_label, $l->keterangan,
                        $l->sebelum ? json_encode($l->sebelum, JSON_UNESCAPED_UNICODE) : '', $l->sesudah ? json_encode($l->sesudah, JSON_UNESCAPED_UNICODE) : '',
                        $l->ip, $l->perangkat,
                    ], ';');
                }
            });
            fclose($out);
        }, 'log-sistem-'.now()->format('Ymd-His').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function arsip(string $nama): StreamedResponse
    {
        abort_unless(preg_match('/^log-sistem-\d{4}\.jsonl\.gz$/', $nama), 404);
        abort_unless(Storage::disk('local')->exists("arsip-log/$nama"), 404);

        return Storage::disk('local')->download("arsip-log/$nama");
    }
}
