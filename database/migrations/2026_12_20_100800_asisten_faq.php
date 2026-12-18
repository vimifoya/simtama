<?php

use Database\Seeders\FaqAwalSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Asisten SIMTAMA: FAQ dikelola staf (+ variasi kalimat), pertanyaan yang belum terjawab dicatat.
        Schema::create('faq', function (Blueprint $table) {
            $table->id();
            $table->string('pertanyaan', 300);
            $table->text('variasi')->nullable()->comment('satu kalimat per baris');
            $table->text('jawaban');
            $table->string('rute', 100)->nullable()->comment('nama route Laravel untuk tombol tautan');
            $table->string('label_rute', 60)->nullable();
            $table->boolean('publik')->default(true);
            $table->boolean('aktif')->default(true);
            $table->unsignedInteger('dipakai')->default(0);
            $table->timestamps();
        });

        Schema::create('tanya_tak_terjawab', function (Blueprint $table) {
            $table->id();
            $table->string('pertanyaan', 300);
            $table->string('kunci', 300)->unique()->comment('kata dasar, untuk menggabungkan pertanyaan yang sama');
            $table->unsignedInteger('jumlah')->default(1);
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('terakhir_at');
            $table->timestamps();
        });

        (new FaqAwalSeeder)->run();
    }

    public function down(): void
    {
        Schema::dropIfExists('tanya_tak_terjawab');
        Schema::dropIfExists('faq');
    }
};
