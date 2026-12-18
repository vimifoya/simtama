<?php

use Database\Seeders\FaqAwalSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Aturan prodi pindah ke pengaturan admin: salinan rubrik per ujian (agar perubahan rubrik tidak berlaku surut)
 * dan FAQ kuota diperbarui.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ujian', function (Blueprint $table) {
            $table->text('rubrik')->nullable();
        });
        (new FaqAwalSeeder)->tambahBaru();
    }

    public function down(): void
    {
        Schema::table('ujian', fn (Blueprint $table) => $table->dropColumn('rubrik'));
    }
};
