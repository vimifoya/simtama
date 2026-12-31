<?php

use App\Support\Pengaturan;

if (! function_exists('pengaturan')) {
    function pengaturan(?string $key = null, mixed $default = null): mixed
    {
        $p = app(Pengaturan::class);

        return $key === null ? $p : $p->get($key, $default);
    }
}
