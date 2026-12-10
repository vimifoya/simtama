<?php

namespace App\Http\Controllers;

use App\Enums\Izin;
use App\Enums\Peran;
use App\Enums\StatusJudul;
use App\Enums\StatusKompre;
use App\Models\BimbinganLog;
use App\Models\Dosen;
use App\Models\KomprePendaftaran;
use App\Models\Mahasiswa;
use App\Models\PengajuanJudul;
use App\Models\Pengumuman;
use App\Models\PermohonanAcc;
use App\Models\Persetujuan;
use App\Models\User;
use App\Services\BebanBimbingan;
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
            'tugas' => $this->tugas($user),
            'beban' => $beban->ringkasan(),
        ]);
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
        if ($user->can(Izin::PutuskanJudul->value)) {
            $t[] = ['send', 'Pengajuan judul menunggu keputusan', PengajuanJudul::where('status', StatusJudul::Diajukan)->count(), route('koord.judul')];
            $t[] = ['check-circle', 'ACC proposal menunggu Anda', PermohonanAcc::where('status', 'menunggu')->whereDoesntHave('persetujuan', fn ($p) => $p->where('peran', '!=', 'koord')->where('status', '!=', 'setuju'))->count(), route('koord.acc')];
        }
        if ($dosen = $user->dosen) {
            $t[] = ['book', 'Log bimbingan menunggu persetujuan', BimbinganLog::where('dosen_id', $dosen->id)->where('status', 'menunggu')->count(), route('dosen.persetujuan')];
            $t[] = ['check-circle', 'Permohonan ACC proposal', Persetujuan::where('dosen_id', $dosen->id)->where('status', 'menunggu')->whereHas('permohonan', fn ($q) => $q->where('status', 'menunggu'))->count(), route('dosen.persetujuan')];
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
