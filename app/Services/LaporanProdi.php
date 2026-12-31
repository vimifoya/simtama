<?php

namespace App\Services;

use App\Enums\HasilUjian;
use App\Enums\Jalur;
use App\Enums\JenisUjian;
use App\Enums\StatusUjian;
use App\Enums\TahapSkripsi;
use App\Models\BimbinganLog;
use App\Models\Dosen;
use App\Models\PengajuanJudul;
use App\Models\RiwayatJadwal;
use App\Models\Skripsi;
use App\Models\Ujian;
use App\Models\UjianDosen;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Rekap & laporan prodi (hanya baca): ringkasan tahap, mahasiswa yang perlu perhatian,
 * seminar/sidang per bulan, kelulusan, dan kinerja dosen. Dipakai halaman /laporan dan unduhan CSV.
 */
class LaporanProdi
{
    public function __construct(protected LayananUjian $ujian) {}

    /** Skripsi berjalan (aktif, belum lulus). */
    protected function berjalan(): Collection
    {
        return Skripsi::query()->aktif()->where('tahap', '!=', TahapSkripsi::Lulus->value)->with('mahasiswa')->get();
    }

    /** @return array{berjalan: int, lulus: int, rata_bulan: ?float, rata_nilai: ?float, judul_baru: int, per_tahap: list<array{tahap: TahapSkripsi, reguler: int, publikasi: int, total: int}>} */
    public function ringkasan(int $tahun): array
    {
        $berjalan = $this->berjalan();
        $lulus = $this->lulusan($tahun);
        $perTahap = collect(TahapSkripsi::cases())->reject(fn ($t) => $t === TahapSkripsi::Lulus)->map(function (TahapSkripsi $t) use ($berjalan) {
            $di = $berjalan->where('tahap', $t);

            return ['tahap' => $t, 'reguler' => $di->where('jalur', Jalur::Reguler)->count(), 'publikasi' => $di->where('jalur', Jalur::Publikasi)->count(), 'total' => $di->count()];
        })->values()->all();

        return [
            'berjalan' => $berjalan->count(),
            'lulus' => $lulus->count(),
            'rata_bulan' => $lulus->whereNotNull('bulan')->avg('bulan') !== null ? round($lulus->whereNotNull('bulan')->avg('bulan'), 1) : null,
            'rata_nilai' => $lulus->whereNotNull('nilai')->avg('nilai') !== null ? round($lulus->whereNotNull('nilai')->avg('nilai'), 2) : null,
            'judul_baru' => PengajuanJudul::query()->where('status', 'disetujui')->whereYear('diputuskan_at', $tahun)->count(),
            'per_tahap' => $perTahap,
        ];
    }

