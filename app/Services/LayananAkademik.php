<?php

namespace App\Services;

use App\Enums\Peran;
use App\Enums\StatusKompre;
use App\Enums\StatusUjian;
use App\Models\Berkas;
use App\Models\DataAkademik;
use App\Models\Mahasiswa;
use App\Models\Ujian;
use App\Models\User;
use App\Notifications\Pemberitahuan;
use App\Support\KalenderKerja;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Data akademik mahasiswa reguler (SKS lulus, IPK, ada nilai D/E + transkrip):
 * diisi mahasiswa, disahkan Dosen PA. Bila PA tidak merespons dalam batas
 * `akademik.batas_pa_hari` hari kerja dosen, Koordinator Skripsi, Koordinator Prodi,
 * staf atau admin juga boleh mengesahkan. Syarat ujian membaca angka yang sudah sah
 * (kolom `mahasiswa.sks_lulus/ipk/ada_de`). Mahasiswa transisi: angka awal dari riwayat transisi; setelah riwayatnya sah
 * boleh mengajukan pembaruan lewat alur yang sama (`bisaPerbarui`), tetapi tidak pernah diblokir ujian (`berlaku` = false).
 */
class LayananAkademik
{
    /** Peran cadangan, urut prioritas label. */
    public const PERAN_CADANGAN = [Peran::KoordinatorSkripsi, Peran::KoordinatorProdi, Peran::Staf, Peran::Admin];

    public function __construct(protected KalenderKerja $kalender) {}

    /** Mahasiswa ini memakai alur data akademik disahkan PA (bukan mahasiswa transisi). */
    public function berlaku(Mahasiswa $m): bool
    {
        if (! config('simtama.akademik_wajib_sah', true)) {
            return false;
        }

        return ! $m->riwayatTransisi()->exists() && ! ($m->skripsiAktif?->isTransisi() ?? false);
    }

    public function transisi(Mahasiswa $m): bool
    {
        return $m->riwayatTransisi()->exists() || ($m->skripsiAktif?->isTransisi() ?? false);
    }

    /** Boleh membuka halaman Data akademik & mengajukan: reguler, atau transisi yang riwayatnya sudah sah (khusus pembaruan). */
    public function bisaPerbarui(Mahasiswa $m): bool
    {
        if (! config('simtama.akademik_wajib_sah', true)) {
            return false;
        }

        return $this->berlaku($m) || ($this->transisi($m) && ! $m->menungguRiwayat());
    }

    public function menunggu(Mahasiswa $m): ?DataAkademik
    {
        return $m->dataAkademik()->menunggu()->latest('id')->first();
    }

    public function terakhirSah(Mahasiswa $m): ?DataAkademik
    {
        return $m->dataAkademik()->where('status', 'sah')->latest('diputuskan_at')->latest('id')->first();
    }

    /** Ujian/Kompre terakhir yang sudah dilaksanakan: data harus diperbarui setelahnya. */
    public function ujianTerakhir(Mahasiswa $m): ?array
    {
        $kompre = $m->kompre()->whereIn('status', [StatusKompre::Lulus, StatusKompre::TidakLulus])->whereNotNull('jadwal')->latest('jadwal')->first();
        $ujian = Ujian::query()->whereHas('skripsi', fn ($q) => $q->where('mahasiswa_id', $m->id))
            ->whereIn('status', [StatusUjian::Selesai, StatusUjian::RevisiDisetujui])->whereNull('data_migrasi')
            ->whereNotNull('jadwal_mulai')->latest('jadwal_mulai')->first();
        $calon = array_filter([
            $kompre ? [CarbonImmutable::parse($kompre->jadwal), 'Ujian Komprehensif'] : null,
            $ujian ? [CarbonImmutable::parse($ujian->jadwal_mulai), $ujian->jenis->singkat()] : null,
        ]);
        usort($calon, fn ($a, $b) => $b[0] <=> $a[0]);

        return $calon[0] ?? null;
    }

