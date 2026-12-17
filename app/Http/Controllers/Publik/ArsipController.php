<?php

namespace App\Http\Controllers\Publik;

use App\Enums\TahapSkripsi;
use App\Http\Controllers\Controller;
use App\Models\Skripsi;
use App\Support\TeksIndonesia;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Arsip skripsi publik: judul, abstrak, dan pembimbing mahasiswa yang sudah lulus. */
class ArsipController extends Controller
{
    public static function query(): Builder
    {
        return Skripsi::query()->where('tahap', TahapSkripsi::Lulus->value)->where('arsip_publik', true)
            ->with(['mahasiswa:id,nama', 'pembimbingAktif.dosen']);
    }

    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q'));
        $kbk = in_array($request->query('kbk'), pengaturan('kbk.daftar'), true) ? $request->query('kbk') : null;
        $tahun = (int) $request->query('tahun') ?: null;

        $rows = self::query()
            ->when($q !== '', fn ($w) => $w->where(function ($x) use ($q) {
                $cocok = fn ($y, string $t) => $y->where('judul', 'like', "%{$t}%")->orWhere('abstrak', 'like', "%{$t}%")->orWhere('ringkasan', 'like', "%{$t}%")
                    ->orWhereHas('mahasiswa', fn ($m) => $m->where('nama', 'like', "%{$t}%"))
                    ->orWhereHas('pembimbingAktif.dosen', fn ($d) => $d->where('nama', 'like', "%{$t}%"));
                // Frasa utuh, atau semua kata dasarnya (klasifikasi ≈ pengklasifikasian).
                $x->where(fn ($y) => $cocok($y, $q));
                if ($dasar = array_values(array_unique(TeksIndonesia::token($q)))) {
                    $x->orWhere(function ($y) use ($dasar, $cocok) {
                        foreach ($dasar as $t) {
                            $y->where(fn ($z) => $cocok($z, $t));
                        }
                    });
                }
            }))
            ->when($kbk, fn ($w) => $w->where('kbk', $kbk))
            ->when($tahun, fn ($w) => $w->whereYear('tgl_lulus', $tahun))
            ->orderByDesc('tgl_lulus')->orderByDesc('id')
            ->paginate(12)->withQueryString();

        $tahunList = self::query()->whereNotNull('tgl_lulus')->pluck('tgl_lulus')->map(fn ($t) => (int) $t->format('Y'))->unique()->sortDesc()->values();

        return view('publik.arsip', ['rows' => $rows, 'q' => $q, 'kbk' => $kbk, 'tahun' => $tahun, 'tahunList' => $tahunList]);
    }
}