    /**
     * Mahasiswa yang perlu perhatian: batas waktu antar-tahap sudah/hampir lewat (≤ 30 hari),
     * atau tidak ada log bimbingan disetujui selama pengaturan laporan.hari_tanpa_bimbingan hari.
     *
     * @return Collection<int, array{skripsi: Skripsi, alasan: string, tingkat: string, tanggal: ?CarbonImmutable}>
     */
    public function perhatian(?CarbonImmutable $hariIni = null): Collection
    {
        $hariIni ??= CarbonImmutable::today();
        $berjalan = $this->berjalan()->load('mahasiswa', 'pembimbingAktif.dosen');
        $logTerakhir = BimbinganLog::query()->whereIn('skripsi_id', $berjalan->pluck('id'))->where('status', 'disetujui')
            ->groupBy('skripsi_id')->selectRaw('skripsi_id, max(tanggal) as terakhir')->pluck('terakhir', 'skripsi_id');

        $hasil = collect();
        foreach ($berjalan as $s) {
            $jenis = match (true) {
                $s->jalur === Jalur::Reguler && in_array($s->tahap, [TahapSkripsi::Penelitian, TahapSkripsi::Semhas], true) => JenisUjian::Semhas,
                $s->jalur === Jalur::Reguler && $s->tahap === TahapSkripsi::Sidang => JenisUjian::Sidang,
                $s->jalur === Jalur::Publikasi && in_array($s->tahap, [TahapSkripsi::Artikel, TahapSkripsi::Sidang], true) => JenisUjian::Sidang,
                default => null,
            };
            if ($jenis && ($b = $this->ujian->batasWaktu($s, $jenis, $hariIni))) {
                $sisa = (int) $hariIni->diffInDays($b['batas'], false);
                if ($sisa <= 30) {
                    $hasil->push([
                        'skripsi' => $s, 'tanggal' => $b['batas'], 'tingkat' => $sisa < 0 ? 'lewat' : 'dekat',
                        'alasan' => $sisa < 0
                            ? "Batas {$jenis->singkat()} lewat ".abs($sisa).' hari (wajib surat keterangan PU & PP)'
                            : "Batas {$jenis->singkat()} {$sisa} hari lagi",
                    ]);
                }
            }
            $terakhir = isset($logTerakhir[$s->id]) ? CarbonImmutable::parse($logTerakhir[$s->id]) : null;
            $acuan = $terakhir ?? ($s->tgl_mulai ? CarbonImmutable::parse($s->tgl_mulai) : null);
            if ($acuan && $acuan->diffInDays($hariIni) > (int) pengaturan('laporan.hari_tanpa_bimbingan') && $s->tahap !== TahapSkripsi::RevisiAkhir) {
                $hasil->push([
                    'skripsi' => $s, 'tanggal' => $terakhir, 'tingkat' => 'diam',
                    'alasan' => $terakhir ? 'Tidak ada bimbingan disetujui sejak '.$terakhir->translatedFormat('j M Y') : 'Belum ada bimbingan disetujui',
                ]);
            }
        }

        return $hasil->sortBy(fn ($r) => [['lewat' => 0, 'dekat' => 1, 'diam' => 2][$r['tingkat']], $r['tanggal']?->timestamp ?? 0])->values();
    }

    /** Lama skripsi (bulan) dari data kelulusan, cadangan dari tgl_mulai → tgl_lulus. */
    protected function lamaBulan(Skripsi $s): ?float
    {
        if (isset($s->rincian_nilai['bulan'])) {
            return (float) $s->rincian_nilai['bulan'];
        }
        if ($s->tgl_mulai && $s->tgl_lulus) {
            return round(CarbonImmutable::parse($s->tgl_mulai)->floatDiffInMonths($s->tgl_lulus), 1);
        }

        return null;
    }

