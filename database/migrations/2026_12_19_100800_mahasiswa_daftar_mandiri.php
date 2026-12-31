<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Mahasiswa yang mendata dirinya sendiri lewat QR (sosialisasi skripsi), untuk ditinjau staf.
        Schema::table('mahasiswa', function (Blueprint $table) {
            $table->timestamp('daftar_mandiri_at')->nullable()->after('nik4');
            $table->timestamp('ditinjau_at')->nullable()->after('daftar_mandiri_at');
        });
    }

    public function down(): void
    {
        Schema::table('mahasiswa', fn (Blueprint $table) => $table->dropColumn(['daftar_mandiri_at', 'ditinjau_at']));
    }
};