    /**
     * Alasan mahasiswa belum boleh mendaftar ujian karena data akademik; kosong = boleh.
     *
     * @return list<string>
     */
    public function hambatan(Mahasiswa $m): array
    {
        if (! $this->berlaku($m)) {
            return [];
        }
        if ($this->menunggu($m)) {
            return ['Data akademik sedang menunggu pengesahan Dosen PA.'];
        }
        $sah = $this->terakhirSah($m);
        if (! $sah) {
            return ['Isi data akademik (SKS, IPK, transkrip) dan tunggu pengesahan Dosen PA.'];
        }
        $alasan = [];
        if ($sah->ada_de) {
            $alasan[] = 'Masih ada nilai D/E di transkrip.';
        }
        $titik = $this->ujianTerakhir($m);
        if ($titik && $sah->created_at->lt($titik[0])) {
            $alasan[] = "Perbarui data akademik setelah {$titik[1]} dan tunggu pengesahan Dosen PA.";
        }

        return $alasan;
    }

    /** Ringkasan untuk daftar syarat: [label, terpenuhi, keterangan] atau null bila tidak berlaku. */
    public function cek(Mahasiswa $m): ?array
    {
        if (! $this->berlaku($m)) {
            return null;
        }
        $h = $this->hambatan($m);

        return ['Data akademik disahkan Dosen PA', $h === [], $h[0] ?? null];
    }

    /** Batas PA merespons sebelum pengesah cadangan boleh mengesahkan. */
    public function batasPa(DataAkademik $d): CarbonImmutable
    {
        return $this->kalender->tambahHariKerja('dosen', $d->created_at, (int) pengaturan('akademik.batas_pa_hari'))->endOfDay();
    }

    public function lewatBatas(DataAkademik $d): bool
    {
        return ! $d->mahasiswa->dosen_pa_id || now()->gt($this->batasPa($d));
    }

    /** Peran cadangan akun ini (bukan PA), atau null. */
    public static function peranCadangan(User $u): ?string
    {
        foreach (self::PERAN_CADANGAN as $p) {
            if ($u->hasRole($p->value)) {
                return $p->value;
            }
        }

        return null;
    }

    /** Peran akun saat mengesahkan data ini, atau null bila tidak boleh (saat ini). */
    public function peranPengesah(User $u, DataAkademik $d): ?string
    {
        if ($u->dosen && $d->mahasiswa->dosen_pa_id === $u->dosen->id) {
            return 'pa';
        }
        $cadangan = self::peranCadangan($u);

        return $cadangan && $this->lewatBatas($d) ? $cadangan : null;
    }

    /** Daftar pengajuan yang boleh dilihat akun ini di halaman pengesahan. */
    public function untuk(User $u): Builder
    {
        $q = DataAkademik::query();
        if (self::peranCadangan($u)) {
            return $q;
        }

        return $q->whereHas('mahasiswa', fn ($w) => $w->where('dosen_pa_id', $u->dosen?->id ?? 0));
    }

    /** Jumlah menunggu yang bisa ditindak akun ini sekarang (lencana). */
    public function jumlahTugas(User $u): int
    {
        $cadangan = self::peranCadangan($u);
        $n = 0;
        foreach ($this->untuk($u)->menunggu()->with('mahasiswa')->get() as $d) {
            $pa = $u->dosen && $d->mahasiswa->dosen_pa_id === $u->dosen->id;
            if ($pa || ($cadangan && $this->lewatBatas($d))) {
                $n++;
            }
        }

        return $n;
    }

    /** Mahasiswa mengirim (atau mengganti yang masih menunggu) data akademik. */
    public function ajukan(Mahasiswa $m, array $data, ?Berkas $transkrip): DataAkademik
    {
        abort_unless($this->bisaPerbarui($m), 403);

        return DB::transaction(function () use ($m, $data, $transkrip) {
            $lama = $this->menunggu($m);
            if (! $transkrip && ! $lama?->transkrip_id) {
                throw ValidationException::withMessages(['transkrip' => 'Lampirkan transkrip/KHS terbaru.']);
            }
            $lama?->update(['status' => 'diganti']);
            $d = $m->dataAkademik()->create([
                'sks_lulus' => (int) $data['sks_lulus'],
                'ipk' => $data['ipk'],
                'ada_de' => (bool) $data['ada_de'],
                'transkrip_id' => $transkrip?->id ?? $lama->transkrip_id,
                'mk_pilihan' => array_key_exists('mk_pilihan', $data) ? $data['mk_pilihan'] : ($lama?->mk_pilihan ?? $m->mk_pilihan),
                'status' => 'menunggu',
            ]);

            $teks = "{$m->nama} ({$m->nim}) mengirim data akademik: {$d->sks_lulus} SKS, IPK ".number_format((float) $d->ipk, 2).'.';
            if ($m->dosenPa?->user) {
                $m->dosenPa->user->notify(new Pemberitahuan('Data akademik perlu disahkan', $teks, route('akademik.pengesahan'), 'graduation'));
            } else {
                $this->kabariCadangan('Data akademik perlu disahkan', $teks.' Mahasiswa belum punya Dosen PA.');
            }

            return $d;
        });
    }

