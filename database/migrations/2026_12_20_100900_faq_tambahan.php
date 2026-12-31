<?php

use Database\Seeders\FaqAwalSeeder;
use Illuminate\Database\Migrations\Migration;

/** FAQ bawaan tambahan + jawaban bawaan yang mengikuti pengaturan (FAQ yang sudah diubah staf tidak disentuh). */
return new class extends Migration
{
    public function up(): void
    {
        (new FaqAwalSeeder)->tambahBaru();
    }

    public function down(): void {}
};
