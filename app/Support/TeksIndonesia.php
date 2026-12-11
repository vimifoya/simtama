<?php

namespace App\Support;

use Illuminate\Support\Str;
use Sastrawi\Stemmer\StemmerFactory;
use Sastrawi\Stemmer\StemmerInterface;
use Sastrawi\StopWordRemover\StopWordRemoverFactory;

/**
 * Pengolah teks bahasa Indonesia untuk fitur "pintar" lokal (tanpa layanan luar):
 * kata dasar (stemmer Sastrawi), buang kata sambung & kata umum judul skripsi, lalu TF-IDF + cosine.
 */
class TeksIndonesia
{
    /** Kata yang terlalu umum di judul skripsi Informatika (dibandingkan setelah jadi kata dasar). */
    public const KATA_UMUM = [
        'sistem', 'aplikasi', 'informasi', 'rancang', 'bangun', 'kembang', 'implementasi', 'terap', 'analisis', 'analisa', 'studi', 'kasus',
        'metode', 'algoritma', 'basis', 'bas', 'guna', 'kota', 'provinsi', 'kabupaten', 'universitas', 'bengkulu', 'prodi', 'program', 'teknik', 'fakultas',
        'the', 'of', 'and', 'for', 'in', 'on', 'using', 'based', 'to', 'with', 'system', 'application', 'study', 'case', 'by', 'at', 'an',
    ];

    protected static ?StemmerInterface $stemmer = null;

    /** @var array<string, true>|null */
    protected static ?array $buang = null;

    /** @var array<string, string> cache kata → kata dasar */
    protected static array $cache = [];

    protected static function stemmer(): StemmerInterface
    {
        return self::$stemmer ??= (new StemmerFactory)->createStemmer();
    }

    /** @return array<string, true> */
    protected static function buang(): array
    {
        if (self::$buang === null) {
            self::$buang = array_fill_keys(array_merge((new StopWordRemoverFactory)->getStopWords(), self::KATA_UMUM), true);
        }

        return self::$buang;
    }

    /** @var array<string, true>|null kamus kata dasar Sastrawi */
    protected static ?array $kamus = null;

    /** Kata dasar satu kata (huruf kecil). */
    public static function dasar(string $kata): string
    {
        return self::$cache[$kata] ??= self::stemmer()->stem($kata) ?: $kata;
    }

    /** Kata (atau kata dasarnya) ada di kamus bahasa Indonesia Sastrawi. */
    public static function diKamus(string $kata): bool
    {
        if (self::$kamus === null) {
            $berkas = dirname((new \ReflectionClass(StemmerFactory::class))->getFileName(), 4).'/data/kata-dasar.txt';
            self::$kamus = is_file($berkas) ? array_fill_keys(preg_split('/\R/', trim((string) file_get_contents($berkas))) ?: [], true) : [];
        }

        return isset(self::$kamus[$kata]) || isset(self::$kamus[self::dasar($kata)]);
    }

    /**
     * Kata dasar penting dari sebuah teks (boleh berulang, untuk frekuensi).
     *
     * @return list<string>
     */
    public static function token(?string $teks): array
    {
        $kata = preg_split('/[^a-z0-9]+/', Str::lower(Str::ascii((string) $teks)), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $buang = self::buang();
        $hasil = [];
        foreach ($kata as $k) {
            if (strlen($k) < 3 || isset($buang[$k]) || ctype_digit($k)) {
                continue;
            }
            $d = self::$cache[$k] ??= self::stemmer()->stem($k) ?: $k;
            if (strlen($d) < 3 || isset($buang[$d])) {
                continue;
            }
            $hasil[] = $d;
        }

        return $hasil;
    }

    /** Token disimpan sebagai teks dipisah spasi. */
    public static function teks(?string $teks): string
    {
        return implode(' ', self::token($teks));
    }

    /** @return list<string> */
    public static function dariTeks(?string $tersimpan): array
    {
        return $tersimpan === null || $tersimpan === '' ? [] : explode(' ', $tersimpan);
    }

    /**
     * IDF dari kumpulan dokumen (tiap dokumen = daftar token).
     *
     * @param  iterable<list<string>>  $dokumen
     * @return array{idf: array<string, float>, n: int}
     */
    public static function idf(iterable $dokumen): array
    {
        $df = [];
        $n = 0;
        foreach ($dokumen as $t) {
            $n++;
            foreach (array_unique($t) as $k) {
                $df[$k] = ($df[$k] ?? 0) + 1;
            }
        }

        return ['idf' => array_map(fn ($d) => log(($n + 1) / ($d + 1)) + 1, $df), 'n' => $n];
    }

    /**
     * Vektor TF-IDF ternormalisasi.
     *
     * @param  list<string>  $token
     * @param  array{idf: array<string, float>, n: int}  $idf
     * @return array<string, float>
     */
    public static function vektor(array $token, array $idf): array
    {
        $v = [];
        $bawaan = log($idf['n'] + 1) + 1; // kata yang belum pernah muncul = paling khas
        foreach (array_count_values($token) as $k => $tf) {
            $v[$k] = (1 + log($tf)) * ($idf['idf'][$k] ?? $bawaan);
        }
        $panjang = sqrt(array_sum(array_map(fn ($x) => $x * $x, $v)));

        return $panjang > 0 ? array_map(fn ($x) => $x / $panjang, $v) : [];
    }

    /** @param array<string, float> $a @param array<string, float> $b */
    public static function cosine(array $a, array $b): float
    {
        if (count($a) > count($b)) {
            [$a, $b] = [$b, $a];
        }
        $s = 0.0;
        foreach ($a as $k => $x) {
            if (isset($b[$k])) {
                $s += $x * $b[$k];
            }
        }

        return min(1.0, $s);
    }
}
