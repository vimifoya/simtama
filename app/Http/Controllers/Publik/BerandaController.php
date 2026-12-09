<?php

namespace App\Http\Controllers\Publik;

use App\Http\Controllers\Controller;
use App\Models\Pengumuman;
use App\Models\Unduhan;
use App\Support\PeriodePendaftaran;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BerandaController extends Controller
{
    public function index(Request $request, PeriodePendaftaran $periode): View
    {
        $kategori = $request->query('kategori');

        $pengumuman = Pengumuman::query()->tampil()
            ->when($kategori && array_key_exists($kategori, Pengumuman::KATEGORI), fn ($q) => $q->where('kategori', $kategori))
            ->orderByDesc('disematkan')->orderByDesc('terbit_pada')->orderByDesc('id')
            ->limit(10)->get();

        $unduhan = Unduhan::query()->with('berkas')->where('publik', true)
            ->orderByDesc('utama')->orderBy('urutan')->orderBy('judul')->get();

        return view('publik.beranda', [
            'pengumuman' => $pengumuman,
            'kategori' => $kategori,
            'utama' => $unduhan->firstWhere('utama', true),
            'unduhan' => $unduhan->where('utama', false),
            'periode' => $periode->ringkasan(),
            'jalur' => in_array($request->query('jalur'), ['reguler', 'publikasi'], true) ? $request->query('jalur') : 'reguler',
        ]);
    }

    public function pengumuman(Pengumuman $pengumuman): View
    {
        abort_unless(Pengumuman::query()->tampil()->whereKey($pengumuman->id)->exists(), 404);

        return view('publik.pengumuman', ['p' => $pengumuman]);
    }
}
