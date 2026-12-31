<?php

use Database\Seeders\PeranIzinSeeder;
use Database\Seeders\PersyaratanAwalSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Fase 4 (jalur reguler): Semhas, Sidang, administrasi akhir & kelulusan. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('persyaratan', function (Blueprint $table) {
            $table->string('kondisi', 20)->nullable()->after('jalur')->comment('null = selalu; lewat_batas = hanya bila melewati batas waktu antar-tahap');
        });

        Schema::table('ujian', function (Blueprint $table) {
            $table->unsignedSmallInteger('skor_toefl')->nullable()->after('sks_saat_daftar');
            $table->decimal('persen_turnitin', 5, 2)->nullable()->after('skor_toefl');
        });

        Schema::table('skripsi', function (Blueprint $table) {
            $table->string('akhir_status', 12)->nullable()->comment('diajukan|perbaikan|valid (administrasi akhir)');
            $table->timestamp('akhir_diajukan_at')->nullable();
            $table->decimal('nilai_akhir', 5, 2)->nullable();
            $table->string('nilai_huruf', 3)->nullable();
            $table->json('rincian_nilai')->nullable();
            $table->date('tgl_lulus')->nullable();
            $table->uuid('kode_lulus')->nullable()->unique();
            $table->foreignId('disahkan_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('disahkan_at')->nullable();
        });

        // Berkas administrasi akhir (syarat "akhir" yang diatur prodi), diperiksa staf sebelum kelulusan disahkan.
        Schema::create('berkas_akhir', function (Blueprint $table) {
            $table->id();
            $table->foreignId('skripsi_id')->constrained('skripsi')->cascadeOnDelete();
            $table->foreignId('persyaratan_id')->constrained('persyaratan')->restrictOnDelete();
            $table->foreignId('berkas_id')->nullable()->constrained('berkas')->nullOnDelete();
            $table->string('status', 10)->default('menunggu')->comment('menunggu|valid|ditolak');
            $table->string('catatan', 500)->nullable();
            $table->foreignId('diperiksa_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('diperiksa_at')->nullable();
            $table->timestamps();
            $table->unique(['skripsi_id', 'persyaratan_id']);
        });

        (new PeranIzinSeeder)->run();
        (new PersyaratanAwalSeeder)->run();
    }

    public function down(): void
    {
        Schema::dropIfExists('berkas_akhir');
        Schema::table('skripsi', function (Blueprint $table) {
            $table->dropConstrainedForeignId('disahkan_oleh');
            $table->dropUnique(['kode_lulus']);
            $table->dropColumn(['akhir_status', 'akhir_diajukan_at', 'nilai_akhir', 'nilai_huruf', 'rincian_nilai', 'tgl_lulus', 'kode_lulus', 'disahkan_at']);
        });
        Schema::table('ujian', fn (Blueprint $t) => $t->dropColumn(['skor_toefl', 'persen_turnitin']));
        Schema::table('persyaratan', fn (Blueprint $t) => $t->dropColumn('kondisi'));
    }
};
