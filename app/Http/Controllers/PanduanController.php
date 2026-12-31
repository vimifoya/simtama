<?php

namespace App\Http\Controllers;

use App\Enums\Izin;
use App\Enums\Peran;
use App\Models\Berkas;
use App\Models\Panduan;
use App\Services\LangkahBerikutnya;
use App\Services\PenyimpananBerkas;
use App\Support\PetaAlur;
use App\Support\Tur;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

/** Tur interaktif, artikel Pusat Panduan (web & PDF), dan peta alur skripsi. */
class PanduanController extends Controller
{
    public function tur(string $kunci): JsonResponse
    {
        abort_unless(Tur::ada($kunci), 404);

        return response()->json(['judul' => Tur::judul($kunci), 'langkah' => Tur::langkah($kunci)]);
    }

    public function turSelesai(Request $request, string $kunci): JsonResponse
    {
        abort_unless(Tur::ada($kunci), 404);
        $u = $request->user();
        $u->forceFill(['tur_selesai' => array_values(array_unique([...($u->tur_selesai ?? []), $kunci]))])->saveQuietly();

        return response()->json(['ok' => true]);
    }

    public function alur(Request $request, LangkahBerikutnya $langkah): View
    {
        $m = $request->user()->mahasiswa;
        $s = $m?->skripsiAktif;

        return view('panduan.alur', [
            'tahap' => PetaAlur::tahap(),
            'lulusKompre' => (bool) $m?->lulusKompre(),
            'posisi' => $m ? $langkah->posisi($m) : null,
            'jalur' => $s?->jalur->value ?? ($request->query('jalur') === 'publikasi' ? 'publikasi' : 'reguler'),
            'jalurSaya' => $s?->jalur->value,
            'panduan' => Panduan::query()->where('aktif', true)->pluck('judul', 'slug'),
        ]);
    }

    public function show(Request $request, Panduan $panduan): View
    {
        $this->pastikanBoleh($request, $panduan);
        $panduan->increment('dilihat');

        return view('panduan.show', [
            'p' => $panduan,
            'lain' => Panduan::untuk($request->user())->where('id', '!=', $panduan->id)
                ->filter(fn ($x) => array_intersect($x->peran ?? [], $panduan->peran ?? []) || (! $x->peran && ! $panduan->peran))->take(6),
        ]);
    }

    public function pdf(Request $request, Panduan $panduan): Response
    {
        $this->pastikanBoleh($request, $panduan);

        return $this->buatPdf(collect([$panduan]), $panduan->judul, 'panduan-'.$panduan->slug.'.pdf');
    }

    /** Semua artikel untuk satu peran dalam satu PDF. */
    public function pdfPeran(Request $request): Response
    {
        $u = $request->user();
        $peran = Peran::tryFrom((string) $request->query('peran')) ?? $u->peranAktif();
        abort_unless($peran && ($u->hasRole($peran->value) || $u->can(Izin::KelolaPengumuman->value)), 403);
        $daftar = Panduan::untuk(null, $peran->value);
        abort_if($daftar->isEmpty(), 404);

        return $this->buatPdf($daftar, 'Panduan Penggunaan SIMTAMA untuk '.$peran->label(), 'panduan-simtama-'.$peran->value.'.pdf');
    }

    protected function buatPdf(Collection $daftar, string $judul, string $nama): Response
    {
        app(PenyimpananBerkas::class); // memasang kredensial disk cloud
        $gambar = function (Berkas $b) {
            try {
                return 'data:'.($b->mime ?: 'image/png').';base64,'.base64_encode($b->storage()->get($b->path));
            } catch (\Throwable) {
                return '';
            }
        };

        return Pdf::loadView('pdf.panduan', compact('daftar', 'judul', 'gambar'))->setPaper('a4')->stream($nama);
    }

    protected function pastikanBoleh(Request $request, Panduan $p): void
    {
        $u = $request->user();
        abort_unless($p->berlakuUntuk($u) || $u->can(Izin::KelolaPengumuman->value), 404);
    }
}
