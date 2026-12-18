<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Kop surat resmi prodi untuk SEMUA PDF (partial `pdf.partials.kop` + gaya `pdf.partials.gaya`).
 * Bentuk mengikuti contoh BA resmi prodi: logo UNIB kiri, enam baris Times rata tengah, garis ganda.
 */
class KopSurat
{
    /** Berkas logo unggahan admin (disk lokal, bukan penyimpanan cloud). */
    public const BERKAS_LOGO = 'kop/logo';

    /** @return list<array{0: string, 1: string}> [teks, kelas] */
    public static function baris(): array
    {
        $kementerian = mb_strtoupper((string) pengaturan('prodi.kementerian'));
        // "KEMENTERIAN PENDIDIKAN TINGGI, SAINS, DAN TEKNOLOGI" → dua baris setelah koma pertama, seperti kop resmi.
        $k = str_contains($kementerian, ',') ? [Str::before($kementerian, ',').',', trim(Str::after($kementerian, ','))] : [$kementerian];
        $alamat = trim((string) pengaturan('prodi.alamat'));
        $telp = trim((string) pengaturan('prodi.telepon'));

        return array_values(array_filter([
            ...array_map(fn ($t) => [$t, 'k1'], array_filter($k)),
            [mb_strtoupper((string) pengaturan('prodi.universitas')), 'k1'],
            [mb_strtoupper((string) pengaturan('prodi.fakultas')), 'k1'],
            ['PROGRAM STUDI S1 '.mb_strtoupper((string) pengaturan('prodi.nama')), 'k2'],
            [$alamat.($telp !== '' ? ($alamat !== '' ? ', ' : '').'Telp '.$telp : ''), 'k3'],
        ], fn ($b) => trim($b[0]) !== ''));
    }

    public static function pathLogo(): ?string
    {
        $unggah = pengaturan('prodi.logo_kop') ? storage_path('app/'.self::BERKAS_LOGO.'.'.pengaturan('prodi.logo_kop')) : null;
        if ($unggah && is_file($unggah)) {
            return $unggah;
        }
        $bawaan = public_path('img/logo-unib-hd.png');

        return is_file($bawaan) ? $bawaan : null;
    }

    /** Logo sebagai data URI untuk dompdf. */
    public static function logo(): ?string
    {
        $p = self::pathLogo();
        if (! $p) {
            return null;
        }
        $mime = str_ends_with($p, '.jpg') || str_ends_with($p, '.jpeg') ? 'image/jpeg' : 'image/png';

        return 'data:'.$mime.';base64,'.base64_encode((string) file_get_contents($p));
    }
}
