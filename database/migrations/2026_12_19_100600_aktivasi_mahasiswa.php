<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Data verifikasi aktivasi akun lewat QR (diisi dari impor/form data master).
        Schema::table('mahasiswa', function (Blueprint $table) {
            $table->date('tgl_lahir')->nullable()->after('angkatan');
            $table->string('nik4', 4)->nullable()->after('tgl_lahir')->comment('4 digit terakhir NIK');
        });
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('diaktifkan_at')->nullable()->after('diundang_at');
        });
    }

    public function down(): void
    {
        Schema::table('mahasiswa', fn (Blueprint $table) => $table->dropColumn(['tgl_lahir', 'nik4']));
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('diaktifkan_at'));
    }
};
