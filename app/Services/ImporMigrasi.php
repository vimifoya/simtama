<?php

namespace App\Services;

use App\Enums\HasilUjian;
use App\Enums\Jalur;
use App\Enums\JenisUjian;
use App\Enums\StatusJudul;
use App\Enums\StatusUjian;
use App\Enums\TahapSkripsi;
use App\Models\Dosen;
use App\Models\Mahasiswa;
use App\Models\Periode;
use App\Models\Skripsi;
use App\Models\User;
use App\Support\KalenderKerja;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Migrasi skripsi yang sudah berjalan sebelum SIMTAMA dipakai: langsung ke tahap terakhirnya,
 * lengkap dengan judul, PU/PP, dan Sempro/Semhas lama (tanggal + nilai) bertanda data_migrasi.
 * Skripsi migrasi otomatis berstatus mahasiswa transisi (Kompre cukup lulus sebelum daftar Sidang).
 */
class ImporMigrasi
{
    public const KOLOM = 'nim;judul;kbk;jalur;nip_pu;nip_pp;tahap;tgl_mulai;tgl_sempro;nilai_sempro;tgl_semhas;nilai_semhas;log_disetujui';

    /** Tahap yang boleh diimpor per jalur. Publikasi berhenti di Artikel: LoA dicatat mahasiswa di sistem → Sidang. */
    public const TAHAP = [
        'reguler' => ['proposal', 'penelitian', 'sidang'],
        'publikasi' => ['proposal', 'artikel'],
    ];

    /**
     * @param  list<array<string, string>>  $baris
     * @return array{dibuat: int, diperbarui: int, galat: list<string>}
     */
    public function impor(array $baris, User $staf): array
    {
        $hasil = ['dibuat' => 0, 'diperbarui' => 0, 'galat' => []];
        foreach ($baris as $i => $r) {
            $no = $i + 2;
            try {
                $this->satu($r, $staf);
                $hasil['dibuat']++;
            } catch (\InvalidArgumentException $e) {
                $hasil['galat'][] = "Baris {$no} (".($r['nim'] ?? '?')."): {$e->getMessage()}";
            }
        }

        return $hasil;
    }

    /** @param array<string, string> $r */
    protected function satu(array $r, User $staf): Skripsi
    {
        $gagal = fn (string $pesan) => throw new \InvalidArgumentException($pesan);
        $m = Mahasiswa::query()->where('nim', $r['nim'] ?? '')->first() ?? $gagal('NIM belum ada di data master mahasiswa.');
        if ($m->skripsiAktif()->exists()) {
            $gagal('sudah punya skripsi aktif.');
        }
        $judul = trim($r['judul'] ?? '');
        if (mb_strlen($judul) < 10) {
            $gagal('judul kosong atau terlalu pendek.');
        }
        $kbk = trim($r['kbk'] ?? '');
        if (! in_array($kbk, pengaturan('kbk.daftar'), true)) {
            $gagal("KBK \"{$kbk}\" tidak dikenal.");
        }
        $jalur = Jalur::tryFrom(strtolower(trim($r['jalur'] ?? 'reguler')) ?: 'reguler') ?? $gagal('jalur harus reguler atau publikasi.');
        $dosen = fn (string $kolom) => Dosen::query()->where('nip', trim($r[$kolom] ?? ''))->orWhere('nidn', trim($r[$kolom] ?? ''))->first()
            ?? $gagal(strtoupper(str_replace('nip_', '', $kolom)).' dengan NIP/NIDN "'.($r[$kolom] ?? '').'" tidak ditemukan.');
        [$pu, $pp] = [$dosen('nip_pu'), $dosen('nip_pp')];
        if ($pu->id === $pp->id) {
            $gagal('PU dan PP harus berbeda.');
        }
        $tahap = strtolower(trim($r['tahap'] ?? '')) ?: 'proposal';
        if (! in_array($tahap, self::TAHAP[$jalur->value], true)) {
            $gagal("tahap untuk jalur {$jalur->value}: ".implode(', ', self::TAHAP[$jalur->value]).'.');
        }
        $tanggal = function (string $kolom, bool $wajib) use ($r, $gagal): ?CarbonImmutable {
            $v = trim($r[$kolom] ?? '');
            if ($v === '') {
                return $wajib ? $gagal("{$kolom} wajib diisi untuk tahap ini.") : null;
            }
            try {
                return CarbonImmutable::parse($v)->startOfDay();
            } catch (\Throwable) {
                return $gagal("{$kolom} \"{$v}\" bukan tanggal (pakai YYYY-MM-DD).");
            }
        };
        $nilai = function (string $kolom) use ($r, $gagal): float {
            $v = str_replace(',', '.', trim($r[$kolom] ?? ''));

            return is_numeric($v) && $v >= 0 && $v <= 100 ? (float) $v : $gagal("{$kolom} wajib angka 0–100.");
        };
        $tglSempro = $tanggal('tgl_sempro', $tahap !== 'proposal');
        $tglSemhas = $tanggal('tgl_semhas', $tahap === 'sidang');
        $ujian = array_filter([
            'sempro' => $tglSempro ? [$tglSempro, $nilai('nilai_sempro')] : null,
            'semhas' => $tglSemhas ? [$tglSemhas, $nilai('nilai_semhas')] : null,
        ]);
        $mulai = $tanggal('tgl_mulai', false) ?? $tglSempro ?? CarbonImmutable::today();
        $log = max(0, min(50, (int) ($r['log_disetujui'] ?? 0)));

        return $this->bentuk($m, [
            'judul' => $judul, 'kbk' => $kbk, 'jalur' => $jalur, 'pu' => $pu, 'pp' => $pp, 'tahap' => TahapSkripsi::from($tahap), 'mulai' => $mulai, 'log' => $log,
            'ujian' => array_map(fn ($u) => ['tgl' => $u[0], 'nilai' => $u[1]], $ujian),
        ], $staf);
    }

