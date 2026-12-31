<?php

use Database\Seeders\FaqAwalSeeder;
use Illuminate\Database\Migrations\Migration;

/** FAQ bawaan: pembaruan data akademik mahasiswa transisi. */
return new class extends Migration
{
    public function up(): void
    {
        (new FaqAwalSeeder)->tambahBaru();
    }

    public function down(): void {}
};
