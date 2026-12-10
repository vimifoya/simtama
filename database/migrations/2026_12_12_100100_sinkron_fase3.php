<?php

use Database\Seeders\PeranIzinSeeder;
use Database\Seeders\PersyaratanAwalSeeder;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        (new PeranIzinSeeder)->run();
        (new PersyaratanAwalSeeder)->run();
    }

    public function down(): void {}
};
