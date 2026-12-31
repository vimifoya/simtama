<?php

namespace App\Services;

use App\Enums\Peran;
use App\Enums\StatusKompre;
use App\Models\Dosen;
use App\Models\KomprePendaftaran;
use App\Models\Mahasiswa;
use App\Models\Periode;
use App\Models\User;
use App\Notifications\Pemberitahuan;
use App\Support\Pengaturan;
use App\Support\SyaratAlur;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Notification;

/**
 * Pendaftaran & pendataan Ujian Komprehensif (ujiannya berjalan di luar sistem):
 * daftar (akhir bulan) → setuju Dosen PA → verifikasi staf → penguji & jadwal → nilai.
 */
class LayananKompre
{
    public function __construct(protected Pengaturan $pengaturan) {}

    /** @return list<string> alasan mahasiswa belum bisa mendaftar; kosong = bisa. */
    public function hambatan(Mahasiswa $m, ?Periode $periode): array
    {
        $alasan = [];
        if ($m->status !== 'aktif') {
            $alasan[] = 'Status mahasiswa bukan aktif.';
        }
        if ($m->lulusKompre()) {
            $alasan[] = 'Anda sudah lulus Ujian Komprehensif.';

            return $alasan;
        }
        $berjalan = $m->kompre()->berjalan()->with('periode')->first();
        // Memperbaiki pendaftaran yang sudah masuk: syarat tidak diperiksa ulang walau aturannya baru berubah.
        if (! ($berjalan && $periode && $berjalan->periode_id === $periode->id)) {
            $kelompok = SyaratAlur::kelompok($m);
            $akademik = SyaratAlur::nilai('akademik', 'kompre', $kelompok) ? app(LayananAkademik::class)->hambatan($m) : [];
            array_push($alasan, ...$akademik);
            $sks = SyaratAlur::nilai('sks', 'kompre', $kelompok);
            if (! $akademik && $m->sks_lulus < $sks) {
                $alasan[] = "SKS lulus {$m->sks_lulus}, minimal {$sks} SKS.";
            }
            $ipk = SyaratAlur::nilai('ipk', 'kompre', $kelompok);
            if ($m->ipk !== null && (float) $m->ipk < $ipk) {
                $alasan[] = 'IPK '.number_format((float) $m->ipk, 2).', minimal '.number_format($ipk, 2).'.';
            }
        }
        if ($berjalan && (! $periode || $berjalan->periode_id !== $periode->id)) {
            $alasan[] = 'Masih ada pendaftaran periode '.$berjalan->periode->label().' yang berjalan.';
        }
        if (! $periode) {
            $alasan[] = 'Pendaftaran Kompre sedang ditutup.';
        }

        return $alasan;
    }

    /** Simpan pendaftaran baru, atau kirim ulang setelah perbaikan pada periode yang sama. */
    public function daftar(Mahasiswa $m, Periode $periode, array $data): KomprePendaftaran
    {
        $k = KomprePendaftaran::query()->firstOrNew(['mahasiswa_id' => $m->id, 'periode_id' => $periode->id]);
        $k->fill($data + [
            'sks_saat_daftar' => $m->sks_lulus,
            'ipk_saat_daftar' => $m->ipk,
            'pa_id' => $m->dosen_pa_id,
            'pa_at' => null,
            'status' => $m->dosen_pa_id ? StatusKompre::Diajukan : StatusKompre::DisetujuiPa,
        ]);
        $k->save();

        if ($m->dosenPa?->user) {
            $m->dosenPa->user->notify(new Pemberitahuan('Persetujuan Kompre', "{$m->nama} ({$m->nim}) mendaftar Ujian Komprehensif dan menunggu persetujuan Anda sebagai Dosen PA.", route('dosen.kompre'), 'clipboard'));
        } else {
            $this->kabariStaf('Pendaftar Kompre baru', "{$m->nama} ({$m->nim}) mendaftar Kompre {$periode->label()} (tanpa Dosen PA).");
        }

        return $k;
    }

    public function setujuiPa(KomprePendaftaran $k): void
    {
        abort_unless($k->status === StatusKompre::Diajukan, 422);
        $k->update(['status' => StatusKompre::DisetujuiPa, 'pa_at' => now(), 'catatan' => null]);
        $this->kabariMahasiswa($k, 'Kompre disetujui Dosen PA', 'Pendaftaran Kompre Anda disetujui Dosen PA dan menunggu verifikasi berkas oleh staf prodi.');
        $this->kabariStaf('Berkas Kompre perlu diverifikasi', "{$k->mahasiswa->nama} ({$k->mahasiswa->nim}) sudah disetujui Dosen PA.");
    }

