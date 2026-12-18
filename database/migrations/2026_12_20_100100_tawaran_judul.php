<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Judul tawaran dosen: dosen (memenuhi syarat PU & kuota tersedia) menawarkan judul/topik,
 * mahasiswa lulus Kompre menyatakan minat (maks 3 aktif), dosen memilih; mahasiswa terpilih
 * mengajukan judul seperti biasa dengan usulan PU = dosen penawar.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tawaran_judul', function (Blueprint $table) {
            $table->id();
            $table->foreignId('dosen_id')->constrained('dosen')->cascadeOnDelete();
            $table->string('judul', 500);
            $table->text('deskripsi');
            $table->string('kbk');
            $table->string('jalur', 10)->default('reguler');
            $table->string('syarat', 1000)->nullable();
            $table->unsignedTinyInteger('kuota')->default(1);
            $table->boolean('terbuka')->default(true)->comment('false = ditarik dosen, tidak tampil');
            $table->timestamps();
        });

        Schema::create('minat_tawaran', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tawaran_judul_id')->constrained('tawaran_judul')->cascadeOnDelete();
            $table->foreignId('mahasiswa_id')->constrained('mahasiswa')->cascadeOnDelete();
            $table->string('alasan', 500);
            $table->string('status', 10)->default('menunggu')->index(); // menunggu | dipilih | ditolak | batal
            $table->timestamp('diputuskan_at')->nullable();
            $table->timestamps();
            $table->unique(['tawaran_judul_id', 'mahasiswa_id']);
        });

        Schema::table('pengajuan_judul', function (Blueprint $table) {
            $table->foreignId('tawaran_judul_id')->nullable()->after('mahasiswa_id')->constrained('tawaran_judul')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('pengajuan_judul', fn (Blueprint $t) => $t->dropConstrainedForeignId('tawaran_judul_id'));
        Schema::dropIfExists('minat_tawaran');
        Schema::dropIfExists('tawaran_judul');
    }
};
