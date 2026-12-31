<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $table) {
            $table->string('key', 100)->primary();
            $table->json('value')->nullable();
            $table->timestamps();
        });

        // Hari libur/cuti bersama — berlaku untuk kalender staf dan dosen.
        Schema::create('hari_libur', function (Blueprint $table) {
            $table->id();
            $table->date('tanggal')->unique();
            $table->string('keterangan');
            $table->timestamps();
        });

        Schema::create('skala_nilai', function (Blueprint $table) {
            $table->id();
            $table->string('huruf', 3)->unique();
            $table->decimal('nilai_min', 5, 2)->comment('batas bawah (inklusif), skala 0-100');
            $table->decimal('bobot', 3, 2)->comment('angka mutu, mis. A = 4.00');
            $table->boolean('lulus')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('skala_nilai');
        Schema::dropIfExists('hari_libur');
        Schema::dropIfExists('settings');
    }
};
