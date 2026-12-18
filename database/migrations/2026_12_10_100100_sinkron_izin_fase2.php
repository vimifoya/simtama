<?php

use Database\Seeders\PeranIzinSeeder;
use Illuminate\Database\Migrations\Migration;

/** Menambahkan izin baru fase 2 (kelola-kompre, putuskan-judul) ke peran yang ada. */
return new class extends Migration
{
    public function up(): void
    {
        (new PeranIzinSeeder)->run();
    }

    public function down(): void {}
};
