<?php

namespace App\Services;

use App\Enums\StatusJudul;
use App\Models\Dosen;
use App\Models\Mahasiswa;
use App\Models\Pembimbing;
use App\Models\ReviewJudul;
use App\Support\Pengaturan;
use Illuminate\Support\Collection;

/**
 * Beban bimbingan & kuota (pengaturan admin, kartu "Judul & bimbingan"):
 *  - kuota PU dan PP terpisah, mode jumlah tetap atau persen dari mahasiswa aktif (dibulatkan ke bawah);
 *  - berlaku untuk dosen homebase saja (bawaan) atau semua dosen;
 *  - pengecualian per dosen (mis. 0 untuk tugas belajar) berlaku apa pun status homebase-nya.
 * Hanya bimbingan aktif yang dihitung, ditambah calon PU/PP yang sedang mereview judul ("dipesan"). Kuota turun tidak mengganggu bimbingan berjalan,
 * hanya menutup penetapan baru.
 */
class BebanBimbingan
{
    public const PERAN = ['pu' => 'PU', 'pp' => 'PP'];

    protected ?int $aktif = null;

    protected ?Collection $beban = null;

    protected ?Collection $pesan = null;

    public function __construct(protected Pengaturan $pengaturan) {}

    public function mahasiswaAktif(): int
    {
        return $this->aktif ??= Mahasiswa::query()->aktifSkripsi()->count();
    }

    public function mode(): string
    {
        return $this->pengaturan->get('kuota.mode') === 'persen' ? 'persen' : 'jumlah';
    }

    /** Kuota umum per dosen untuk satu peran (setelah dihitung dari persen bila mode persen). */
    public function kuotaUmum(string $peran): int
    {
        $n = max(0, (int) $this->pengaturan->get("kuota.$peran"));

        return $this->mode() === 'persen' ? (int) floor($this->mahasiswaAktif() * $n / 100) : $n;
    }

    /** @return array<string, array{pu: ?int, pp: ?int}> */
    public function pengecualian(): array
    {
        return (array) $this->pengaturan->get('kuota.pengecualian', []);
    }

    /** Kuota dosen untuk peran itu; null = tidak dibatasi. */
    public function kuota(Dosen $dosen, string $peran): ?int
    {
        $khusus = $this->pengecualian()[(string) $dosen->id][$peran] ?? null;
        if ($khusus !== null && $khusus !== '') {
            return max(0, (int) $khusus);
        }
        if (! $dosen->homebase && $this->pengaturan->get('kuota.berlaku') !== 'semua') {
            return null;
        }

        return $this->kuotaUmum($peran);
    }

    /** @return Collection<int, array{pu: int, pp: int}> per dosen_id */
    public function bebanPerDosen(): Collection
    {
        return $this->beban ??= Pembimbing::query()
            ->where('aktif', true)->whereHas('skripsi', fn ($q) => $q->where('aktif', true)->where('tahap', '!=', 'lulus'))
            ->selectRaw("dosen_id, sum(case when peran = 'pu' then 1 else 0 end) as pu, sum(case when peran = 'pp' then 1 else 0 end) as pp")
            ->groupBy('dosen_id')->get()
            ->mapWithKeys(fn ($r) => [$r->dosen_id => ['pu' => (int) $r->pu, 'pp' => (int) $r->pp]]);
    }

    public function jumlahPeran(Dosen|int $dosen, string $peran): int
    {
        return (int) ($this->bebanPerDosen()->get($dosen instanceof Dosen ? $dosen->id : $dosen)[$peran] ?? 0);
    }

    /**
     * Kuota yang dipesan reviewer judul (calon PU/PP) selama pengajuan belum diputuskan.
     *
     * @return Collection<int, array{pu: list<int>, pp: list<int>}> per dosen_id → id pengajuan
     */
    public function dipesanPerDosen(): Collection
    {
        return $this->pesan ??= ReviewJudul::query()->where('aktif', true)
            ->where(fn ($q) => $q->whereNull('keputusan')->orWhere('keputusan', '!=', 'tidak_bersedia'))
            ->whereHas('pengajuan', fn ($q) => $q->whereIn('status', [...array_map(fn ($s) => $s->value, StatusJudul::berjalan()), StatusJudul::Revisi->value]))
            ->get(['dosen_id', 'peran_calon', 'pengajuan_judul_id'])
            ->groupBy('dosen_id')
            ->map(fn ($g) => [
                'pu' => $g->where('peran_calon', 'pu')->pluck('pengajuan_judul_id')->unique()->values()->all(),
                'pp' => $g->where('peran_calon', 'pp')->pluck('pengajuan_judul_id')->unique()->values()->all(),
            ]);
    }

    /** Jumlah pesanan review untuk peran itu, tanpa pengajuan $kecuali (pengajuan yang sedang ditetapkan). */
    public function dipesan(Dosen|int $dosen, string $peran, ?int $kecuali = null): int
    {
        $ids = $this->dipesanPerDosen()->get($dosen instanceof Dosen ? $dosen->id : $dosen)[$peran] ?? [];

        return count(array_diff($ids, $kecuali ? [$kecuali] : []));
    }

    public function lupakan(): void
    {
        $this->beban = $this->pesan = null;
    }

    /** Total PU + PP. */
    public function jumlah(Dosen|int $dosen): int
    {
        return $this->jumlahPeran($dosen, 'pu') + $this->jumlahPeran($dosen, 'pp');
    }

