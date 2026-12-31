<?php

namespace App\Support;

use App\Enums\Izin;
use App\Enums\StatusJudul;
use App\Enums\StatusKompre;
use App\Enums\StatusUjian;
use App\Listeners\CatatLogSistem;
use App\Models\AkunDrive;
use App\Models\BimbinganLog;
use App\Models\Cadangan;
use App\Models\KomprePendaftaran;
use App\Models\LaporanMasalah;
use App\Models\Mahasiswa;
use App\Models\MinatTawaran;
use App\Models\PengajuanJudul;
use App\Models\PermohonanAcc;
use App\Models\Persetujuan;
use App\Models\Skripsi;
use App\Models\Ujian;
use App\Models\UjianDosen;
use App\Models\User;
use App\Services\LayananAkademik;
use App\Services\LayananJadwal;
use App\Services\LayananLaporanMasalah;
use App\Services\LayananReviewJudul;
use App\Services\LayananTasted;
use App\Services\LayananTawaran;
use App\Services\LayananTransisi;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/** Daftar hal yang menunggu tindakan pengguna (kartu "Perlu tindakan" di beranda + lencana angka di sidebar). */
class Tugas
{
    /** @return list<array{0: string, 1: string, 2: int, 3: string}> [ikon, label, jumlah, url] */
    public static function untuk(User $user): array
    {
        // Dihitung sekali per request (beranda + sidebar memakai hasil yang sama).
        $kunci = 'tugas.'.$user->id;
        if (! request()->attributes->has($kunci)) {
            request()->attributes->set($kunci, self::hitung($user));
        }

        return request()->attributes->get($kunci);
    }

    /**
     * Jumlah tugas per halaman menu (path URL tanpa query) untuk lencana angka di sidebar.
     *
     * @return array<string, int>
     */
    public static function perMenu(User $user): array
    {
        $hasil = [];
        foreach (self::untuk($user) as [, , $n, $url]) {
            if ($n > 0) {
                $path = rtrim((string) parse_url($url, PHP_URL_PATH), '/');
                $hasil[$path] = ($hasil[$path] ?? 0) + $n;
            }
        }

        return $hasil;
    }

