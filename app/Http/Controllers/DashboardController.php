<?php

namespace App\Http\Controllers;

use App\Enums\Izin;
use App\Enums\Peran;
use App\Enums\StatusJudul;
use App\Enums\StatusKompre;
use App\Enums\StatusUjian;
use App\Enums\TahapSkripsi;
use App\Models\BimbinganLog;
use App\Models\Dosen;
use App\Models\KomprePendaftaran;
use App\Models\Mahasiswa;
use App\Models\Pembimbing;
use App\Models\PengajuanJudul;
use App\Models\Pengumuman;
use App\Models\PermohonanAcc;
use App\Models\Persetujuan;
use App\Models\Skripsi;
use App\Models\Ujian;
use App\Models\UjianDosen;
use App\Models\User;
use App\Services\BebanBimbingan;
use App\Services\LayananTransisi;
use App\Support\PeriodePendaftaran;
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
            'periode' => $periode->ringkasan(),
            'pengumuman' => Pengumuman::query()->tampil()->orderByDesc('disematkan')->orderByDesc('terbit_pada')->limit(5)->get(),
            'mahasiswa' => $mhs = $user->mahasiswa()->with(['dosenPa', 'skripsiAktif.pembimbingAktif.dosen'])->first(),
            'kompreSaya' => $mhs?->kompre()->with('periode')->orderByDesc('periode_id')->first(),
            'judulSaya' => $mhs?->pengajuanJudul()->latest()->first(),
            'riwayatSaya' => $mhs?->riwayatTransisi()->belumSah()->first(),
            'tugas' => $this->tugas($user),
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

    /** Daftar hal yang menunggu tindakan pengguna, sesuai peran & data. */
    protected function tugas(User $user): array
    {
        $t = [];
        if ($user->can(Izin::KelolaKompre->value)) {
            $t[] = ['clipboard', 'Berkas Kompre perlu diverifikasi', KomprePendaftaran::where('status', StatusKompre::DisetujuiPa)->count(), route('kelola.kompre', ['status' => 'disetujui_pa', 'periode' => 0])];
            $t[] = ['calendar', 'Peserta Kompre belum dijadwalkan', KomprePendaftaran::where('status', StatusKompre::Peserta)->whereNull('jadwal')->count(), route('kelola.kompre', ['status' => 'peserta', 'periode' => 0])];
            $t[] = ['award', 'Kompre sudah diuji, nilai belum masuk', KomprePendaftaran::where('status', StatusKompre::Peserta)->where('jadwal', '<', now())->count(), route('kelola.kompre', ['status' => 'peserta', 'periode' => 0])];
        }
        if ($user->can(Izin::KelolaUjian->value)) {
            $t[] = ['clipboard', 'Berkas seminar perlu diverifikasi', Ujian::where('status', StatusUjian::Diajukan)->count(), route('kelola.ujian', ['status' => StatusUjian::Diajukan->value, 'periode' => 0])];
            $t[] = ['calendar', 'Seminar siap dijadwalkan', Ujian::where('status', StatusUjian::PengujiDitetapkan)->count(), route('kelola.ujian', ['status' => StatusUjian::PengujiDitetapkan->value, 'periode' => 0])];
            $t[] = ['users', 'Seminar hari ini', Ujian::where('status', StatusUjian::Dijadwalkan)->whereDate('jadwal_mulai', today())->count(), route('kelola.ujian', ['status' => StatusUjian::Dijadwalkan->value, 'periode' => 0])];
        }
        if ($user->can(Izin::PutuskanJudul->value)) {
            $t[] = ['award', 'Seminar menunggu penetapan penguji', Ujian::where('status', StatusUjian::Terverifikasi)->count(), route('koord.penguji')];
            $t[] = ['send', 'Pengajuan judul menunggu keputusan', PengajuanJudul::where('status', StatusJudul::Diajukan)->count(), route('koord.judul')];
            $t[] = ['check-circle', 'ACC proposal menunggu Anda', PermohonanAcc::whereIn('jenis', PermohonanAcc::jenisUntukAkhir('koord'))->where('status', 'menunggu')->whereDoesntHave('persetujuan', fn ($p) => $p->whereIn('peran', ['pu', 'pp'])->where('status', '!=', 'setuju'))->count(), route('koord.acc')];
        }
        if ($user->can(Izin::SetujuiSidang->value)) {
            $t[] = ['check-circle', 'Rekomendasi sidang menunggu Anda', PermohonanAcc::whereIn('jenis', PermohonanAcc::jenisUntukAkhir('kaprodi'))->where('status', 'menunggu')->whereDoesntHave('persetujuan', fn ($p) => $p->whereIn('peran', ['pu', 'pp'])->where('status', '!=', 'setuju'))->count(), route('kaprodi.sidang')];
        }
        if (LayananTransisi::verifikatorUmum($user) || $user->dosen) {
            $t[] = ['switch', 'Riwayat mahasiswa transisi menunggu verifikasi', app(LayananTransisi::class)->untuk($user)->where('status', 'dikirim')->count(), route('transisi.verifikasi')];
        }
        if ($user->can(Izin::KelolaKelulusan->value)) {
            $t[] = ['award', 'Administrasi akhir perlu diperiksa', Skripsi::where('aktif', true)->where('akhir_status', 'diajukan')->count(), route('kelola.kelulusan')];
        }
        if ($dosen = $user->dosen) {
            $t[] = ['book', 'Log bimbingan menunggu persetujuan', BimbinganLog::where('dosen_id', $dosen->id)->where('status', 'menunggu')->count(), route('dosen.persetujuan')];
            $t[] = ['check-circle', 'Permohonan ACC / rekomendasi', Persetujuan::where('dosen_id', $dosen->id)->where('status', 'menunggu')->whereHas('permohonan', fn ($q) => $q->where('status', 'menunggu'))->count(), route('dosen.persetujuan')];
            $t[] = ['award', 'Nilai seminar belum Anda isi', UjianDosen::where('dosen_id', $dosen->id)->whereIn('kehadiran', ['luring', 'daring'])->whereNull('dinilai_at')->whereHas('ujian', fn ($q) => $q->where('status', StatusUjian::Berlangsung))->count(), route('dosen.ujian')];
            $t[] = ['file', 'Revisi seminar menunggu persetujuan', UjianDosen::where('dosen_id', $dosen->id)->where('revisi_status', 'menunggu')->count(), route('dosen.ujian')];
            $t[] = ['book', 'Naskah seminar belum dikonfirmasi', UjianDosen::where('dosen_id', $dosen->id)->whereNull('naskah_diterima_at')->whereHas('ujian', fn ($q) => $q->where('status', StatusUjian::Dijadwalkan))->count(), route('dosen.ujian')];
            $t[] = ['user-check', 'Kompre mahasiswa PA menunggu persetujuan', KomprePendaftaran::where('pa_id', $dosen->id)->where('status', StatusKompre::Diajukan)->count(), route('dosen.kompre')];
            $t[] = ['award', 'Jadwal menguji Kompre mendatang', KomprePendaftaran::where('penguji_id', $dosen->id)->where('jadwal', '>=', now())->count(), route('dosen.kompre')];
        }

        return $t;
    }

    public function gantiPeran(Request $request): RedirectResponse
    {
        $request->validate(['peran' => ['required', Rule::in($request->user()->getRoleNames()->all())]]);
        $request->session()->put('peran_aktif', $request->input('peran'));

        return redirect()->route('dashboard');
    }
}
