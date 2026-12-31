<?php

use Database\Seeders\PeranIzinSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Laporan masalah sistem (pengguna → admin) + pencatatan ujian di TASTED (sistem kampus) oleh staf.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('laporan_masalah', function (Blueprint $table) {
            $table->id();
            $table->string('nomor', 16)->nullable()->unique();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete()->comment('null = galat otomatis');
            $table->string('peran', 32)->nullable();
            $table->string('jenis', 32);
            $table->text('isi');
            $table->text('langkah')->nullable();
            $table->string('status', 24)->default('baru');
            $table->string('prioritas', 12)->default('sedang');
            $table->boolean('otomatis')->default(false);
            $table->string('sidik', 64)->nullable()->comment('pengelompokan galat otomatis');
            $table->unsignedInteger('jumlah')->default(1);
            $table->json('akun_terdampak')->nullable();
            $table->json('data')->nullable()->comment('halaman, perangkat, galat terakhir (tidak tampil ke pelapor)');
            $table->json('lampiran')->nullable()->comment('id berkas tangkapan layar');
            $table->foreignId('induk_id')->nullable()->constrained('laporan_masalah')->nullOnDelete();
            $table->timestamp('terakhir_at')->nullable();
            $table->timestamp('selesai_at')->nullable();
            $table->timestamp('ditutup_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'otomatis']);
            $table->index('sidik');
        });

        Schema::create('laporan_masalah_tanggapan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('laporan_masalah_id')->constrained('laporan_masalah')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->boolean('dari_admin')->default(false);
            $table->text('isi')->nullable();
            $table->string('status', 24)->nullable()->comment('status baru bila tanggapan mengubah status');
            $table->timestamps();
        });

        Schema::table('ujian', function (Blueprint $table) {
            $table->timestamp('tasted_at')->nullable();
            $table->foreignId('tasted_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->string('tasted_nomor', 64)->nullable();
            $table->timestamp('tasted_ubah_at')->nullable()->comment('jadwal/penguji berubah setelah dicatat');
            $table->string('tasted_ubah_ket', 255)->nullable();
            $table->timestamp('tasted_nilai_at')->nullable();
            $table->foreignId('tasted_nilai_oleh')->nullable()->constrained('users')->nullOnDelete();
        });

        (new PeranIzinSeeder)->run();
    }

    public function down(): void
    {
        Schema::table('ujian', function (Blueprint $table) {
            $table->dropConstrainedForeignId('tasted_oleh');
            $table->dropConstrainedForeignId('tasted_nilai_oleh');
            $table->dropColumn(['tasted_at', 'tasted_nomor', 'tasted_ubah_at', 'tasted_ubah_ket', 'tasted_nilai_at']);
        });
        Schema::dropIfExists('laporan_masalah_tanggapan');
        Schema::dropIfExists('laporan_masalah');
    }
};
