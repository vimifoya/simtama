<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Setiap berkas mencatat disk tempat ia disimpan, sehingga disk aktif
        // untuk unggahan baru bisa diganti tanpa memutus berkas lama.
        Schema::create('berkas', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('disk', 30);
            $table->string('path', 500);
            $table->string('nama_asli');
            $table->string('mime', 120)->nullable();
            $table->unsignedBigInteger('ukuran')->default(0)->comment('byte');
            $table->string('sha256', 64)->nullable();
            $table->nullableMorphs('pemilik');
            $table->foreignId('diunggah_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
            $table->index('disk');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('berkas');
    }
};
