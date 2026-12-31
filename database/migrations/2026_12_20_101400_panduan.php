<?php

use Database\Seeders\PanduanAwalSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Pusat Panduan (artikel per peran, dikelola staf) + tur pengenalan yang sudah dilihat tiap akun. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('panduan', function (Blueprint $table) {
            $table->id();
            $table->string('judul');
            $table->string('slug')->unique();
            $table->json('peran')->nullable()->comment('kosong = semua peran');
            $table->string('ringkasan', 300)->nullable();
            $table->text('isi');
            $table->json('halaman')->nullable()->comment('nama route tempat panduan tampil di tombol ?');
            $table->string('rute')->nullable()->comment('halaman tujuan tombol "Buka halaman"');
            $table->string('tur')->nullable()->comment('kunci App\\Support\\Tur untuk tombol Tunjukkan');
            $table->text('variasi')->nullable()->comment('kalimat pertanyaan untuk asisten, satu per baris');
            $table->json('gambar')->nullable()->comment('id berkas gambar');
            $table->unsignedInteger('urutan')->default(100);
            $table->boolean('aktif')->default(true);
            $table->unsignedInteger('dilihat')->default(0);
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->json('tur_selesai')->nullable()->after('sandi_sementara_sampai');
        });

        (new PanduanAwalSeeder)->run();
    }

    public function down(): void
    {
        Schema::dropIfExists('panduan');
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('tur_selesai'));
    }
};