    /**
     * Dasbor statistik Koordinator Prodi: lama skripsi, sebaran durasi, rata-rata per tahap,
     * mahasiswa macet, beban dosen terhadap kuota, dan rekap 5 tahun untuk akreditasi.
     *
     * @return array<string, mixed>
     */
    public function statistik(int $tahun, ?CarbonImmutable $hariIni = null): array
    {
        $hariIni ??= CarbonImmutable::today();
        $lulus = Skripsi::query()->where('tahap', TahapSkripsi::Lulus->value)->whereYear('tgl_lulus', $tahun)
            ->with(['ujian' => fn ($q) => $q->whereNotNull('hasil')->where('hasil', '!=', HasilUjian::Ulang->value)])->get();
        $lama = $lulus->map(fn (Skripsi $s) => $this->lamaBulan($s))->filter(fn ($v) => $v !== null)->sort()->values();
        $median = $lama->isEmpty() ? null : ($lama->count() % 2 ? $lama[intdiv($lama->count(), 2)] : round(($lama[$lama->count() / 2 - 1] + $lama[$lama->count() / 2]) / 2, 1));

        $sebaran = ['≤ 6 bulan' => 0, '6–12 bulan' => 0, '12–18 bulan' => 0, '> 18 bulan' => 0];
        foreach ($lama as $b) {
            $sebaran[match (true) {
                $b <= 6 => '≤ 6 bulan', $b <= 12 => '6–12 bulan', $b <= 18 => '12–18 bulan', default => '> 18 bulan'
            }]++;
        }

        // Rata-rata jarak antar-tahap (hari) dari tanggal ujian lulusan tahun ini.
        $jarak = ['Mulai → Sempro' => [], 'Sempro → Semhas' => [], 'Semhas → Sidang' => [], 'Sempro → Sidang (publikasi)' => [], 'Sidang → lulus' => []];
        foreach ($lulus as $s) {
            $tgl = fn (JenisUjian $j) => ($u = $s->ujian->where('jenis', $j)->sortByDesc('jadwal_mulai')->first())?->jadwal_mulai ? CarbonImmutable::parse($u->jadwal_mulai) : null;
            [$sempro, $semhas, $sidang] = [$tgl(JenisUjian::Sempro), $tgl(JenisUjian::Semhas), $tgl(JenisUjian::Sidang)];
            $mulai = $s->tgl_mulai ? CarbonImmutable::parse($s->tgl_mulai) : null;
            $selesai = $s->tgl_lulus ? CarbonImmutable::parse($s->tgl_lulus) : null;
            $catat = function (string $k, ?CarbonImmutable $a, ?CarbonImmutable $b) use (&$jarak) {
                if ($a && $b && $b->gte($a)) {
                    $jarak[$k][] = $a->diffInDays($b);
                }
            };
            $catat('Mulai → Sempro', $mulai, $sempro);
            if ($s->jalur === Jalur::Reguler) {
                $catat('Sempro → Semhas', $sempro, $semhas);
                $catat('Semhas → Sidang', $semhas, $sidang);
            } else {
                $catat('Sempro → Sidang (publikasi)', $sempro, $sidang);
            }
            $catat('Sidang → lulus', $sidang, $selesai);
        }
        $perTahap = collect($jarak)->map(fn ($v, $k) => ['tahap' => $k, 'n' => count($v), 'hari' => $v ? (int) round(array_sum($v) / count($v)) : null])->values()->all();

        // Beban bimbingan dosen homebase terhadap kuota.
        $beban = app(BebanBimbingan::class);
        $kuota = $beban->kuotaUmum('pu') + $beban->kuotaUmum('pp');
        $dosen = Dosen::query()->aktif()->orderBy('nama')->get()
            ->map(function (Dosen $d) use ($beban) {
                $kpu = $beban->kuota($d, 'pu');
                $kpp = $beban->kuota($d, 'pp');

                return ['nama' => $d->nama_lengkap, 'homebase' => (bool) $d->homebase, 'jumlah' => $beban->jumlah($d),
                    'kuota' => $kpu === null && $kpp === null ? null : (int) $kpu + (int) $kpp, 'teks' => $beban->teks($d)];
            })
            ->filter(fn ($r) => $r['homebase'] || $r['jumlah'] > 0)->sortByDesc('jumlah')->values();

        return [
            'lulus' => $lulus->count(),
            'rata_bulan' => $lama->isEmpty() ? null : round($lama->avg(), 1),
            'median_bulan' => $median,
            'tepat' => $lama->isEmpty() ? null : (int) round(100 * $lama->filter(fn ($b) => $b <= 12)->count() / $lama->count()),
            'sebaran' => $sebaran,
            'per_tahap' => $perTahap,
            'macet' => $this->macet($hariIni),
            'dosen' => $dosen,
            'kuota' => $kuota,
            'keterangan' => $beban->keterangan(),
            'akreditasi' => $this->akreditasi($tahun),
        ];
    }

