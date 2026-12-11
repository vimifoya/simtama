<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Pengingat tenggat yang sudah dikirim (agar tidak terkirim dua kali).
        Schema::create('pengingat_tenggat', function (Blueprint $table) {
            $table->id();
            $table->string('kunci', 120)->unique()->comment('jenis:id:batas:hari');
            $table->foreignId('skripsi_id')->nullable()->constrained('skripsi')->cascadeOnDelete();
            $table->date('batas');
            $table->unsignedSmallInteger('hari');
            $table->timestamp('dikirim_at');
        });

        // Arsip skripsi publik.
        Schema::table('skripsi', function (Blueprint $table) {
            $table->text('abstrak')->nullable()->after('ringkasan');
            $table->boolean('arsip_publik')->default(true)->after('abstrak');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengingat_tenggat');
        Schema::table('skripsi', fn (Blueprint $table) => $table->dropColumn(['abstrak', 'arsip_publik']));
    }
};
