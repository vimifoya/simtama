<?php

namespace App\Support;

use Illuminate\Support\Str;

/** Kontak & media sosial prodi dari pengaturan (footer beranda, Asisten SIMTAMA). */
class KontakProdi
{
    public static function rapikanInstagram(?string $v): ?string
    {
        $v = trim((string) $v);
        if ($v === '') {
            return null;
        }
        $v = preg_replace('#^(https?://)?(www\.)?instagram\.com/#i', '', $v);

        return ltrim(trim($v, '/ '), '@') ?: null;
    }

    public static function rapikanWebsite(?string $v): ?string
    {
        $v = trim((string) $v);

        return $v === '' ? null : (preg_match('#^https?://#i', $v) ? $v : 'https://'.$v);
    }

    /** @return array{0: string, 1: string}|null [tampilan, url] */
    public static function instagram(): ?array
    {
        $u = self::rapikanInstagram(pengaturan('prodi.instagram'));

        return $u ? ['@'.$u, 'https://instagram.com/'.$u] : null;
    }

    /** @return array{0: string, 1: string}|null */
    public static function website(): ?array
    {
        $u = self::rapikanWebsite(pengaturan('prodi.website'));

        return $u ? [Str::of($u)->after('://')->rtrim('/')->toString(), $u] : null;
    }

    /** Nomor WA format wa.me bila telepon prodi berupa nomor HP. */
    public static function wa(): ?string
    {
        $n = preg_replace('/\D/', '', (string) pengaturan('prodi.telepon'));
        if ($n === '') {
            return null;
        }
        $n = str_starts_with($n, '0') ? '62'.substr($n, 1) : $n;

        return str_starts_with($n, '628') ? $n : null;
    }
}