    /**
     * Skripsi berjalan yang tahapnya tidak maju selama ≥ pengaturan laporan.bulan_macet bulan.
     * Kemajuan terakhir = tanggal paling akhir dari mulai skripsi, ujian terlaksana, revisi selesai, atau pengajuan administrasi akhir.
     *
     * @return Collection<int, array{skripsi: Skripsi, sejak: CarbonImmutable, bulan: int, bimbingan: ?CarbonImmutable}>
     */
    public function macet(?CarbonImmutable $hariIni = null): Collection
    {
        $hariIni ??= CarbonImmutable::today();
        $berjalan = $this->berjalan()->load(['pembimbingAktif.dosen', 'ujian' => fn ($q) => $q->whereNotNull('hasil')]);
        $log = BimbinganLog::query()->whereIn('skripsi_id', $berjalan->pluck('id'))->where('status', 'disetujui')
            ->groupBy('skripsi_id')->selectRaw('skripsi_id, max(tanggal) as terakhir')->pluck('terakhir', 'skripsi_id');

        return $berjalan->map(function (Skripsi $s) use ($log) {
            $tgl = collect([$s->tgl_mulai, $s->created_at, $s->akhir_diajukan_at])
                ->concat($s->ujian->pluck('jadwal_mulai'))->concat($s->ujian->pluck('revisi_selesai_at'))
                ->filter()->map(fn ($t) => CarbonImmutable::parse($t))->max();

            return ['skripsi' => $s, 'sejak' => $tgl, 'bimbingan' => isset($log[$s->id]) ? CarbonImmutable::parse($log[$s->id]) : null];
        })->filter(fn ($r) => $r['sejak'] && $r['sejak']->addMonthsNoOverflow((int) pengaturan('laporan.bulan_macet'))->lte($hariIni))
            ->map(fn ($r) => $r + ['bulan' => (int) floor($r['sejak']->floatDiffInMonths($hariIni))])
            ->sortByDesc('bulan')->values();
    }

    /**
     * Rekap 5 tahun (bahan borang akreditasi).
     *
     * @return list<array{tahun: int, judul_baru: int, lulus: int, rata_bulan: ?float, tepat: ?int, publikasi: int, rata_nilai: ?float}>
     */
    public function akreditasi(int $tahun): array
    {
        return collect(range($tahun - 4, $tahun))->map(function (int $t) {
            $lulus = Skripsi::query()->where('tahap', TahapSkripsi::Lulus->value)->whereYear('tgl_lulus', $t)->get();
            $lama = $lulus->map(fn (Skripsi $s) => $this->lamaBulan($s))->filter(fn ($v) => $v !== null);

            return [
                'tahun' => $t,
                'judul_baru' => PengajuanJudul::query()->where('status', 'disetujui')->whereYear('diputuskan_at', $t)->count(),
                'lulus' => $lulus->count(),
                'rata_bulan' => $lama->isEmpty() ? null : round($lama->avg(), 1),
                'tepat' => $lama->isEmpty() ? null : (int) round(100 * $lama->filter(fn ($b) => $b <= 12)->count() / $lama->count()),
                'publikasi' => $lulus->where('jalur', Jalur::Publikasi)->count(),
                'rata_nilai' => $lulus->whereNotNull('nilai_akhir')->isEmpty() ? null : round($lulus->whereNotNull('nilai_akhir')->avg('nilai_akhir'), 2),
            ];
        })->all();
    }

    /** Mahasiswa transisi yang belum lulus Kompre (rekap data migrasi). @return Collection<int, Skripsi> */
    public function transisiBelumKompre(): Collection
    {
        return $this->berjalan()->load(['mahasiswa.kompre' => fn ($q) => $q->where('status', 'lulus'), 'pembimbingAktif.dosen'])
            ->filter(fn (Skripsi $s) => $s->isTransisi() && $s->mahasiswa->kompre->isEmpty())
            ->sortBy(fn (Skripsi $s) => [array_search($s->tahap, TahapSkripsi::cases(), true) * -1, $s->mahasiswa->nim])->values();
    }

    /** Mahasiswa pada tahap Sidang yang belum lulus Kompre. @return Collection<int, Skripsi> */
    public function belumKompreUntukSidang(): Collection
    {
        return $this->berjalan()->load(['mahasiswa.kompre' => fn ($q) => $q->where('status', 'lulus'), 'pembimbingAktif.dosen'])
            ->filter(fn (Skripsi $s) => $s->tahap === TahapSkripsi::Sidang && $s->mahasiswa->kompre->isEmpty())
            ->sortBy(fn (Skripsi $s) => $s->mahasiswa->nim)->values();
    }

