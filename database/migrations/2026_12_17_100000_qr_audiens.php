<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Kehadiran audiens lewat QR (opsional, nonaktif default): sakelar per seminar + rahasia untuk kode yang berganti. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ujian', function (Blueprint $table) {
            $table->boolean('qr_aktif')->default(false)->after('tautan_daring');
            $table->string('qr_rahasia', 64)->nullable()->after('qr_aktif');
        });
    }

    public function down(): void
    {
        Schema::table('ujian', function (Blueprint $table) {
            $table->dropColumn(['qr_aktif', 'qr_rahasia']);
        });
    }
};
