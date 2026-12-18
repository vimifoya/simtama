<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Riwayat pertanyaan Asisten SIMTAMA + umpan balik 👍/👎 (untuk statistik & perbaikan FAQ). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('asisten_log', function (Blueprint $t) {
            $t->id();
            $t->string('pertanyaan', 300);
            $t->string('jenis', 20);
            $t->foreignId('faq_id')->nullable()->constrained('faq')->nullOnDelete();
            $t->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $t->tinyInteger('nilai')->nullable(); // 1 = membantu, -1 = kurang tepat
            $t->boolean('ditangani')->default(false);
            $t->timestamps();
            $t->index(['created_at', 'jenis']);
            $t->index(['nilai', 'ditangani']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('asisten_log');
    }
};