    /**
     * Bentuk skripsi migrasi dari data yang sudah diperiksa (dipakai impor CSV & formulir riwayat transisi).
     *
     * @param  array{judul: string, kbk: string, jalur: Jalur, pu: Dosen, pp: Dosen, tahap: TahapSkripsi, mulai: CarbonImmutable, log?: int,
     *     ringkasan?: string, ujian?: array<string, array{tgl: CarbonImmutable, nilai: float, hasil?: HasilUjian, selesai?: bool, ketua?: ?Dosen, anggota?: ?Dosen, ba_id?: ?int}>}  $d
     */
    public function bentuk(Mahasiswa $m, array $d, User $oleh): Skripsi
    {
        $gagal = fn (string $pesan) => throw new \InvalidArgumentException($pesan);
        if ($m->skripsiAktif()->exists()) {
            $gagal('sudah punya skripsi aktif.');
        }
        ['judul' => $judul, 'kbk' => $kbk, 'jalur' => $jalur, 'pu' => $pu, 'pp' => $pp, 'tahap' => $tahap, 'mulai' => $mulai] = $d;
        $ringkasan = $d['ringkasan'] ?? 'Data migrasi (skripsi berjalan sebelum SIMTAMA).';
        $log = (int) ($d['log'] ?? 0);

        return DB::transaction(function () use ($m, $judul, $kbk, $jalur, $pu, $pp, $tahap, $mulai, $log, $ringkasan, $d, $oleh, $gagal) {
            $s = Skripsi::query()->create([
                'mahasiswa_id' => $m->id, 'judul' => $judul, 'ringkasan' => $ringkasan, 'kbk' => $kbk,
                'jalur' => $jalur, 'tahap' => $tahap, 'aktif' => true, 'tgl_mulai' => $mulai, 'data_migrasi' => true,
            ]);
            $m->pengajuanJudul()->create([
                'skripsi_id' => $s->id, 'jenis' => 'baru', 'judul' => $judul, 'ringkasan' => $ringkasan, 'kbk' => $kbk, 'jalur' => $jalur,
                'status' => StatusJudul::Disetujui, 'catatan' => 'Data migrasi', 'diputuskan_oleh' => $oleh->id, 'diputuskan_at' => $mulai,
            ]);
            foreach (['pu' => $pu, 'pp' => $pp] as $peran => $dosen) {
                $s->pembimbing()->create(['dosen_id' => $dosen->id, 'peran' => $peran, 'ditetapkan_oleh' => $oleh->id]);
            }
            foreach ($d['ujian'] ?? [] as $jenis => $u) {
                $tgl = $u['tgl'];
                $selesai = $u['selesai'] ?? true;
                $hasil = $u['hasil'] ?? HasilUjian::Minor;
                $periode = Periode::untuk('ujian', $tgl->year, $tgl->month) ?? $gagal("tidak ada periode untuk {$jenis} {$tgl->format('Y-m')}.");
                $ujian = $s->ujian()->create([
                    'kode' => (string) Str::uuid(), 'jenis' => $jenis, 'jalur' => $jalur, 'percobaan_ke' => 1, 'periode_id' => $periode->id,
                    'status' => $selesai ? StatusUjian::RevisiDisetujui : StatusUjian::Selesai, 'hasil' => $hasil, 'nilai' => $u['nilai'], 'judul' => $judul,
                    'jadwal_mulai' => $tgl->setTime(9, 0), 'dikunci_at' => $tgl, 'revisi_selesai_at' => $selesai ? $tgl : null, 'data_migrasi' => true,
                    'batas_revisi' => $selesai ? null : app(KalenderKerja::class)->batasRevisi($hasil->value, today()),
                    'ba_scan_id' => $u['ba_id'] ?? null,
                    'catatan' => 'Data migrasi: '.JenisUjian::from($jenis)->singkat().' dilaksanakan sebelum SIMTAMA.',
                ]);
                $dosenUjian = array_filter(['pu' => $pu, 'pp' => $pp, 'ketua' => $u['ketua'] ?? null, 'anggota' => $u['anggota'] ?? null]);
                foreach ($dosenUjian as $peran => $dosen) {
                    $revisi = in_array($peran, ['pu', 'pp'], true) ? ($selesai ? 'setuju' : 'menunggu') : null;
                    $ujian->dosen()->create(['dosen_id' => $dosen->id, 'peran' => $peran, 'ditetapkan_oleh' => $oleh->id, 'kehadiran' => 'luring', 'revisi_status' => $revisi, 'revisi_at' => $selesai && $revisi ? $tgl : null]);
                }
            }
            for ($k = 1; $k <= $log; $k++) {
                $s->log()->create([
                    'fase' => $s->faseBimbingan(), 'dosen_id' => $k % 2 ? $pu->id : $pp->id, 'tanggal' => today(),
                    'topik' => "Bimbingan sebelum SIMTAMA (kartu bimbingan) #{$k}", 'status' => 'disetujui', 'diputuskan_at' => now(),
                ]);
            }

            return $s;
        });
    }
}
