<?php

namespace App\Http\Controllers;

use App\Enums\Izin;
use App\Models\Ujian;
use App\Services\LayananUjian;
use App\Support\KodeQr;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class UjianController extends Controller
{
    /** Berita acara seminar/sidang ber-QR (setelah keputusan dikunci). */
    public function beritaAcara(Request $request, Ujian $ujian, LayananUjian $layanan): Response
    {
        abort_unless($ujian->dikunci_at, 404);
        $user = $request->user();
        $ujian->load(['skripsi.mahasiswa', 'dosen.dosen', 'periode']);
        $boleh = $ujian->skripsi->mahasiswa->user_id === $user->id
            || $ujian->peranDosen($user->dosen)
            || $user->can(Izin::KelolaUjian->value)
            || $user->can(Izin::PutuskanJudul->value)
            || $user->can(Izin::LihatMaster->value);
        abort_unless($boleh, 403);

        $url = route('verifikasi', $ujian->kode);

        return Pdf::loadView('pdf.berita-acara', [
            'u' => $ujian,
            's' => $ujian->skripsi,
            'rubrik' => $layanan->rubrik($ujian->jenis),
            'audiens' => $layanan->komposisiAudiens($ujian),
            'url' => $url,
            'qr' => KodeQr::dataUri($url),
        ])->setPaper('a4')->stream('berita-acara-'.$ujian->jenis->value.'-'.$ujian->skripsi->mahasiswa->nim.'.pdf');
    }
}
