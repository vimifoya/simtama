<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Akun Google (Gmail pribadi) yang dihubungkan admin untuk menyimpan berkas; diisi bergiliran.
        Schema::create('akun_drive', function (Blueprint $t) {
            $t->id();
            $t->string('email')->unique();
            $t->string('nama')->nullable();
            $t->text('refresh_token');
            $t->string('folder_id')->nullable();
            $t->unsignedBigInteger('kuota_batas')->nullable();
            $t->unsignedBigInteger('kuota_pakai')->default(0);
            $t->timestamp('kuota_dicek_at')->nullable();
            $t->boolean('giliran')->default(true);
            $t->unsignedInteger('urutan')->default(0);
            $t->text('galat')->nullable();
            $t->timestamp('diuji_at')->nullable();
            $t->timestamps();
        });

        // Riwayat cadangan database (berkas zip lokal + salinan di Google Drive).
        Schema::create('cadangan', function (Blueprint $t) {
            $t->id();
            $t->string('nama');
            $t->unsignedBigInteger('ukuran')->default(0);
            $t->string('sha256', 64)->nullable();
            $t->string('lokal')->nullable();
            $t->string('disk')->nullable();
            $t->string('path')->nullable();
            $t->boolean('bersandi')->default(false);
            $t->string('status', 20)->default('ok');
            $t->text('pesan')->nullable();
            $t->boolean('otomatis')->default(false);
            $t->foreignId('dibuat_oleh')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cadangan');
        Schema::dropIfExists('akun_drive');
    }
};
