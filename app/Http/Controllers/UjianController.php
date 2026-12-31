<?php

namespace App\Http\Controllers;

use App\Enums\Izin;
use App\Enums\StatusUjian;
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
            'rubrik' => $layanan->rubrikUjian($ujian),
            'audiens' => $layanan->komposisiAudiens($ujian),
            'url' => $url,
            'qr' => KodeQr::dataUri($url),
        ])->setPaper('a4')->stream('berita-acara-'.$ujian->jenis->value.'-'.$ujian->skripsi->mahasiswa->nim.'.pdf');
    }

    /** Berita acara kosong + lembar penilaian per dosen untuk dicetak staf setelah jadwal ditetapkan (ditandatangani basah). */
    public function baKosong(Request $request, Ujian $ujian, LayananUjian $layanan): Response
    {
        abort_unless($request->user()->can(Izin::KelolaUjian->value), 403);
        abort_unless($ujian->jadwal_mulai && ! in_array($ujian->status, [StatusUjian::Diajukan, StatusUjian::Perbaikan, StatusUjian::Terverifikasi, StatusUjian::PengujiDitetapkan], true), 404);
        $ujian->load(['skripsi.mahasiswa', 'dosen.dosen']);

        return Pdf::loadView('pdf.ba-kosong', [
            'u' => $ujian,
            's' => $ujian->skripsi,
            'rubrik' => $layanan->rubrikUjian($ujian),
            'rubrikArtikel' => $layanan->rubrikArtikel($ujian),
            'denganBa' => ! $request->boolean('lembar'), // BA dari TASTED: cetak lembar penilaian saja
        ])->setPaper('a4')->stream(($request->boolean('lembar') ? 'lembar-nilai-' : 'ba-').$ujian->jenis->value.'-'.$ujian->skripsi->mahasiswa->nim.'.pdf');
    }
}