    public function kembalikan(KomprePendaftaran $k, string $catatan, string $oleh): void
    {
        abort_unless(in_array($k->status, [StatusKompre::Diajukan, StatusKompre::DisetujuiPa, StatusKompre::Peserta], true), 422);
        $k->update(['status' => StatusKompre::Perbaikan, 'catatan' => $catatan, 'pa_at' => null]);
        $this->kabariMahasiswa($k, 'Pendaftaran Kompre perlu perbaikan', "Catatan {$oleh}: {$catatan}");
    }

    public function verifikasi(KomprePendaftaran $k, User $staf): void
    {
        abort_unless($k->status === StatusKompre::DisetujuiPa, 422);
        $k->update(['status' => StatusKompre::Peserta, 'diverifikasi_oleh' => $staf->id, 'diverifikasi_at' => now(), 'catatan' => null]);
        $this->kabariMahasiswa($k, 'Anda peserta Ujian Komprehensif', 'Berkas lengkap. Anda ditetapkan sebagai peserta Kompre periode '.$k->periode->label().'. Jadwal diumumkan setelah pendaftaran ditutup.');
    }

    public function atur(KomprePendaftaran $k, ?Dosen $penguji, ?CarbonInterface $jadwal, ?string $ruang): void
    {
        abort_unless($k->status === StatusKompre::Peserta, 422);
        $lamaPenguji = $k->penguji_id;
        $lamaJadwal = $k->jadwal?->toDateTimeString();
        $k->update(['penguji_id' => $penguji?->id, 'jadwal' => $jadwal, 'ruang' => $ruang]);

        if ($jadwal && $lamaJadwal !== $k->jadwal?->toDateTimeString()) {
            $waktu = $k->jadwal->translatedFormat('l, j F Y H:i');
            $this->kabariMahasiswa($k, 'Jadwal Kompre', "Ujian Komprehensif Anda: {$waktu}".($ruang ? ", {$ruang}" : '').'.');
        }
        if ($penguji?->user && $penguji->id !== $lamaPenguji) {
            $penguji->user->notify(new Pemberitahuan('Penguji Kompre (Klaster 2)', "Anda ditetapkan sebagai penguji KBK {$k->kbk} untuk {$k->mahasiswa->nama} ({$k->mahasiswa->nim}).", route('dosen.kompre'), 'clipboard'));
        }
    }

    public function nilai(KomprePendaftaran $k, float $k1, float $k2, User $oleh): void
    {
        abort_unless(in_array($k->status, [StatusKompre::Peserta, StatusKompre::Lulus, StatusKompre::TidakLulus], true), 422);
        $akhir = KomprePendaftaran::hitungAkhir($k1, $k2);
        $lulus = $akhir >= (float) $this->pengaturan->get('kompre.nilai_lulus');
        $k->update([
            'nilai_klaster1' => $k1, 'nilai_klaster2' => $k2, 'nilai_akhir' => $akhir,
            'status' => $lulus ? StatusKompre::Lulus : StatusKompre::TidakLulus,
            'dinilai_oleh' => $oleh->id, 'dinilai_at' => now(),
        ]);
        $this->kabariMahasiswa($k, 'Hasil Ujian Komprehensif', $lulus
            ? 'Selamat, Anda lulus Kompre dengan nilai akhir '.number_format($akhir, 2, ',', '.').'.'.($k->mahasiswa->skripsiAktif ? ' Syarat Kompre untuk Sidang sudah terpenuhi.' : ' Anda dapat mengajukan judul skripsi.')
            : 'Nilai akhir Anda '.number_format($akhir, 2, ',', '.').'. Silakan mendaftar kembali pada periode berikutnya.');
    }

    /** Catat kelulusan Kompre dari arsip sebelum SIMTAMA dipakai. */
    public function catatLama(Mahasiswa $m, Periode $periode, string $kbk, ?float $nilaiAkhir, User $oleh): KomprePendaftaran
    {
        return KomprePendaftaran::query()->updateOrCreate(['mahasiswa_id' => $m->id, 'periode_id' => $periode->id], [
            'kbk' => $kbk, 'tema' => '(data lama)', 'status' => StatusKompre::Lulus, 'nilai_akhir' => $nilaiAkhir,
            'pernyataan_tanpa_de' => true, 'sks_saat_daftar' => $m->sks_lulus, 'data_lama' => true,
            'diverifikasi_oleh' => $oleh->id, 'diverifikasi_at' => now(), 'dinilai_oleh' => $oleh->id, 'dinilai_at' => now(),
        ]);
    }

    protected function kabariMahasiswa(KomprePendaftaran $k, string $judul, string $pesan): void
    {
        $k->mahasiswa->user?->notify(new Pemberitahuan($judul, $pesan, route('mahasiswa.kompre'), 'clipboard'));
    }

    protected function kabariStaf(string $judul, string $pesan): void
    {
        $staf = User::role(Peran::Staf->value)->where('is_active', true)->get();
        Notification::send($staf, new Pemberitahuan($judul, $pesan, route('kelola.kompre'), 'clipboard'));
    }
}
