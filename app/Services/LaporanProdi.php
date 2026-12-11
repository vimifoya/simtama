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
    /** Tanpa log bimbingan disetujui selama ini dianggap perlu perhatian. */
    public const HARI_TANPA_BIMBINGAN = 60;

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
     * atau tidak ada log bimbingan disetujui selama HARI_TANPA_BIMBINGAN hari.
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
            if ($acuan && $acuan->diffInDays($hariIni) > self::HARI_TANPA_BIMBINGAN && $s->tahap !== TahapSkripsi::RevisiAkhir) {
                $hasil->push([
                    'skripsi' => $s, 'tanggal' => $terakhir, 'tingkat' => 'diam',
                    'alasan' => $terakhir ? 'Tidak ada bimbingan disetujui sejak '.$terakhir->translatedFormat('j M Y') : 'Belum ada bimbingan disetujui',
                ]);
            }
        }

        return $hasil->sortBy(fn ($r) => [['lewat' => 0, 'dekat' => 1, 'diam' => 2][$r['tingkat']], $r['tanggal']?->timestamp ?? 0])->values();
    }

    /** Mahasiswa transisi (Kompre sebelum Sidang) yang belum lulus Kompre. @return Collection<int, Skripsi> */
    public function transisiBelumKompre(): Collection
    {
        return $this->berjalan()->load(['mahasiswa.kompre' => fn ($q) => $q->where('status', 'lulus'), 'pembimbingAktif.dosen'])
            ->filter(fn (Skripsi $s) => $s->isTransisi() && $s->mahasiswa->kompre->isEmpty())
            ->sortBy(fn (Skripsi $s) => [array_search($s->tahap, TahapSkripsi::cases(), true) * -1, $s->mahasiswa->nim])->values();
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
            'ujian' => array_merge([['Bulan', 'Jenis', 'Mendaftar', 'Terlaksana', 'Minor', 'Major', 'Ulang', 'Batal/gugur']],
                collect($this->ujianPerBulan($tahun))->flatMap(fn ($r) => collect($r['jenis'])->filter(fn ($v) => $v['daftar'] > 0)
                    ->map(fn ($v, $j) => [$bulan($r['bulan']), JenisUjian::from($j)->singkat(), $v['daftar'], $v['terlaksana'], $v['minor'], $v['major'], $v['ulang'], $v['batal']])->values())->all()),
            'kelulusan' => array_merge([['NPM', 'Nama', 'Jalur', 'Judul', 'Tanggal lulus', 'Durasi (bulan)', 'Nilai akhir', 'Huruf', 'PU', 'PP']],
                $this->lulusan($tahun)->map(fn ($r) => [$r['nim'], $r['nama'], $r['jalur']->label(), $r['judul'], $r['tgl_lulus']?->toDateString(), $r['bulan'], $r['nilai'], $r['huruf'], $r['pu'], $r['pp']])->all()),
            'dosen' => array_merge([['Dosen', 'Homebase', 'PU berjalan', 'PP berjalan', 'Ketua penguji', 'Anggota penguji', 'Lulusan dibimbing']],
                $this->dosen($tahun)->map(fn ($r) => [$r['nama'], $r['homebase'] ? 'Ya' : 'Tidak', $r['pu'], $r['pp'], $r['ketua'], $r['anggota'], $r['lulusan']])->all()),
            default => abort(404),
        };
    }
}
