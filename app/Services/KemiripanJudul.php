<?php

namespace App\Services;

use App\Enums\TahapSkripsi;
use App\Models\PengajuanJudul;
use App\Models\Skripsi;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Cek kemiripan judul: membandingkan judul baru dengan judul skripsi (berjalan & lulus)
 * dan pengajuan judul yang masih menunggu. Kata umum (kata sambung, "sistem", "aplikasi", dst.)
 * diabaikan, kata diseragamkan (huruf kecil, imbuhan sederhana), lalu dihitung koefisien Dice.
 */
class KemiripanJudul
{
    /** Skor minimal (0–1) agar dianggap mirip. */
    public const AMBANG = 0.4;

    public const MAKS = 5;

    /** Kata yang terlalu umum di judul skripsi Informatika. */
    public const KATA_UMUM = [
        'dan', 'atau', 'di', 'ke', 'dari', 'pada', 'untuk', 'dengan', 'yang', 'dalam', 'sebagai', 'terhadap', 'oleh', 'serta', 'secara', 'antara', 'tentang', 'melalui',
        'berbasis', 'menggunakan', 'metode', 'algoritma', 'sistem', 'aplikasi', 'informasi', 'rancang', 'bangun', 'perancangan', 'pembangunan', 'implementasi',
        'penerapan', 'analisis', 'analisa', 'studi', 'kasus', 'pengembangan', 'kota', 'provinsi', 'kabupaten', 'universitas', 'bengkulu', 'prodi', 'program',
        'the', 'of', 'and', 'for', 'in', 'on', 'using', 'based', 'a', 'an', 'to', 'with', 'system', 'application',
    ];

    /** @return list<string> */
    public function kata(string $judul): array
    {
        $kata = preg_split('/[^a-z0-9]+/', Str::lower(Str::ascii($judul)), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $hasil = [];
        foreach ($kata as $k) {
            if (strlen($k) < 3 || in_array($k, self::KATA_UMUM, true)) {
                continue;
            }
            // Imbuhan sederhana: "klasifikasinya" → "klasifikasi", "pengenalan" tetap.
            $k = preg_replace('/(nya|kan|lah)$/', '', $k);
            $hasil[$k] = true;
        }

        return array_keys($hasil);
    }

    public function skor(array $a, array $b): float
    {
        if (! $a || ! $b) {
            return 0.0;
        }
        $sama = count(array_intersect($a, $b));

        return round(2 * $sama / (count($a) + count($b)), 2);
    }

    /**
     * Judul lain yang mirip, urut dari yang paling mirip.
     *
     * @param  array{mahasiswa_id?: ?int, pengajuan_id?: ?int, skripsi_id?: ?int}  $kecuali
     * @return Collection<int, array{judul: string, skor: int, sumber: string, nama: ?string, tahun: ?int, status: string}>
     */
    public function cari(string $judul, array $kecuali = []): Collection
    {
        $kata = $this->kata($judul);
        if (count($kata) < 2) {
            return collect();
        }
        $mhs = $kecuali['mahasiswa_id'] ?? null;

        $skripsi = Skripsi::query()->with('mahasiswa:id,nama')
            ->where(fn ($q) => $q->where('aktif', true)->orWhere('tahap', TahapSkripsi::Lulus->value))
            ->when($mhs, fn ($q) => $q->where('mahasiswa_id', '!=', $mhs))
            ->get(['id', 'mahasiswa_id', 'judul', 'tahap', 'tgl_lulus', 'tgl_mulai', 'created_at'])
            ->map(fn (Skripsi $s) => [
                'judul' => $s->judul, 'kata' => $this->kata($s->judul), 'sumber' => $s->tahap === TahapSkripsi::Lulus ? 'lulus' : 'berjalan',
                'nama' => $s->mahasiswa?->nama, 'tahun' => (int) ($s->tgl_lulus ?? $s->tgl_mulai ?? $s->created_at)?->format('Y'),
                'status' => $s->tahap === TahapSkripsi::Lulus ? 'Sudah lulus' : 'Sedang berjalan',
            ]);

        $pengajuan = PengajuanJudul::query()->with('mahasiswa:id,nama')->whereIn('status', ['diajukan', 'revisi'])
            ->when($mhs, fn ($q) => $q->where('mahasiswa_id', '!=', $mhs))
            ->when($kecuali['pengajuan_id'] ?? null, fn ($q, $id) => $q->whereKeyNot($id))
            ->get(['id', 'mahasiswa_id', 'judul', 'created_at'])
            ->map(fn (PengajuanJudul $p) => [
                'judul' => $p->judul, 'kata' => $this->kata($p->judul), 'sumber' => 'pengajuan',
                'nama' => $p->mahasiswa?->nama, 'tahun' => (int) $p->created_at->format('Y'), 'status' => 'Sedang diajukan',
            ]);

        return $skripsi->concat($pengajuan)
            ->map(fn ($r) => ['skor' => $this->skor($kata, $r['kata'])] + $r)
            ->filter(fn ($r) => $r['skor'] >= self::AMBANG)
            ->sortByDesc('skor')->unique(fn ($r) => Str::lower($r['judul']))->take(self::MAKS)
            ->map(fn ($r) => ['skor' => (int) round($r['skor'] * 100)] + collect($r)->except(['kata', 'skor'])->all())
            ->values();
    }
}
