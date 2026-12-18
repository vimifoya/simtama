<?php

namespace App\Http\Controllers\Publik;

use App\Enums\StatusUjian;
use App\Enums\TahapSkripsi;
use App\Http\Controllers\Controller;
use App\Models\Dosen;
use App\Models\Pengumuman;
use App\Models\Skripsi;
use App\Models\TawaranJudul;
use App\Models\Ujian;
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

        // Seminar/sidang terjadwal yang terbuka untuk audiens.
        $jadwal = Ujian::query()->with('skripsi.mahasiswa:id,nama,nim')
            ->whereIn('status', [StatusUjian::Dijadwalkan, StatusUjian::Berlangsung])
            ->where('jadwal_mulai', '>=', today())
            ->orderBy('jadwal_mulai')->limit(5)->get();

        // Angka ringkas untuk pita statistik. Tidak di-cache agar kelulusan/jadwal baru langsung tampil (empat COUNT kecil).
        $angka = [
            'berjalan' => Skripsi::query()->where('aktif', true)->where('tahap', '!=', TahapSkripsi::Lulus->value)->count(),
            'terjadwal' => Ujian::query()->where('status', StatusUjian::Dijadwalkan)->where('jadwal_mulai', '>=', today())->count(),
            'lulus' => Skripsi::query()->where('tahap', TahapSkripsi::Lulus->value)->whereYear('tgl_lulus', today()->year)->count(),
            'dosen' => Dosen::query()->where('aktif', true)->count(),
        ];

        return view('publik.beranda', [
            'jadwal' => $jadwal,
            'tawaran' => TawaranJudul::query()->tampil()->with('dosen')
                ->withCount(['minat as terpilih_count' => fn ($q) => $q->where('status', 'dipilih')])->latest()->limit(9)->get(),
            'angka' => $angka,
            'arsip' => ArsipController::query()->orderByDesc('tgl_lulus')->orderByDesc('id')->limit(6)->get(),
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
