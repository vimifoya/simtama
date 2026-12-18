<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Syarat berkas per jenis ujian & jalur, bisa diatur prodi.
        Schema::create('persyaratan', function (Blueprint $table) {
            $table->id();
            $table->string('untuk', 10)->index(); // sempro | semhas | sidang
            $table->string('jalur', 10)->nullable(); // null = semua jalur
            $table->string('nama');
            $table->text('keterangan')->nullable();
            $table->boolean('wajib')->default(true);
            $table->boolean('ttd_basah')->default(false);
            $table->string('tipe', 60)->default('pdf'); // ekstensi dipisah koma
            $table->unsignedInteger('maks_mb')->nullable();
            $table->foreignId('template_id')->nullable()->constrained('berkas')->nullOnDelete();
            $table->unsignedSmallInteger('urutan')->default(0);
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });

        Schema::create('ujian', function (Blueprint $table) {
            $table->id();
            $table->uuid('kode')->unique();
            $table->foreignId('skripsi_id')->constrained('skripsi')->cascadeOnDelete();
            $table->string('jenis', 10); // sempro | semhas | sidang
            $table->string('jalur', 10);
            $table->unsignedSmallInteger('percobaan_ke')->default(1);
            $table->foreignId('periode_id')->constrained('periode');
            $table->string('status', 20)->index();
            $table->string('judul');
            $table->unsignedSmallInteger('sks_saat_daftar')->nullable();
            $table->dateTime('jadwal_mulai')->nullable();
            $table->dateTime('jadwal_selesai')->nullable();
            $table->string('ruang')->nullable();
            $table->string('tautan_daring')->nullable();
            $table->timestamp('naskah_diserahkan_at')->nullable();
            $table->string('hasil', 10)->nullable(); // minor | major | ulang
            $table->decimal('nilai', 5, 2)->nullable();
            $table->date('batas_revisi')->nullable();
            $table->text('catatan')->nullable();
            $table->foreignId('diverifikasi_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('diverifikasi_at')->nullable();
            $table->timestamp('dikunci_at')->nullable();
            $table->timestamp('revisi_selesai_at')->nullable();
            $table->timestamps();
            $table->index(['skripsi_id', 'jenis']);
        });

        Schema::create('ujian_dosen', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ujian_id')->constrained('ujian')->cascadeOnDelete();
            $table->foreignId('dosen_id')->constrained('dosen');
            $table->string('peran', 10); // pu | pp | ketua | anggota
            $table->foreignId('ditetapkan_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->string('kehadiran', 10)->nullable(); // luring | daring | tidak
            $table->timestamp('naskah_diterima_at')->nullable();
            $table->json('skor')->nullable();
            $table->decimal('nilai', 5, 2)->nullable();
            $table->text('catatan')->nullable();
            $table->timestamp('dinilai_at')->nullable();
            $table->string('revisi_status', 12)->nullable(); // menunggu | setuju | perbaiki
            $table->text('revisi_catatan')->nullable();
            $table->timestamp('revisi_at')->nullable();
            $table->timestamps();
            $table->unique(['ujian_id', 'peran']);
            $table->unique(['ujian_id', 'dosen_id']);
        });

        Schema::create('ujian_berkas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ujian_id')->constrained('ujian')->cascadeOnDelete();
            $table->foreignId('persyaratan_id')->constrained('persyaratan');
            $table->foreignId('berkas_id')->nullable()->constrained('berkas')->nullOnDelete();
            $table->string('status', 10)->default('menunggu'); // menunggu | valid | ditolak
            $table->text('catatan')->nullable();
            $table->foreignId('diperiksa_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('diperiksa_at')->nullable();
            $table->timestamps();
            $table->unique(['ujian_id', 'persyaratan_id']);
        });

        Schema::create('kehadiran_audiens', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ujian_id')->constrained('ujian')->cascadeOnDelete();
            $table->foreignId('mahasiswa_id')->constrained('mahasiswa');
            $table->string('metode', 10)->default('manual'); // manual | qr
            $table->foreignId('dicatat_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['ujian_id', 'mahasiswa_id']);
        });

        Schema::create('revisi_ujian', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ujian_id')->constrained('ujian')->cascadeOnDelete();
            $table->unsignedSmallInteger('versi');
            $table->foreignId('berkas_id')->nullable()->constrained('berkas')->nullOnDelete();
            $table->text('catatan')->nullable();
            $table->timestamps();
            $table->unique(['ujian_id', 'versi']);
        });

        // Tanggal dosen tidak bisa hadir (dipakai staf saat menyusun jadwal).
        Schema::create('dosen_tidak_tersedia', function (Blueprint $table) {
            $table->id();
            $table->foreignId('dosen_id')->constrained('dosen')->cascadeOnDelete();
            $table->date('tanggal');
            $table->string('sesi', 6)->nullable(); // null = sehari | pagi | siang
            $table->string('keterangan')->nullable();
            $table->timestamps();
            $table->unique(['dosen_id', 'tanggal', 'sesi']);
        });
    }

    public function down(): void
    {
        foreach (['dosen_tidak_tersedia', 'revisi_ujian', 'kehadiran_audiens', 'ujian_berkas', 'ujian_dosen', 'ujian', 'persyaratan'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
