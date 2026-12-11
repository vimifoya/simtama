<?php

namespace App\Http\Controllers;

use App\Enums\Izin;
use App\Models\PermohonanAcc;
use App\Models\Skripsi;
use App\Models\Ujian;
use App\Support\KodeQr;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class AccController extends Controller
{
    /** Lembar ACC proposal ber-QR (hanya bila sudah disetujui lengkap). */
    public function pdf(Request $request, PermohonanAcc $permohonan): Response
    {
        abort_unless($permohonan->status === 'disetujui', 404);
        $user = $request->user();
        $s = $permohonan->skripsi()->with(['mahasiswa', 'pembimbingAktif'])->first();
        $boleh = $s->mahasiswa->user_id === $user->id
            || ($user->dosen && $s->pembimbing()->where('dosen_id', $user->dosen->id)->exists())
            || $user->can(Izin::PutuskanJudul->value)
            || $user->can(Izin::SetujuiSidang->value)
            || $user->can(Izin::LihatMaster->value);
        abort_unless($boleh, 403);

        $permohonan->load(['persetujuan.dosen', 'persetujuan.pemutus', 'skripsi.mahasiswa']);
        $url = route('verifikasi', $permohonan);

        return Pdf::loadView('pdf.acc-proposal', [
            'p' => $permohonan,
            's' => $permohonan->skripsi,
            'url' => $url,
            'qr' => KodeQr::dataUri($url),
        ])->setPaper('a4')->stream(str_replace('_', '-', $permohonan->jenis).'-'.$s->mahasiswa->nim.'.pdf');
    }

    /** Halaman publik untuk memeriksa keaslian dokumen dari QR. */
    public function verifikasi(string $kode): View
    {
        $permohonan = PermohonanAcc::query()->where('kode', $kode)->first();
        if (! $permohonan && ($lulus = Skripsi::query()->where('kode_lulus', $kode)->with(['mahasiswa', 'pembimbingAktif.dosen'])->first())) {
            return view('publik.verifikasi-lulus', ['s' => $lulus]);
        }
        if (! $permohonan) {
            $ujian = Ujian::query()->where('kode', $kode)->whereNotNull('dikunci_at')->with(['skripsi.mahasiswa', 'dosen.dosen'])->firstOrFail();

            return view('publik.verifikasi-ujian', ['u' => $ujian]);
        }
        $permohonan->load(['persetujuan.dosen', 'persetujuan.pemutus', 'skripsi.mahasiswa']);

        return view('publik.verifikasi', ['p' => $permohonan]);
    }
}
