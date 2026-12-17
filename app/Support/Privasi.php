<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\HtmlString;

/** Persetujuan pengolahan data pribadi (UU PDP): teks kebijakan diatur admin, persetujuan per versi. */
class Privasi
{
    public static function wajib(): bool
    {
        return config('simtama.privasi', true) && (bool) pengaturan('privasi.wajib');
    }

    public static function versi(): string
    {
        return (string) (pengaturan('privasi.versi') ?: '1');
    }

    public static function sudahSetuju(User $u): bool
    {
        return $u->privasi_setuju_at !== null && (string) $u->privasi_versi === self::versi();
    }

    public static function catat(User $u): void
    {
        $u->forceFill(['privasi_setuju_at' => now(), 'privasi_versi' => self::versi()])->saveQuietly();
    }

    /** Isi kebijakan: paragraf, baris "- " jadi butir, **tebal**. */
    public static function html(): HtmlString
    {
        $html = '';
        $daftar = false;
        foreach (preg_split('/\R/', (string) pengaturan('privasi.isi')) as $baris) {
            $t = trim($baris);
            $isi = preg_replace('/\*\*(.+?)\*\*/', '<strong>$1</strong>', e(ltrim($t, '- ')));
            if (str_starts_with($t, '- ')) {
                $html .= ($daftar ? '' : '<ul>').'<li>'.$isi.'</li>';
                $daftar = true;

                continue;
            }
            if ($daftar) {
                $html .= '</ul>';
                $daftar = false;
            }
            if ($t !== '') {
                $html .= '<p>'.$isi.'</p>';
            }
        }

        return new HtmlString($html.($daftar ? '</ul>' : ''));
    }
}
