<?php

namespace App\Services;

use App\Enums\TahapSkripsi;
use App\Models\ArsipJudul;
use App\Models\PengajuanJudul;
use App\Models\Skripsi;
use App\Support\Pengaturan;
use App\Support\TeksIndonesia;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Cek kemiripan judul: judul baru dibandingkan dengan judul skripsi (berjalan & lulus), pengajuan yang menunggu,
 * dan arsip judul lama impor staf. Kata dasar (Sastrawi) + TF-IDF + cosine (`TeksIndonesia`).
 * Ambang tampil `kemiripan.ambang`, ambang "sangat mirip" (merah) `kemiripan.merah`, keduanya persen dan diatur admin.
 */
class KemiripanJudul
{
    public const MAKS = 5;

    /** @var Collection<int, array<string, mixed>>|null */
    protected ?Collection $korpus = null;

    protected ?array $idf = null;

    public function __construct(protected Pengaturan $pengaturan) {}

    public function ambang(): int
    {
        return (int) $this->pengaturan->get('kemiripan.ambang');
    }

    public function merah(): int
    {
        return (int) $this->pengaturan->get('kemiripan.merah');
    }

    /** Semua judul pembanding beserta tokennya. @return Collection<int, array<string, mixed>> */
    public function korpus(): Collection
    {
        if ($this->korpus) {
            return $this->korpus;
        }
        $tok = fn ($m) => $m->token !== null ? TeksIndonesia::dariTeks($m->token) : TeksIndonesia::token($m->judul);

        $skripsi = Skripsi::query()->with('mahasiswa:id,nama')
            ->where(fn ($q) => $q->where('aktif', true)->orWhere('tahap', TahapSkripsi::Lulus->value))
            ->get(['id', 'mahasiswa_id', 'judul', 'token', 'tahap', 'tgl_lulus', 'tgl_mulai', 'created_at'])
            ->map(fn (Skripsi $s) => [
                'judul' => $s->judul, 'token' => $tok($s), 'sumber' => 'skripsi', 'mahasiswa_id' => $s->mahasiswa_id, 'pengajuan_id' => null,
                'nama' => $s->mahasiswa?->nama, 'tahun' => (int) ($s->tgl_lulus ?? $s->tgl_mulai ?? $s->created_at)?->format('Y'),
                'status' => $s->tahap === TahapSkripsi::Lulus ? 'Sudah lulus' : 'Sedang berjalan',
            ]);

        $pengajuan = PengajuanJudul::query()->with('mahasiswa:id,nama')->whereIn('status', ['diajukan', 'direview', 'hasil_review', 'revisi'])
            ->get(['id', 'mahasiswa_id', 'judul', 'token', 'created_at'])
            ->map(fn (PengajuanJudul $p) => [
                'judul' => $p->judul, 'token' => $tok($p), 'sumber' => 'pengajuan', 'mahasiswa_id' => $p->mahasiswa_id, 'pengajuan_id' => $p->id,
                'nama' => $p->mahasiswa?->nama, 'tahun' => (int) $p->created_at->format('Y'), 'status' => 'Sedang diajukan',
            ]);

        $lama = ArsipJudul::query()->get(['id', 'judul', 'token', 'nama', 'tahun'])
            ->map(fn (ArsipJudul $a) => [
                'judul' => $a->judul, 'token' => $tok($a), 'sumber' => 'arsip', 'mahasiswa_id' => null, 'pengajuan_id' => null,
                'nama' => $a->nama, 'tahun' => $a->tahun, 'status' => 'Arsip judul lama',
            ]);

        return $this->korpus = $skripsi->concat($pengajuan)->concat($lama)->values();
    }

    /** @return array{idf: array<string, float>, n: int} */
    public function idf(): array
    {
        return $this->idf ??= TeksIndonesia::idf($this->korpus()->pluck('token'));
    }

    /** Kemiripan dua judul (0–100). */
    public function persen(string $a, string $b): int
    {
        return (int) round(100 * TeksIndonesia::cosine(TeksIndonesia::vektor(TeksIndonesia::token($a), $this->idf()), TeksIndonesia::vektor(TeksIndonesia::token($b), $this->idf())));
    }

    /**
     * Judul lain yang mirip, urut dari yang paling mirip.
     *
     * @param  array{mahasiswa_id?: ?int, pengajuan_id?: ?int}  $kecuali
     * @return Collection<int, array{judul: string, skor: int, merah: bool, sumber: string, nama: ?string, tahun: ?int, status: string}>
     */
    public function cari(string $judul, array $kecuali = []): Collection
    {
        $token = TeksIndonesia::token($judul);
        if (count($token) < 2) {
            return collect();
        }
        $idf = $this->idf();
        $q = TeksIndonesia::vektor($token, $idf);
        $ambang = $this->ambang();
        $merah = $this->merah();
        $mhs = $kecuali['mahasiswa_id'] ?? null;

        return $this->korpus()
            ->reject(fn ($r) => ($mhs && $r['mahasiswa_id'] === $mhs) || (($kecuali['pengajuan_id'] ?? null) && $r['pengajuan_id'] === $kecuali['pengajuan_id']))
            ->map(fn ($r) => ['skor' => (int) round(100 * TeksIndonesia::cosine($q, TeksIndonesia::vektor($r['token'], $idf)))] + $r)
            ->filter(fn ($r) => $r['skor'] >= $ambang)
            ->sortByDesc('skor')->unique(fn ($r) => Str::lower(trim($r['judul'])))->take(self::MAKS)
            ->map(fn ($r) => ['merah' => $r['skor'] >= $merah] + collect($r)->except(['token', 'mahasiswa_id', 'pengajuan_id'])->all())
            ->values();
    }
}
