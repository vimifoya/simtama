<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Log bimbingan (pengganti kartu bimbingan) dan persetujuan berjenjang
 * (ACC proposal: PU + PP, lalu Koordinator Skripsi) dengan kode verifikasi QR.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bimbingan_log', function (Blueprint $table) {
            $table->id();
            $table->foreignId('skripsi_id')->constrained('skripsi')->cascadeOnDelete();
            $table->string('fase', 12)->comment('proposal|hasil|artikel|pra_sidang');
            $table->foreignId('dosen_id')->constrained('dosen');
            $table->date('tanggal');
            $table->string('topik', 255);
            $table->text('uraian')->nullable();
            $table->foreignId('berkas_id')->nullable()->constrained('berkas')->nullOnDelete();
            $table->string('status', 10)->default('menunggu')->comment('menunggu|disetujui|ditolak');
            $table->text('tanggapan')->nullable()->comment('saran/catatan dosen');
            $table->timestamp('diputuskan_at')->nullable();
            $table->timestamps();
            $table->index(['skripsi_id', 'fase', 'status']);
            $table->index(['dosen_id', 'status']);
        });

        Schema::create('permohonan_acc', function (Blueprint $table) {
            $table->id();
            $table->uuid('kode')->unique()->comment('kode verifikasi pada QR');
            $table->foreignId('skripsi_id')->constrained('skripsi')->cascadeOnDelete();
            $table->string('jenis', 20)->default('acc_proposal');
            $table->foreignId('berkas_id')->nullable()->constrained('berkas')->nullOnDelete()->comment('naskah yang dimintakan ACC');
            $table->string('catatan', 500)->nullable();
            $table->string('status', 10)->default('menunggu')->comment('menunggu|disetujui|ditolak');
            $table->timestamp('selesai_at')->nullable();
            $table->timestamps();
            $table->index(['skripsi_id', 'jenis', 'status']);
        });

        Schema::create('persetujuan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('permohonan_acc_id')->constrained('permohonan_acc')->cascadeOnDelete();
            $table->string('peran', 6)->comment('pu|pp|koord');
            $table->foreignId('dosen_id')->nullable()->constrained('dosen')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete()->comment('yang memutuskan');
            $table->string('status', 10)->default('menunggu')->comment('menunggu|setuju|tolak');
            $table->string('catatan', 1000)->nullable();
            $table->timestamp('diputuskan_at')->nullable();
            $table->timestamps();
            $table->unique(['permohonan_acc_id', 'peran']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('persetujuan');
        Schema::dropIfExists('permohonan_acc');
        Schema::dropIfExists('bimbingan_log');
    }
};