    /**
     * Seminar/sidang per bulan periode pendaftaran.
     *
     * @return list<array{bulan: int, jenis: array<string, array{daftar: int, terlaksana: int, minor: int, major: int, ulang: int, batal: int}>}>
     */
    public function ujianPerBulan(int $tahun): array
    {
        $ujian = Ujian::query()->whereHas('periode', fn ($q) => $q->where('tahun', $tahun))->with('periode:id,bulan')->get(['id', 'jenis', 'status', 'hasil', 'periode_id']);
        $kosong = ['daftar' => 0, 'terlaksana' => 0, 'minor' => 0, 'major' => 0, 'ulang' => 0, 'batal' => 0];

        return collect(range(1, 12))->map(function (int $bulan) use ($ujian, $kosong) {
            $bln = $ujian->filter(fn (Ujian $u) => (int) $u->periode->bulan === $bulan);

            return ['bulan' => $bulan, 'jenis' => collect(JenisUjian::cases())->mapWithKeys(function (JenisUjian $j) use ($bln, $kosong) {
                $u = $bln->where('jenis', $j);
                if ($u->isEmpty()) {
                    return [$j->value => $kosong];
                }

                return [$j->value => [
                    'daftar' => $u->count(),
                    'terlaksana' => $u->whereNotNull('hasil')->count(),
                    'minor' => $u->where('hasil', HasilUjian::Minor)->count(),
                    'major' => $u->where('hasil', HasilUjian::Major)->count(),
                    'ulang' => $u->where('hasil', HasilUjian::Ulang)->count(),
                    'batal' => $u->whereIn('status', [StatusUjian::BatalKuorum, StatusUjian::Gugur, StatusUjian::Dibatalkan])->count(),
                ]];
            })->all()];
        })->all();
    }

    /** @return Collection<int, array{nim: string, nama: string, jalur: Jalur, judul: string, tgl_lulus: ?CarbonImmutable, bulan: ?float, nilai: ?float, huruf: ?string, pu: ?string, pp: ?string}> */
    public function lulusan(int $tahun): Collection
    {
        return Skripsi::query()->where('tahap', TahapSkripsi::Lulus->value)->whereYear('tgl_lulus', $tahun)
            ->with(['mahasiswa', 'pembimbingAktif.dosen'])->orderBy('tgl_lulus')->get()
            ->map(fn (Skripsi $s) => [
                'nim' => $s->mahasiswa->nim, 'nama' => $s->mahasiswa->nama, 'jalur' => $s->jalur, 'judul' => $s->judul,
                'tgl_lulus' => $s->tgl_lulus ? CarbonImmutable::parse($s->tgl_lulus) : null,
                'bulan' => isset($s->rincian_nilai['bulan']) ? (float) $s->rincian_nilai['bulan'] : null,
                'nilai' => $s->nilai_akhir, 'huruf' => $s->nilai_huruf,
                'pu' => $s->pembimbingAktif->firstWhere('peran', 'pu')?->dosen->nama_lengkap,
                'pp' => $s->pembimbingAktif->firstWhere('peran', 'pp')?->dosen->nama_lengkap,
            ]);
    }

    /**
     * Per dosen: bimbingan berjalan (PU/PP), menguji tahun ini (ketua/anggota pada ujian yang terlaksana), lulusan yang dibimbing.
     *
     * @return Collection<int, array{nama: string, homebase: bool, pu: int, pp: int, ketua: int, anggota: int, lulusan: int}>
     */
    public function dosen(int $tahun): Collection
    {
        $berjalan = $this->berjalan()->load('pembimbingAktif');
        $bimbing = $berjalan->flatMap->pembimbingAktif->groupBy('dosen_id');
        $menguji = UjianDosen::query()->whereIn('peran', ['ketua', 'anggota'])
            ->whereHas('ujian', fn ($q) => $q->whereNotNull('hasil')->whereYear('jadwal_mulai', $tahun))
            ->get(['dosen_id', 'peran'])->groupBy('dosen_id');
        $lulusan = Skripsi::query()->where('tahap', TahapSkripsi::Lulus->value)->whereYear('tgl_lulus', $tahun)->with('pembimbingAktif')->get()
            ->flatMap->pembimbingAktif->countBy('dosen_id');

        return Dosen::query()->aktif()->orderByDesc('homebase')->orderBy('nama')->get()->map(fn (Dosen $d) => [
            'nama' => $d->nama_lengkap, 'homebase' => (bool) $d->homebase,
            'pu' => $bimbing->get($d->id, collect())->where('peran', 'pu')->count(),
            'pp' => $bimbing->get($d->id, collect())->where('peran', 'pp')->count(),
            'ketua' => $menguji->get($d->id, collect())->where('peran', 'ketua')->count(),
            'anggota' => $menguji->get($d->id, collect())->where('peran', 'anggota')->count(),
            'lulusan' => $lulusan->get($d->id, 0),
        ])->filter(fn ($r) => $r['homebase'] || $r['pu'] + $r['pp'] + $r['ketua'] + $r['anggota'] + $r['lulusan'] > 0)->values();
    }

