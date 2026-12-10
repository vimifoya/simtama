<?php

namespace App\Http\Controllers;

use App\Enums\Izin;
use App\Enums\TahapSkripsi;
use App\Models\Skripsi;
use App\Support\KodeQr;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class KelulusanController extends Controller
{
    /** Lembar nilai akhir skripsi ber-QR (setelah kelulusan disahkan). */
    public function lembarNilai(Request $request, Skripsi $skripsi): Response
    {
        abort_unless($skripsi->tahap === TahapSkripsi::Lulus && $skripsi->kode_lulus, 404);
        $user = $request->user();
        $skripsi->load(['mahasiswa', 'pembimbingAktif.dosen', 'pengesah']);
        $boleh = $skripsi->mahasiswa->user_id === $user->id
            || $skripsi->peranDosen($user->dosen)
            || $user->can(Izin::KelolaKelulusan->value)
            || $user->can(Izin::SetujuiSidang->value)
            || $user->can(Izin::LihatMaster->value);
        abort_unless($boleh, 403);

        $url = route('verifikasi', $skripsi->kode_lulus);

        return Pdf::loadView('pdf.lembar-nilai', [
            's' => $skripsi,
            'r' => $skripsi->rincian_nilai,
            'url' => $url,
            'qr' => KodeQr::dataUri($url),
        ])->setPaper('a4')->stream('lembar-nilai-'.$skripsi->mahasiswa->nim.'.pdf');
    }
}
