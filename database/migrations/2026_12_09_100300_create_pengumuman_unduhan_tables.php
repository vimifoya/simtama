<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengumuman', function (Blueprint $table) {
            $table->id();
            $table->string('judul');
            $table->string('slug')->unique();
            $table->string('kategori', 20)->default('umum')->comment('umum|periode|jadwal|panduan');
            $table->text('isi');
            $table->boolean('disematkan')->default(false);
            $table->string('status', 10)->default('draf')->comment('draf|terbit');
            $table->timestamp('terbit_pada')->nullable();
            $table->date('tampil_sampai')->nullable();
            $table->boolean('otomatis')->default(false)->comment('dibuat sistem, mis. saat periode dibuka');
            $table->foreignId('dibuat_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['status', 'disematkan', 'terbit_pada']);
        });

        Schema::create('unduhan', function (Blueprint $table) {
            $table->id();
            $table->string('judul');
            $table->string('keterangan')->nullable();
            $table->string('kategori', 20)->default('template')->comment('panduan|template|formulir|lainnya');
            $table->foreignId('berkas_id')->constrained('berkas')->cascadeOnDelete();
            $table->boolean('utama')->default(false)->comment('tepat satu berkas utama = tombol "Unduh Panduan"');
            $table->boolean('publik')->default(true);
            $table->unsignedSmallInteger('urutan')->default(0);
            $table->unsignedInteger('jumlah_unduh')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('unduhan');
        Schema::dropIfExists('pengumuman');
    }
};
