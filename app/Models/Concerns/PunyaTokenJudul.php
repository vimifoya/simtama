<?php

namespace App\Models\Concerns;

use App\Support\TeksIndonesia;

/** Mengisi kolom `token` (kata dasar judul) setiap kali judul berubah. */
trait PunyaTokenJudul
{
    protected static function bootPunyaTokenJudul(): void
    {
        static::saving(function ($m) {
            if ($m->isDirty('judul') || $m->token === null) {
                $m->token = TeksIndonesia::teks($m->judul);
            }
        });
    }
}
