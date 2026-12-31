<?php

namespace App\Http\Controllers;

use App\Enums\Peran;
use App\Enums\StatusUjian;
use App\Enums\TahapSkripsi;
use App\Models\Dosen;
use App\Models\KomprePendaftaran;
use App\Models\Mahasiswa;
use App\Models\Pembimbing;
use App\Models\Pengumuman;
use App\Models\Skripsi;
use App\Models\Ujian;
use App\Models\UjianDosen;
use App\Models\User;
use App\Services\BebanBimbingan;
use App\Services\LangkahBerikutnya;
use App\Services\LaporanProdi;
use App\Services\LayananKontakDosen;
use App\Support\AkunTerdata;
use App\Support\PeriodePendaftaran;
use App\Support\Tugas;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request, PeriodePendaftaran $periode, BebanBimbingan $beban): View
    {
        $user = $request->user();
        $peran = $user->peranAktif();

        $ringkasan = in_array($peran, [Peran::Admin, Peran::Staf, Peran::KoordinatorProdi, Peran::KoordinatorSkripsi], true)
            ? [
                ['Mahasiswa aktif', Mahasiswa::query()->aktif()->count(), 'graduation', 'bg-navy-50 text-navy'],
                ['Dosen homebase', Dosen::query()->aktif()->homebase()->count(), 'briefcase', 'bg-gold-50 text-gold-700'],
                ['Dosen luar homebase', Dosen::query()->aktif()->where('homebase', false)->count(), 'globe', 'bg-sky-50 text-sky-700'],
                ['Akun aktif', User::query()->where('is_active', true)->count(), 'key', 'bg-emerald-50 text-emerald-700'],
            ]
            : [];

        return view('dashboard', [
            'peran' => $peran,
            'ringkasan' => $ringkasan,
            'statistik' => in_array($peran, [Peran::KoordinatorProdi, Peran::Admin], true) ? app(LaporanProdi::class)->statistik((int) date('Y')) : null,
            'periode' => $periode->ringkasan(),
            'pengumuman' => Pengumuman::query()->tampil()->orderByDesc('disematkan')->orderByDesc('terbit_pada')->limit(5)->get(),
            'mahasiswa' => $mhs = $user->mahasiswa()->with(['dosenPa', 'skripsiAktif.pembimbingAktif.dosen'])->first(),
            'langkah' => $mhs ? app(LangkahBerikutnya::class)->untuk($mhs) : null,
            'kompreSaya' => $mhs?->kompre()->with('periode')->orderByDesc('periode_id')->first(),
            'judulSaya' => $mhs?->pengajuanJudul()->latest()->first(),
            'dariPembimbing' => $mhs ? app(LayananKontakDosen::class)->pengumumanUntuk($mhs, 3) : collect(),
            'riwayatSaya' => $mhs?->riwayatTransisi()->belumSah()->first(),
            'tugas' => Tugas::untuk($user),
            'belumTerdata' => AkunTerdata::kurang($user),
            'beban' => $beban->ringkasan(),
            'jadwal' => Ujian::query()->with('skripsi.mahasiswa.user.foto')
                ->whereIn('status', [StatusUjian::Dijadwalkan, StatusUjian::Berlangsung])
                ->where('jadwal_mulai', '>=', today())->orderBy('jadwal_mulai')->limit(8)->get(),
            'jadwalSaya' => $user->dosen ? $this->jadwalDosen($user->dosen) : collect(),
            'mhsSaya' => $user->dosen ? $this->mahasiswaDosen($user->dosen) : collect(),
        ]);
    }

    /** Jadwal menguji/mendampingi seminar & Kompre milik dosen, mulai hari ini. */
    protected function jadwalDosen(Dosen $dosen)
    {
        $ujian = UjianDosen::query()->where('dosen_id', $dosen->id)
            ->whereHas('ujian', fn ($q) => $q->whereIn('status', [StatusUjian::Dijadwalkan, StatusUjian::Berlangsung])->where('jadwal_mulai', '>=', today()))
            ->with('ujian.skripsi.mahasiswa.user.foto')->get()
            ->map(fn (UjianDosen $ud) => [
                'waktu' => $ud->ujian->jadwal_mulai, 'jenis' => $ud->ujian->jenis->singkat(), 'peran' => Ujian::PERAN[$ud->peran] ?? $ud->peran,
                'ruang' => $ud->ujian->ruang, 'mhs' => $ud->ujian->skripsi->mahasiswa, 'url' => route('dosen.ujian'),
            ]);
        $kompre = KomprePendaftaran::query()->where('penguji_id', $dosen->id)->where('jadwal', '>=', today())
            ->with('mahasiswa.user.foto')->get()
            ->map(fn ($k) => [
                'waktu' => $k->jadwal, 'jenis' => 'Kompre', 'peran' => 'Penguji', 'ruang' => $k->ruang, 'mhs' => $k->mahasiswa, 'url' => route('dosen.kompre'),
            ]);

        return $ujian->concat($kompre)->sortBy('waktu')->values()->take(10);
    }

    /** Mahasiswa bimbingan skripsi (PU/PP aktif) & mahasiswa PA aktif, untuk kartu berfoto. */
    protected function mahasiswaDosen(Dosen $dosen)
    {
        $daftar = [];
        $bimbingan = Pembimbing::query()->where('dosen_id', $dosen->id)->where('aktif', true)
            ->whereHas('skripsi', fn ($q) => $q->where('aktif', true))
            ->with('skripsi.mahasiswa.user.foto')->get();
        foreach ($bimbingan as $p) {
            $m = $p->skripsi->mahasiswa;
            $daftar[$m->id] ??= ['mhs' => $m, 'peran' => [], 'tahap' => $p->skripsi->tahap->label(), 'urut' => $this->urutTahap($p->skripsi->tahap)];
            $daftar[$m->id]['peran'][] = strtoupper($p->peran);
        }
        $pa = Mahasiswa::query()->aktif()->where('dosen_pa_id', $dosen->id)->with('user.foto', 'skripsiAktif')->orderBy('nim')->get();
        foreach ($pa as $m) {
            $daftar[$m->id] ??= ['mhs' => $m, 'peran' => [], 'tahap' => $m->skripsiAktif?->tahap->label(), 'urut' => $this->urutTahap($m->skripsiAktif?->tahap)];
            $daftar[$m->id]['peran'][] = 'PA';
        }

        // Urut menurut tahap alur (proposal → administrasi akhir), lalu yang belum mulai skripsi, yang lulus paling bawah.
        return collect($daftar)->sortBy([['urut', 'asc'], fn ($a, $b) => strcmp($a['mhs']->nim, $b['mhs']->nim)])->values();
    }

    private function urutTahap(?TahapSkripsi $t): int
    {
        return match (true) {
            $t === null => 90,
            $t === TahapSkripsi::Lulus => 99,
            default => array_search($t, TahapSkripsi::cases(), true),
        };
    }

    public function gantiPeran(Request $request): RedirectResponse
    {
        $request->validate(['peran' => ['required', Rule::in($request->user()->getRoleNames()->all())]]);
        $request->session()->put('peran_aktif', $request->input('peran'));

        return redirect()->route('dashboard');
    }
}