    /** Sahkan; angka boleh dibetulkan pengesah (isian asli disimpan). */
    public function sahkan(DataAkademik $d, User $u, ?array $betulkan = null): void
    {
        $peran = $this->peranPengesah($u, $d);
        abort_unless($peran && $d->status === 'menunggu', 403);

        DB::transaction(function () use ($d, $u, $peran, $betulkan) {
            $ubah = ['status' => 'sah', 'diputuskan_oleh' => $u->id, 'peran_pengesah' => $peran, 'diputuskan_at' => now(), 'catatan' => null];
            if ($betulkan) {
                $baru = ['sks_lulus' => (int) $betulkan['sks_lulus'], 'ipk' => number_format((float) $betulkan['ipk'], 2, '.', ''), 'ada_de' => (bool) $betulkan['ada_de']];
                $asli = ['sks_lulus' => $d->sks_lulus, 'ipk' => number_format((float) $d->ipk, 2, '.', ''), 'ada_de' => $d->ada_de];
                if ($baru != $asli) {
                    $ubah += $baru + ['isian_awal' => $asli];
                }
            }
            $d->update($ubah);
            $d->mahasiswa->update(['sks_lulus' => $d->sks_lulus, 'ipk' => $d->ipk, 'ada_de' => $d->ada_de]
                + ($d->mk_pilihan !== null ? ['mk_pilihan' => $d->mk_pilihan] : []));
        });

        $pesan = 'Data akademik Anda disahkan '.($peran === 'pa' ? 'Dosen PA' : DataAkademik::PERAN[$peran]).": {$d->sks_lulus} SKS, IPK ".number_format((float) $d->ipk, 2).'.';
        if ($d->isian_awal) {
            $pesan .= ' Angka dibetulkan sesuai transkrip.';
        }
        $d->mahasiswa->user?->notify(new Pemberitahuan('Data akademik disahkan', $pesan, route('mahasiswa.akademik'), 'check-circle'));
    }

    public function tolak(DataAkademik $d, User $u, string $catatan): void
    {
        $peran = $this->peranPengesah($u, $d);
        abort_unless($peran && $d->status === 'menunggu', 403);
        $d->update(['status' => 'ditolak', 'catatan' => $catatan, 'diputuskan_oleh' => $u->id, 'peran_pengesah' => $peran, 'diputuskan_at' => now()]);
        $d->mahasiswa->user?->notify(new Pemberitahuan('Data akademik dikembalikan', "Catatan: {$catatan}", route('mahasiswa.akademik'), 'alert'));
    }

    /** Kabari pengesah cadangan sekali bila PA belum merespons sampai batas. Dijalankan scheduler harian. */
    public function ingatkanLewatBatas(): int
    {
        $lewat = DataAkademik::query()->menunggu()->whereNull('diingatkan_at')->with('mahasiswa')->get()
            ->filter(fn (DataAkademik $d) => $d->mahasiswa->dosen_pa_id && $this->lewatBatas($d));
        if ($lewat->isNotEmpty()) {
            DataAkademik::whereKey($lewat->modelKeys())->update(['diingatkan_at' => now()]);
            $this->kabariCadangan('Data akademik belum disahkan PA', "{$lewat->count()} data akademik mahasiswa melewati batas pengesahan Dosen PA dan bisa Anda sahkan.");
        }

        return $lewat->count();
    }

    protected function kabariCadangan(string $judul, string $pesan): void
    {
        User::role([Peran::KoordinatorSkripsi->value, Peran::Staf->value])->where('is_active', true)->get()
            ->each(fn (User $u) => $u->notify(new Pemberitahuan($judul, $pesan, route('akademik.pengesahan'), 'graduation')));
    }
}