    /** Penuh untuk peran itu (aktif + dipesan reviewer); tanpa peran = PU dan PP sama-sama penuh. */
    public function penuh(Dosen $dosen, ?string $peran = null, ?int $kecuali = null): bool
    {
        if ($peran === null) {
            return $this->penuh($dosen, 'pu', $kecuali) && $this->penuh($dosen, 'pp', $kecuali);
        }
        $k = $this->kuota($dosen, $peran);

        return $k !== null && $this->jumlahPeran($dosen, $peran) + $this->dipesan($dosen, $peran, $kecuali) >= $k;
    }

    /** Mis. "PU 3/30 · PP 2/30"; tanpa batas → "PU 3 · PP 2". */
    public function teks(Dosen $dosen, ?string $peran = null): string
    {
        $bagian = [];
        foreach ($peran ? [$peran] : array_keys(self::PERAN) as $p) {
            $k = $this->kuota($dosen, $p);
            $pesan = $this->dipesan($dosen, $p);
            $bagian[] = self::PERAN[$p].' '.$this->jumlahPeran($dosen, $p).($pesan ? '+'.$pesan.' direview' : '').($k !== null ? '/'.$k : '');
        }

        return implode(' · ', $bagian);
    }

    /**
     * Alasan dosen tidak bisa ditetapkan sebagai PU/PP baru (syarat + kuota), null bila bisa.
     */
    public function alasanTidakBisa(Dosen $dosen, string $peran, ?int $kecuali = null): ?string
    {
        if ($alasan = $dosen->alasanTidakMemenuhi($peran)) {
            return $alasan;
        }
        if ($this->penuh($dosen, $peran, $kecuali)) {
            $pesan = $this->dipesan($dosen, $peran, $kecuali);

            return 'Kuota '.self::PERAN[$peran].' penuh ('.$this->jumlahPeran($dosen, $peran).($pesan ? ' + '.$pesan.' direview' : '').'/'.$this->kuota($dosen, $peran).')';
        }

        return null;
    }

    /** Keterangan aturan kuota untuk kartu & halaman. */
    public function keterangan(): string
    {
        $pu = $this->kuotaUmum('pu');
        $pp = $this->kuotaUmum('pp');
        $dasar = $this->mode() === 'persen'
            ? 'PU '.(int) $this->pengaturan->get('kuota.pu').'% · PP '.(int) $this->pengaturan->get('kuota.pp')."% dari mahasiswa aktif (= $pu · $pp)"
            : "Maks PU $pu · PP $pp per dosen";

        return $dasar.($this->pengaturan->get('kuota.berlaku') === 'semua' ? '' : ' · dosen homebase');
    }

    /** Data kartu beranda. */
    public function ringkasan(): array
    {
        $aktif = $this->mahasiswaAktif();
        $beban = $this->bebanPerDosen();

        $baris = Dosen::query()->aktif()->orderBy('nama')->get()->map(function (Dosen $d) use ($beban) {
            $b = $beban->get($d->id, ['pu' => 0, 'pp' => 0]);
            $rpu = $this->dipesan($d, 'pu');
            $rpp = $this->dipesan($d, 'pp');
            $kpu = $this->kuota($d, 'pu');
            $kpp = $this->kuota($d, 'pp');
            $isi = fn (int $n, ?int $k) => $k === null ? 0 : ($k === 0 ? 100 : min(100, (int) round($n / $k * 100)));

            return [
                'id' => $d->id,
                'nama' => $d->nama_lengkap,
                'homebase' => $d->homebase,
                'instansi' => $d->instansi,
                'pu' => $b['pu'],
                'pp' => $b['pp'],
                'review_pu' => $rpu,
                'review_pp' => $rpp,
                'kuota_pu' => $kpu,
                'kuota_pp' => $kpp,
                'total' => $b['pu'] + $b['pp'],
                'dibatasi' => $kpu !== null || $kpp !== null,
                'isi' => max($isi($b['pu'] + $rpu, $kpu), $isi($b['pp'] + $rpp, $kpp)),
                'penuh_pu' => $kpu !== null && $kpu <= $b['pu'] + $rpu,
                'penuh_pp' => $kpp !== null && $kpp <= $b['pp'] + $rpp,
                'penuh' => ($kpu !== null && $kpu <= $b['pu'] + $rpu) && ($kpp !== null && $kpp <= $b['pp'] + $rpp),
                'teks' => $this->teks($d),
            ];
        });

        $dibatasi = $baris->where('dibatasi', true)->sortBy([['isi', 'desc'], ['total', 'desc'], ['nama', 'asc']])->values();

        return [
            'aktif' => $aktif,
            'kuota_pu' => $this->kuotaUmum('pu'),
            'kuota_pp' => $this->kuotaUmum('pp'),
            'keterangan' => $this->keterangan(),
            'homebase' => $dibatasi,
            'luar' => $baris->where('dibatasi', false)->filter(fn ($b) => $b['total'] > 0)->sortByDesc('total')->values(),
            'penuh_pu' => $dibatasi->where('penuh_pu', true)->count(),
            'penuh' => $dibatasi->filter(fn ($b) => $b['penuh_pu'] || $b['penuh_pp'])->count(),
            'terisi' => $dibatasi->sum('total'),
        ];
    }
}
