<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Mahasiswa transisi: skripsi yang sudah berjalan sebelum aturan "Kompre sebelum Sempro" berlaku.
 * transisi null = otomatis (tgl_mulai sebelum pengaturan kompre.transisi_sebelum, atau data migrasi); true/false = diatur staf.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('skripsi', function (Blueprint $table) {
            $table->boolean('transisi')->nullable()->after('berakhir');
            $table->boolean('data_migrasi')->default(false)->after('transisi');
        });
        Schema::table('ujian', function (Blueprint $table) {
            $table->boolean('data_migrasi')->default(false)->after('qr_rahasia');
        });
    }

    public function down(): void
    {
        Schema::table('skripsi', fn (Blueprint $t) => $t->dropColumn(['transisi', 'data_migrasi']));
        Schema::table('ujian', fn (Blueprint $t) => $t->dropColumn('data_migrasi'));
    }
};
