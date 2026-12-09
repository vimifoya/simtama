<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dosen', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->string('nip', 30)->nullable()->unique();
            $table->string('nidn', 20)->nullable()->unique();
            $table->string('nama');
            $table->string('gelar_depan', 30)->nullable();
            $table->string('gelar_belakang', 60)->nullable();
            $table->boolean('homebase')->default(true)->comment('true = homebase Informatika (kena kuota 50%)');
            $table->string('instansi')->nullable()->comment('untuk dosen luar homebase');
            $table->string('kbk')->nullable()->comment('Kelompok Bidang Keahlian');
            $table->string('email')->nullable();
            $table->string('phone', 20)->nullable();
            $table->boolean('aktif')->default(true);
            $table->timestamps();
            $table->index(['homebase', 'aktif']);
        });

        Schema::create('mahasiswa', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->string('nim', 20)->unique();
            $table->string('nama');
            $table->unsignedSmallInteger('angkatan');
            $table->foreignId('dosen_pa_id')->nullable()->constrained('dosen')->nullOnDelete();
            $table->unsignedSmallInteger('sks_lulus')->default(0)->comment('diisi staf dari transkrip');
            $table->decimal('ipk', 3, 2)->nullable();
            $table->string('status', 15)->default('aktif')->comment('aktif|cuti|lulus|keluar');
            $table->string('email')->nullable();
            $table->string('phone', 20)->nullable();
            $table->timestamps();
            $table->index(['status', 'angkatan']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mahasiswa');
        Schema::dropIfExists('dosen');
    }
};
