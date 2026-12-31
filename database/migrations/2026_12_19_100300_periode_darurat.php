<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('periode', function (Blueprint $table) {
            // Tanggal tutup sebelum dipersingkat: pendaftar yang sudah masuk tetap diproses sampai tanggal ini.
            $table->date('batas_proses')->nullable()->after('tutup');
            // Buka darurat oleh staf (hal mendesak), dengan alasan wajib.
            $table->date('darurat_sampai')->nullable()->after('batas_proses');
            $table->string('darurat_alasan', 255)->nullable()->after('darurat_sampai');
            $table->foreignId('darurat_oleh')->nullable()->after('darurat_alasan')->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('periode', function (Blueprint $table) {
            $table->dropConstrainedForeignId('darurat_oleh');
            $table->dropColumn(['batas_proses', 'darurat_sampai', 'darurat_alasan']);
        });
    }
};
