<?php

namespace App\Support;

use App\Enums\JenisUjian;
use App\Models\Periode;

/**
 * Isi sisipan `[[alur.…]]` dan `[[jadwal.…]]` di FAQ, panduan, dan beranda, supaya teksnya selalu sama dengan aturan yang diatur admin:
 * alur.kompre · alur.syarat.{tahap} · alur.log.{tahap} · alur.batas.{semhas|sidang} (ketiganya boleh diakhiri .publikasi/.transisi)
 * · alur.rantai.{jenis permohonan} · jadwal.{judul|kompre|sempro|semhas|sidang}.
 */
class TeksAlur
{
    public static function isi(string $kunci): ?string
    {
        $b = explode('.', $kunci);
        if ($b[0] === 'jadwal' && count($b) === 2) {
            return self::jadwal($b[1]);
        }
        if ($b[0] !== 'alur' || count($b) < 2) {
            return null;
        }
        $akhir = end($b);
        $kelompok = $akhir !== 'umum' && isset(SyaratAlur::KELOMPOK[$akhir]) && count($b) > 2 ? [array_pop($b), 'umum'] : ['umum'];
        $x = $b[2] ?? null;

        return match (true) {
            $b[1] === 'kompre' => SyaratAlur::kalimatKompre($kelompok),
            $b[1] === 'syarat' && isset(SyaratAlur::TAHAP[$x]) => SyaratAlur::teks($x, $kelompok),
            $b[1] === 'log' && JenisUjian::tryFrom((string) $x) !== null => (string) SyaratAlur::nilai('log', $x, $kelompok),
            $b[1] === 'batas' && in_array($x, ['semhas', 'sidang'], true) => self::batas($x, $kelompok),
            $b[1] === 'rantai' && isset(RantaiPersetujuan::BAWAAN[$x]) => RantaiPersetujuan::teks($x),
            default => null,
        };
    }

    /** "paling cepat 3 dan paling lambat 6 bulan setelah Sempro" @param list<string>|string $kelompok */
    public static function batas(string $tahap, array|string $kelompok = 'umum'): string
    {
        $cepat = SyaratAlur::nilai('jeda', $tahap, $kelompok);
        $lambat = SyaratAlur::nilai('batas', $tahap, $kelompok);
        $dari = $tahap === 'semhas' || in_array('publikasi', (array) $kelompok, true) ? 'Sempro' : 'Semhas';
        $isi = implode(' dan ', array_filter([$cepat ? "paling cepat {$cepat}" : null, $lambat ? "paling lambat {$lambat}" : null]));

        return $isi === '' ? "tanpa batas waktu setelah {$dari}" : "{$isi} bulan setelah {$dari}";
    }

    /** "sedang dibuka sampai 7 Januari 2027" | "dibuka 4 – 7 Januari 2027" | "belum dijadwalkan prodi" */
    public static function jadwal(string $jenis): ?string
    {
        $ujian = JenisUjian::tryFrom($jenis);
        if (! $ujian && ! in_array($jenis, ['judul', 'kompre'], true)) {
            return null;
        }
        if ($jenis === 'judul' && ! app(PeriodePendaftaran::class)->judulBerperiode()) {
            return 'dibuka kapan saja';
        }
        $kalender = $ujian ? 'ujian' : $jenis;
        if ($p = Periode::dibukaUntuk($kalender, null, $ujian)) {
            $sampai = $p->tutup->isFuture() || $p->tutup->isToday() || ! $p->darurat_sampai ? $p->tutup : $p->darurat_sampai;

            return 'sedang dibuka sampai '.$sampai->translatedFormat('j F Y');
        }
        $p = Periode::berikutnyaUntuk($kalender, null, $ujian);

        return $p ? 'dibuka '.$p->rentang() : 'belum dijadwalkan prodi';
    }
}
