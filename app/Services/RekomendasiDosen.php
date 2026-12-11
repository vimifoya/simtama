<?php

namespace App\Services;

use App\Enums\StatusUjian;
use App\Models\Dosen;
use App\Models\Pembimbing;
use App\Models\Skripsi;
use App\Models\TawaranJudul;
use App\Models\Ujian;
use App\Models\UjianDosen;
use App\Support\TeksIndonesia;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Saran dosen (bukan keputusan): pembimbing untuk judul baru dan penguji untuk seminar/sidang.
 * Kecocokan = kemiripan judul dengan judul yang pernah dibimbing/ditawarkan dosen (kata dasar + TF-IDF) dan KBK yang sama.
 * Hanya dosen yang memenuhi syarat & kuota (pembimbing) atau syarat penguji, tidak cuti, dan tidak bentrok (penguji).
 */
class RekomendasiDosen
{
    public const MAKS = 3;

    /** @var array<int, list<array{judul: string, vektor: array<string, float>}>>|null dosen_id => judul pengalaman */
    protected ?array $pengalaman = null;

    public function __construct(protected KemiripanJudul $kemiripan, protected BebanBimbingan $beban, protected LayananUjian $ujian) {}

    /** @return array<int, list<array{judul: string, vektor: array<string, float>}>> */
    protected function pengalaman(): array
    {
        if ($this->pengalaman !== null) {
            return $this->pengalaman;
        }
        $idf = $this->kemiripan->idf();
        $vek = fn ($m) => TeksIndonesia::vektor($m->token !== null ? TeksIndonesia::dariTeks($m->token) : TeksIndonesia::token($m->judul), $idf);
        $hasil = [];
        $skripsi = Skripsi::query()->whereIn('id', Pembimbing::query()->select('skripsi_id'))->get(['id', 'judul', 'token'])->keyBy('id');
        foreach (Pembimbing::query()->get(['skripsi_id', 'dosen_id']) as $p) {
            if ($s = $skripsi[$p->skripsi_id] ?? null) {
                $hasil[$p->dosen_id][$s->id] = ['judul' => $s->judul, 'vektor' => $vek($s)];
            }
        }
        foreach (TawaranJudul::query()->get(['id', 'dosen_id', 'judul', 'token']) as $t) {
            $hasil[$t->dosen_id]['t'.$t->id] = ['judul' => $t->judul, 'vektor' => $vek($t)];
        }

        return $this->pengalaman = array_map('array_values', $hasil);
    }

    /**
     * Skor kecocokan dosen terhadap judul (0–100) + alasan singkat.
     *
     * @param  array<string, float>  $q
     * @return array{skor: int, alasan: list<string>}
     */
    protected function cocok(Dosen $d, array $q, ?string $kbk): array
    {
        $sim = array_map(fn ($p) => TeksIndonesia::cosine($q, $p['vektor']), $this->pengalaman()[$d->id] ?? []);
        rsort($sim);
        $teratas = array_slice($sim, 0, 3);
        $kbkSama = $kbk && $d->kbk && mb_strtolower(trim($d->kbk)) === mb_strtolower(trim($kbk));
        $skor = 0.55 * ($teratas[0] ?? 0) + 0.15 * ($teratas ? array_sum($teratas) / count($teratas) : 0) + ($kbkSama ? 0.3 : 0);
        $serupa = count(array_filter($sim, fn ($s) => $s >= 0.25));

        $alasan = [];
        if ($kbkSama) {
            $alasan[] = 'KBK sama';
        }
        if ($serupa) {
            $alasan[] = $serupa.' judul serupa pernah dibimbing/ditawarkan';
        }

        return ['skor' => (int) round(100 * min(1, $skor)), 'alasan' => $alasan];
    }

    /**
     * Saran PU/PP untuk judul baru. Hanya dosen yang masih bisa menerima (syarat & kuota).
     *
     * @param  list<int>  $kecuali  dosen_id
     * @return Collection<int, array{dosen: Dosen, skor: int, alasan: list<string>}>
     */
    public function pembimbing(string $judul, ?string $kbk, string $peran, array $kecuali = []): Collection
    {
        $q = TeksIndonesia::vektor(TeksIndonesia::token($judul), $this->kemiripan->idf());
        if (! $q && ! $kbk) {
            return collect();
        }

        return Dosen::query()->aktif()->whereNotIn('id', $kecuali)->get()
            ->reject(fn (Dosen $d) => $d->sedangCuti() || $this->beban->alasanTidakBisa($d, $peran))
            ->map(fn (Dosen $d) => ['dosen' => $d] + $this->cocok($d, $q, $kbk))
            ->filter(fn ($r) => $r['skor'] > 0)
            ->sortBy([['skor', 'desc'], fn ($a, $b) => $this->beban->jumlah($a['dosen']) <=> $this->beban->jumlah($b['dosen'])])
            ->take(self::MAKS)->values();
    }

    /**
     * Saran ketua/anggota penguji: memenuhi syarat penguji, bukan PU/PP, tidak cuti dalam 30 hari ke depan,
     * tidak bentrok bila ujian sudah berjadwal; beban menguji yang sedang berjalan sedikit mengurangi skor.
     *
     * @param  list<int>  $kecuali  dosen_id
     * @return Collection<int, array{dosen: Dosen, skor: int, alasan: list<string>}>
     */
    public function penguji(Ujian $u, string $peran, array $kecuali = []): Collection
    {
        $u->loadMissing('skripsi', 'dosen');
        $q = TeksIndonesia::vektor(TeksIndonesia::token($u->skripsi->judul), $this->kemiripan->idf());
        $dari = CarbonImmutable::today();
        $sampai = $u->jadwal_mulai ? CarbonImmutable::parse($u->jadwal_mulai) : $dari->addDays(30);
        $beban = UjianDosen::query()->whereIn('peran', ['ketua', 'anggota'])
            ->whereHas('ujian', fn ($w) => $w->whereIn('status', StatusUjian::berjalanSemua()))
            ->selectRaw('dosen_id, count(*) as n')->groupBy('dosen_id')->pluck('n', 'dosen_id');
        $bentrok = $u->jadwal_mulai
            ? UjianDosen::query()->whereHas('ujian', fn ($w) => $w->whereKeyNot($u->id)->whereIn('status', StatusUjian::berjalanSemua())
                ->whereDate('jadwal_mulai', CarbonImmutable::parse($u->jadwal_mulai)->toDateString()))->pluck('dosen_id')->all()
            : [];

        return Dosen::query()->aktif()->whereNotIn('id', $kecuali)->get()
            ->reject(fn (Dosen $d) => $this->ujian->alasanPenguji($u, $d, $peran) !== null || in_array($d->id, $bentrok, true)
                || ($d->cuti_sampai && ! $d->cuti_sampai->lt($dari) && (! $d->cuti_dari || ! $d->cuti_dari->gt($sampai))))
            ->map(function (Dosen $d) use ($q, $u, $beban) {
                $c = $this->cocok($d, $q, $u->skripsi->kbk);
                $n = (int) ($beban[$d->id] ?? 0);
                $c['skor'] = max(0, $c['skor'] - min(15, 3 * $n));
                $c['alasan'][] = $n ? "{$n} ujian berjalan" : 'Belum ada ujian berjalan';

                return ['dosen' => $d] + $c;
            })
            ->sortByDesc('skor')->take(self::MAKS)->values();
    }
}
