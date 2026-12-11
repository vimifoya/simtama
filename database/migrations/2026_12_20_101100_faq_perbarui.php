<?php

use Database\Seeders\FaqAwalSeeder;
use Illuminate\Database\Migrations\Migration;

/** FAQ bawaan diperbarui (variasi kalimat baru, gaya "kamu") (FAQ yang sudah diubah staf tidak disentuh). */
return new class extends Migration
{
    public function up(): void
    {
        (new FaqAwalSeeder)->tambahBaru();
    }

    public function down(): void {}
};
