<?php

namespace App\Services;

use App\Enums\HasilUjian;
use App\Enums\Jalur;
use App\Enums\JenisUjian;
use App\Enums\StatusUjian;
use App\Enums\TahapSkripsi;
use App\Models\Skripsi;
use App\Models\Ujian;
use App\Notifications\Pemberitahuan;
use App\Support\Pengaturan;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Pengingat tenggat otomatis (scheduler harian): batas revisi Minor/Major, batas Semhas (12 bulan setelah Sempro),
 * batas Sidang reguler (3 bulan setelah Semhas) dan publikasi (6 bulan setelah Sempro).
 * Dikirim ke mahasiswa, PU, dan PP pada H-n (pengaturan `pengingat.hari`, bawaan 14 & 3), masing-masing sekali.
 * Bila scheduler terlewat, pengingat yang paling dekat dengan sisa hari tetap dikirim (yang lebih jauh dianggap terkirim).
 */
class LayananPengingat
{
    public function __construct(protected Pengaturan $pengaturan, protected LayananUjian $ujian) {}

    /** @return list<int> urut menurun, mis. [14, 3] */
    public function hari(): array
    {
        return collect((array) $this->pengaturan->get('pengingat.hari'))->map(fn ($h) => (int) $h)->filter(fn ($h) => $h > 0)->unique()->sortDesc()->values()->all();
    }

    /**
     * Semua tenggat yang sedang berjalan.
     *
     * @return list<array{kunci: string, skripsi: Skripsi, batas: CarbonImmutable, apa: string, url: string, url_dosen: string}>
     */
    public function tenggat(): array
    {
        $daftar = [];

        // Revisi setelah seminar/sidang.
        $revisi = Ujian::query()->where('status', StatusUjian::Selesai)->whereIn('hasil', [HasilUjian::Minor, HasilUjian::Major])
            ->whereNotNull('batas_revisi')->with('skripsi.mahasiswa.user', 'skripsi.pembimbingAktif.dosen.user')->get();
        foreach ($revisi as $u) {
            if (! $u->skripsi?->aktif) {
                continue;
            }
            $daftar[] = [
                'kunci' => "revisi:{$u->id}", 'skripsi' => $u->skripsi, 'batas' => CarbonImmutable::parse($u->batas_revisi)->startOfDay(),
                'apa' => 'batas revisi '.$u->jenis->singkat(), 'url' => route('mahasiswa.ujian'), 'url_dosen' => route('dosen.bimbingan'),
            ];
        }

        // Batas antar-tahap.
        $berjalan = Skripsi::query()->aktif()->whereIn('tahap', [TahapSkripsi::Penelitian->value, TahapSkripsi::Semhas->value, TahapSkripsi::Artikel->value, TahapSkripsi::Sidang->value])
            ->with('mahasiswa.user', 'pembimbingAktif.dosen.user')->get();
        foreach ($berjalan as $s) {
            $jenis = match (true) {
                $s->jalur === Jalur::Reguler && in_array($s->tahap, [TahapSkripsi::Penelitian, TahapSkripsi::Semhas], true) => JenisUjian::Semhas,
                default => JenisUjian::Sidang,
            };
            // Sudah mendaftar ujian itu → tidak perlu diingatkan.
            if ($s->ujian()->where('jenis', $jenis->value)->whereIn('status', StatusUjian::berjalanSemua())->exists()) {
                continue;
            }
            if ($b = $this->ujian->batasWaktu($s, $jenis)) {
                $daftar[] = [
                    'kunci' => "{$jenis->value}:{$s->id}", 'skripsi' => $s, 'batas' => $b['batas'],
                    'apa' => "batas daftar {$jenis->singkat()} ({$this->pengaturan->get($jenis === JenisUjian::Semhas ? 'semhas.maks_bulan' : ($s->jalur === Jalur::Reguler ? 'sidang.maks_bulan' : 'sidang.publikasi_maks_bulan'))} bulan setelah {$b['dari']})",
                    'url' => route('mahasiswa.ujian'), 'url_dosen' => route('dosen.bimbingan'),
                ];
            }
        }

        return $daftar;
    }

    /** Kirim pengingat yang jatuh tempo hari ini. @return int jumlah tenggat yang diingatkan */
    public function kirim(?CarbonImmutable $hariIni = null): int
    {
        $hariIni = ($hariIni ?? CarbonImmutable::today())->startOfDay();
        $hari = $this->hari();
        if (! $hari) {
            return 0;
        }
        $n = 0;
        foreach ($this->tenggat() as $t) {
            $sisa = (int) $hariIni->diffInDays($t['batas'], false);
            if ($sisa < 0) {
                continue;
            }
            // Pengingat yang jatuh tempo: semua H-n dengan n ≥ sisa. Yang dikirim hanya yang terdekat.
            $jatuh = array_values(array_filter($hari, fn ($h) => $sisa <= $h));
            if (! $jatuh) {
                continue;
            }
            $dasar = $t['kunci'].':'.$t['batas']->toDateString().':';
            $sudah = DB::table('pengingat_tenggat')->whereIn('kunci', array_map(fn ($h) => $dasar.$h, $jatuh))->pluck('kunci')->all();
            $belum = array_values(array_filter($jatuh, fn ($h) => ! in_array($dasar.$h, $sudah, true)));
            if (! $belum || in_array($dasar.min($jatuh), $sudah, true)) {
                continue;
            }
            foreach ($belum as $h) {
                DB::table('pengingat_tenggat')->insertOrIgnore([
                    'kunci' => $dasar.$h, 'skripsi_id' => $t['skripsi']->id, 'batas' => $t['batas']->toDateString(), 'hari' => $h, 'dikirim_at' => now(),
                ]);
            }
            $this->beritahu($t, $sisa);
            $n++;
        }

        return $n;
    }

    /** @param array{skripsi: Skripsi, batas: CarbonImmutable, apa: string, url: string, url_dosen: string} $t */
    protected function beritahu(array $t, int $sisa): void
    {
        $kapan = $sisa === 0 ? 'hari ini' : "{$sisa} hari lagi";
        $tgl = $t['batas']->translatedFormat('j F Y');
        $m = $t['skripsi']->mahasiswa;

        $m->user?->notify(new Pemberitahuan(
            'Tenggat '.$kapan, ucfirst($t['apa'])." jatuh pada {$tgl} ({$kapan}).", $t['url'], 'clock'));
        foreach ($t['skripsi']->pembimbingAktif as $pb) {
            $pb->dosen?->user?->notify(new Pemberitahuan(
                'Tenggat mahasiswa bimbingan', "{$m->nama} ({$m->nim}): {$t['apa']} jatuh pada {$tgl} ({$kapan}).", $t['url_dosen'], 'clock'));
        }
    }
}
