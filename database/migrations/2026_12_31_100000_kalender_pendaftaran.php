<?php

use App\Models\LogSistem;
use App\Services\LayananPeriode;
use Database\Seeders\FaqAwalSeeder;
use Database\Seeders\PanduanAwalSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Kalender pendaftaran yang diisi admin/staf: beberapa periode per bulan, tanggal bebas, jenis seminar per periode. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('periode', function (Blueprint $t) {
            $t->index(['jenis', 'buka']);
            $t->dropUnique(['jenis', 'tahun', 'bulan']);
        });
        Schema::table('periode', function (Blueprint $t) {
            $t->string('nama', 100)->nullable();
            $t->string('untuk', 100)->nullable(); // JSON daftar sempro|semhas|sidang; null = semua
            $t->string('sumber', 10)->default('otomatis')->comment('otomatis|manual|arsip');
            $t->date('pelaksanaan_dari')->nullable();
            $t->date('pelaksanaan_sampai')->nullable();
            $t->string('catatan', 255)->nullable();
        });

        // Teks bawaan panduan & FAQ (yang belum pernah diubah staf) mengikuti aturan alur dan kalender yang diatur admin.
        LogSistem::tanpa(function () {
            (new FaqAwalSeeder)->tambahBaru();
            (new PanduanAwalSeeder)->run();
        });

        // Isi awal kalender sesuai pola lama supaya pendaftaran tidak terputus; staf tinggal mengubah tanggalnya.
        if (! app()->runningUnitTests()) {
            LogSistem::tanpa(fn () => app(LayananPeriode::class)->isiOtomatis(today(), 13, LayananPeriode::polaBawaan()));
        }
    }

    public function down(): void
    {
        Schema::table('periode', function (Blueprint $t) {
            $t->dropColumn(['nama', 'untuk', 'sumber', 'pelaksanaan_dari', 'pelaksanaan_sampai', 'catatan']);
        });
    }
};
