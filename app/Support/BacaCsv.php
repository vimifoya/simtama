<?php

namespace App\Support;

/** Pembaca CSV sederhana (pemisah koma atau titik koma, baris pertama = header). */
class BacaCsv
{
    /** @return list<array<string, string>> */
    public static function baca(string $path): array
    {
        $isi = file_get_contents($path);
        $isi = preg_replace('/^\xEF\xBB\xBF/', '', (string) $isi); // BOM Excel
        $baris = preg_split('/\r\n|\n|\r/', trim($isi));
        if (! $baris || $baris === ['']) {
            return [];
        }

        $pemisah = substr_count($baris[0], ';') > substr_count($baris[0], ',') ? ';' : ',';
        $header = array_map(fn ($h) => strtolower(trim($h)), str_getcsv(array_shift($baris), $pemisah, '"', ''));

        $hasil = [];
        foreach ($baris as $b) {
            if (trim($b) === '') {
                continue;
            }
            $kolom = str_getcsv($b, $pemisah, '"', '');
            $hasil[] = array_combine($header, array_map('trim', array_pad(array_slice($kolom, 0, count($header)), count($header), '')));
        }

        return $hasil;
    }
}
