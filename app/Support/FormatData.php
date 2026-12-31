<?php

namespace App\Support;

/**
 * Merapikan isian bebas mahasiswa/staf: NPM huruf besar tanpa spasi/tanda baca,
 * nama "Huruf Besar Di Awal Kata" (termasuk setelah tanda petik/tanda hubung).
 */
class FormatData
{
    public static function npm(?string $npm): string
    {
        return strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) $npm));
    }

    /** Pola NPM prodi (config simtama.npm.pola); kosong = bebas alfanumerik. */
    public static function npmSah(string $npm): bool
    {
        $pola = config('simtama.npm.pola');

        return $npm !== '' && (! $pola || preg_match($pola, $npm) === 1);
    }

    /** Angkatan dari NPM (grup pertama pola = 2 digit tahun), null bila tidak terbaca. */
    public static function angkatan(string $npm): ?int
    {
        $pola = config('simtama.npm.pola');
        if ($pola && preg_match($pola, $npm, $m) && isset($m[1])) {
            return strlen($m[1]) === 2 ? 2000 + (int) $m[1] : (int) $m[1];
        }

        return null;
    }

    public static function nama(?string $nama): string
    {
        $nama = trim(preg_replace('/\s+/u', ' ', (string) $nama));
        $nama = mb_convert_case(mb_strtolower($nama), MB_CASE_TITLE, 'UTF-8');

        // "O'neil" → "O'Neil", "nur-aini" sudah "Nur-Aini" oleh MB_CASE_TITLE.
        return preg_replace_callback("/(['’])(\p{Ll})/u", fn ($m) => $m[1].mb_strtoupper($m[2]), $nama);
    }
}