    /**
     * Perubahan jadwal seminar/sidang setelah diterbitkan (pindah, daring/hibrid, tetap jalan, tunda) dalam satu tahun.
     *
     * @return array{daftar: Collection<int, RiwayatJadwal>, per_tindakan: array<string, int>, per_dosen: Collection<string, int>}
     */
    public function perubahanJadwal(int $tahun): array
    {
        $daftar = RiwayatJadwal::query()->where('tindakan', '!=', 'terbit')->whereYear('created_at', $tahun)
            ->with(['ujian.skripsi.mahasiswa', 'pengubah'])->latest()->get();

        return [
            'daftar' => $daftar,
            'per_tindakan' => collect(RiwayatJadwal::TINDAKAN)->except('terbit')->map(fn ($l, $k) => $daftar->where('tindakan', $k)->count())->all(),
            'per_dosen' => $daftar->flatMap(fn (RiwayatJadwal $r) => $r->data['berhalangan'] ?? [])->countBy()->sortDesc(),
        ];
    }

    /**
     * Baris CSV untuk satu jenis laporan (kolom pertama = judul kolom).
     *
     * @return list<list<string|int|float|null>>
     */
    public function csv(string $jenis, int $tahun): array
    {
        $bulan = fn (int $b) => CarbonImmutable::create($tahun, $b, 1)->translatedFormat('F');

        return match ($jenis) {
            'tahap' => array_merge([['Tahap', 'Reguler', 'Publikasi', 'Total']],
                array_map(fn ($r) => [$r['tahap']->label(), $r['reguler'], $r['publikasi'], $r['total']], $this->ringkasan($tahun)['per_tahap'])),
            'perhatian' => array_merge([['NPM', 'Nama', 'Jalur', 'Tahap', 'Keterangan', 'PU', 'PP']],
                $this->perhatian()->map(fn ($r) => [$r['skripsi']->mahasiswa->nim, $r['skripsi']->mahasiswa->nama, $r['skripsi']->jalur->label(), $r['skripsi']->tahap->label(), $r['alasan'],
                    $r['skripsi']->pembimbingAktif->firstWhere('peran', 'pu')?->dosen->nama_lengkap, $r['skripsi']->pembimbingAktif->firstWhere('peran', 'pp')?->dosen->nama_lengkap])->all()),
            'transisi' => array_merge([['NPM', 'Nama', 'Jalur', 'Tahap', 'Data migrasi', 'PU', 'PP']],
                $this->transisiBelumKompre()->map(fn (Skripsi $s) => [$s->mahasiswa->nim, $s->mahasiswa->nama, $s->jalur->label(), $s->tahap->label(), $s->data_migrasi ? 'Ya' : 'Tidak',
                    $s->pembimbingAktif->firstWhere('peran', 'pu')?->dosen->nama_lengkap, $s->pembimbingAktif->firstWhere('peran', 'pp')?->dosen->nama_lengkap])->all()),
            'kompre-sidang' => array_merge([['NPM', 'Nama', 'Jalur', 'Tahap', 'Data migrasi', 'PU', 'PP']],
                $this->belumKompreUntukSidang()->map(fn (Skripsi $s) => [$s->mahasiswa->nim, $s->mahasiswa->nama, $s->jalur->label(), $s->tahap->label(), $s->data_migrasi ? 'Ya' : 'Tidak',
                    $s->pembimbingAktif->firstWhere('peran', 'pu')?->dosen->nama_lengkap, $s->pembimbingAktif->firstWhere('peran', 'pp')?->dosen->nama_lengkap])->all()),
            'ujian' => array_merge([['Bulan', 'Jenis', 'Mendaftar', 'Terlaksana', 'Minor', 'Major', 'Ulang', 'Batal/gugur']],
                collect($this->ujianPerBulan($tahun))->flatMap(fn ($r) => collect($r['jenis'])->filter(fn ($v) => $v['daftar'] > 0)
                    ->map(fn ($v, $j) => [$bulan($r['bulan']), JenisUjian::from($j)->singkat(), $v['daftar'], $v['terlaksana'], $v['minor'], $v['major'], $v['ulang'], $v['batal']])->values())->all()),
            'kelulusan' => array_merge([['NPM', 'Nama', 'Jalur', 'Judul', 'Tanggal lulus', 'Durasi (bulan)', 'Nilai akhir', 'Huruf', 'PU', 'PP']],
                $this->lulusan($tahun)->map(fn ($r) => [$r['nim'], $r['nama'], $r['jalur']->label(), $r['judul'], $r['tgl_lulus']?->toDateString(), $r['bulan'], $r['nilai'], $r['huruf'], $r['pu'], $r['pp']])->all()),
            'dosen' => array_merge([['Dosen', 'Homebase', 'PU berjalan', 'PP berjalan', 'Ketua penguji', 'Anggota penguji', 'Lulusan dibimbing']],
                $this->dosen($tahun)->map(fn ($r) => [$r['nama'], $r['homebase'] ? 'Ya' : 'Tidak', $r['pu'], $r['pp'], $r['ketua'], $r['anggota'], $r['lulusan']])->all()),
            'macet' => array_merge([['NPM', 'Nama', 'Jalur', 'Tahap', 'Kemajuan terakhir', 'Lama (bulan)', 'Bimbingan terakhir', 'PU', 'PP']],
                $this->macet()->map(fn ($r) => [$r['skripsi']->mahasiswa->nim, $r['skripsi']->mahasiswa->nama, $r['skripsi']->jalur->label(), $r['skripsi']->tahap->label(),
                    $r['sejak']->toDateString(), $r['bulan'], $r['bimbingan']?->toDateString(),
                    $r['skripsi']->pembimbingAktif->firstWhere('peran', 'pu')?->dosen->nama_lengkap, $r['skripsi']->pembimbingAktif->firstWhere('peran', 'pp')?->dosen->nama_lengkap])->all()),
            'akreditasi' => array_merge([['Tahun', 'Judul disetujui', 'Lulusan', 'Rata-rata lama (bulan)', 'Lulus ≤ 12 bulan (%)', 'Lulusan jalur publikasi', 'Rata-rata nilai akhir']],
                array_map(fn ($r) => [$r['tahun'], $r['judul_baru'], $r['lulus'], $r['rata_bulan'], $r['tepat'], $r['publikasi'], $r['rata_nilai']], $this->akreditasi($tahun))),
            'perubahan' => array_merge([['Tanggal ubah', 'NPM', 'Nama', 'Ujian', 'Tindakan', 'Jadwal lama', 'Ruang lama', 'Jadwal baru', 'Ruang baru', 'Dosen berhalangan', 'Alasan', 'Oleh']],
                $this->perubahanJadwal($tahun)['daftar']->map(fn (RiwayatJadwal $r) => [$r->created_at->format('Y-m-d H:i'), $r->ujian?->skripsi?->mahasiswa?->nim, $r->ujian?->skripsi?->mahasiswa?->nama,
                    $r->ujian?->jenis->singkat(), $r->label(), $r->mulai_lama?->format('Y-m-d H:i'), $r->ruang_lama, $r->mulai_baru?->format('Y-m-d H:i'), $r->ruang_baru,
                    implode(', ', $r->data['berhalangan'] ?? []), $r->alasan, $r->pengubah?->name])->all()),
            default => abort(404),
        };
    }
}
