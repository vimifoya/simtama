<?php

use Database\Seeders\PeranIzinSeeder;
use Illuminate\Database\Migrations\Migration;

/** Izin baru lihat-laporan (Staf, Koordinator Prodi, Koordinator Skripsi). */
return new class extends Migration
{
    public function up(): void
    {
        (new PeranIzinSeeder)->run();
    }

    public function down(): void {}
};
