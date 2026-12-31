<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Formulir riwayat skripsi mahasiswa transisi: diisi bertahap (draf) oleh mahasiswa setelah akun dibuat
 * lewat QR transisi atau oleh staf, diverifikasi salah satu dari PA, PU, Koordinator Skripsi, staf, atau admin.
 * Setelah sah, data skripsi & ujian lama dibentuk otomatis (data_migrasi).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('riwayat_transisi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mahasiswa_id')->unique()->constrained('mahasiswa')->cascadeOnDelete();
            $table->string('status', 10)->default('draf')->index(); // draf | dikirim | ditolak | sah
            $table->unsignedTinyInteger('langkah')->default(2)->comment('langkah terakhir yang dibuka (2-5)');
            $table->json('isi')->nullable();
            $table->json('berkas')->nullable()->comment('kunci => berkas_id');
            $table->string('sumber', 10)->default('qr'); // qr | staf
            $table->foreignId('dibuat_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->text('catatan')->nullable()->comment('catatan penolakan terakhir');
            $table->timestamp('dikirim_at')->nullable();
            $table->foreignId('diverifikasi_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('diverifikasi_at')->nullable();
            $table->foreignId('skripsi_id')->nullable()->constrained('skripsi')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('riwayat_transisi');
    }
};