    protected static function hitung(User $user): array
    {
        $t = [];
        $m = $user->mahasiswa;
        if ($m) {
            $r = $m->riwayatTransisi()->whereIn('status', ['draf', 'ditolak'])->first();
            if ($r) {
                $t[] = ['switch', $r->status === 'ditolak' ? 'Riwayat skripsi perlu diperbaiki' : 'Riwayat skripsi belum dikirim', 1, route('mahasiswa.transisi')];
            }
        }
        if ($m && ($ak = app(LayananAkademik::class))->berlaku($m) && ! $ak->menunggu($m) && $ak->hambatan($m)) {
            $t[] = ['graduation', 'Data akademik perlu diisi/diperbarui', 1, route('mahasiswa.akademik')];
        }
        if ($user->dosen || LayananAkademik::peranCadangan($user)) {
            $t[] = ['graduation', 'Data akademik menunggu pengesahan', app(LayananAkademik::class)->jumlahTugas($user), route('akademik.pengesahan')];
        }
        if ($m && app(LayananTawaran::class)->terpilihBelumDiajukan($m)) {
            $t[] = ['send', 'Anda terpilih di tawaran judul, ajukan judulnya', 1, route('mahasiswa.skripsi')];
        }
        if ($user->can(Izin::KelolaMaster->value)) {
            $t[] = ['user-check', 'Pendaftar akun (QR) perlu ditinjau', Mahasiswa::query()->whereNotNull('daftar_mandiri_at')->whereNull('ditinjau_at')->count(), route('kelola.aktivasi')];
        }
        if ($user->can(Izin::KelolaAkun->value)) {
            $t[] = ['alert', 'Akun belum terdata', AkunTerdata::jumlah(), route('akun.index', ['terdata' => 1])];
        }
        if ($user->can(Izin::KelolaKompre->value)) {
            $t[] = ['clipboard', 'Berkas Kompre perlu diverifikasi', KomprePendaftaran::where('status', StatusKompre::DisetujuiPa)->count(), route('kelola.kompre', ['status' => 'disetujui_pa', 'periode' => 0])];
            $t[] = ['calendar', 'Peserta Kompre belum dijadwalkan', KomprePendaftaran::where('status', StatusKompre::Peserta)->whereNull('jadwal')->count(), route('kelola.kompre', ['status' => 'peserta', 'periode' => 0])];
            $t[] = ['award', 'Kompre sudah diuji, nilai belum masuk', KomprePendaftaran::where('status', StatusKompre::Peserta)->where('jadwal', '<', now())->count(), route('kelola.kompre', ['status' => 'peserta', 'periode' => 0])];
        }
        if ($user->can(Izin::KelolaUjian->value)) {
            $t[] = ['clipboard', 'Berkas seminar perlu diverifikasi', Ujian::where('status', StatusUjian::Diajukan)->count(), route('kelola.ujian', ['status' => StatusUjian::Diajukan->value, 'periode' => 0])];
            $t[] = ['calendar', 'Seminar siap dijadwalkan', Ujian::where('status', StatusUjian::PengujiDitetapkan)->whereNull('draf_mulai')->count(), route('kelola.jadwal')];
            if (LayananTasted::aktif()) {
                $t[] = ['file', 'Seminar perlu dicatat/diperbarui di TASTED', LayananTasted::jumlahTugas(), route('kelola.tasted', ['tab' => LayananTasted::query('perlu')->exists() ? 'perlu' : 'belum'])];
            }
            $t[] = ['users', 'Seminar hari ini', Ujian::where('status', StatusUjian::Dijadwalkan)->whereDate('jadwal_mulai', today())->count(), route('kelola.ujian', ['status' => StatusUjian::Dijadwalkan->value, 'periode' => 0])];
        }
        if ($user->can(Izin::PutuskanJudul->value)) {
            $t[] = ['award', 'Seminar menunggu penetapan penguji', Ujian::where('status', StatusUjian::Terverifikasi)->count(), route('koord.penguji')];
            $t[] = ['sparkles', 'Tawaran judul dosen menunggu ACC', LayananTawaran::jumlahMenunggu(), route('koord.tawaran')];
            $t[] = ['send', 'Pengajuan judul menunggu keputusan', PengajuanJudul::whereIn('status', [StatusJudul::Diajukan, StatusJudul::HasilReview])->count(), route('koord.judul')];
            $t[] = ['clock', 'Review judul lewat tenggat', PengajuanJudul::where('status', StatusJudul::Direview)->whereHas('review', fn ($q) => $q->menunggu()->where('tenggat', '<', today()))->count(), route('koord.judul', ['status' => StatusJudul::Direview->value])];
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
            $t[] = ['user-check', 'Konfirmasi kesediaan menguji', app(LayananJadwal::class)->perluKonfirmasi($dosen) ? 1 : 0, route('dosen.kesediaan')];
            $t[] = ['clipboard', 'Judul menunggu review Anda', LayananReviewJudul::jumlahMenunggu($dosen), route('dosen.review')];
            $t[] = ['send', 'Peminat tawaran judul menunggu pilihan', MinatTawaran::query()->where('status', 'menunggu')->whereHas('tawaran', fn ($q) => $q->where('dosen_id', $dosen->id))->count(), route('dosen.tawaran')];
            $t[] = ['book', 'Log bimbingan menunggu persetujuan', BimbinganLog::where('dosen_id', $dosen->id)->where('status', 'menunggu')->count(), route('dosen.persetujuan')];
            $t[] = ['check-circle', 'Permohonan ACC / rekomendasi', Persetujuan::where('dosen_id', $dosen->id)->where('status', 'menunggu')->whereHas('permohonan', fn ($q) => $q->where('status', 'menunggu'))->count(), route('dosen.persetujuan')];
            $t[] = ['award', 'Nilai seminar belum Anda isi', UjianDosen::where('dosen_id', $dosen->id)->whereIn('kehadiran', ['luring', 'daring'])->whereNull('dinilai_at')->whereHas('ujian', fn ($q) => $q->where('status', StatusUjian::Berlangsung))->count(), route('dosen.ujian')];
            $t[] = ['file', 'Revisi seminar menunggu persetujuan', UjianDosen::where('dosen_id', $dosen->id)->where('revisi_status', 'menunggu')->count(), route('dosen.ujian')];
            $t[] = ['book', 'Naskah seminar belum dikonfirmasi', UjianDosen::where('dosen_id', $dosen->id)->whereNull('naskah_diterima_at')->whereHas('ujian', fn ($q) => $q->where('status', StatusUjian::Dijadwalkan))->count(), route('dosen.ujian')];
            $t[] = ['user-check', 'Kompre mahasiswa PA menunggu persetujuan', KomprePendaftaran::where('pa_id', $dosen->id)->where('status', StatusKompre::Diajukan)->count(), route('dosen.kompre')];
            $t[] = ['award', 'Jadwal menguji Kompre mendatang', KomprePendaftaran::where('penguji_id', $dosen->id)->where('jadwal', '>=', now())->count(), route('dosen.kompre')];
        }

        if (LaporanMasalah::query()->where('user_id', $user->id)->exists()) {
            $t[] = ['alert', 'Laporan masalah menunggu jawaban Anda', LayananLaporanMasalah::jumlahPerluPelapor($user), route('laporan.masalah')];
        }
        if ($user->hasRole('admin') && $user->can(Izin::KelolaLaporanMasalah->value)) {
            $t[] = ['alert', 'Laporan masalah sistem', LayananLaporanMasalah::jumlahPerluAdmin(), route('admin.laporan-masalah')];
        }
        if ($user->hasRole('admin') && ($n = self::masalahSistem()) > 0) {
            $t[] = ['gauge', 'Kesehatan sistem perlu dicek', $n, route('admin.kesehatan')];
        }

        return $t;
    }

    /** Pemeriksaan murah untuk lencana admin: cron macet, antrean gagal, akun Drive bermasalah, cadangan lama. */
    public static function masalahSistem(): int
    {
        try {
            $cron = Cache::get(CatatLogSistem::CRON_TERAKHIR);
            $n = (int) (! $cron || Carbon::parse($cron)->lt(now()->subHour()));
            $n += (int) DB::table('failed_jobs')->exists();
            $n += (int) AkunDrive::query()->whereNotNull('galat')->exists();
            $n += (int) (pengaturan('cadangan.aktif') && ! Cadangan::query()->where('status', 'ok')->where('created_at', '>=', now()->subHours(36))->exists());

            return $n;
        } catch (\Throwable) {
            return 0;
        }
    }
}
