<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Cara menghubungi + masa tidak tersedia bimbingan (dilihat mahasiswa bimbingan, staf, admin, dosen).
        Schema::table('dosen', function (Blueprint $table) {
            $table->boolean('kontak_email')->default(true)->after('phone');
            $table->boolean('kontak_wa')->default(false)->after('kontak_email');
            $table->string('wa', 20)->nullable()->after('kontak_wa');
            $table->string('kontak_jam', 100)->nullable()->after('wa');
            $table->string('kontak_catatan', 255)->nullable()->after('kontak_jam');
            $table->date('cuti_dari')->nullable()->after('kontak_catatan');
            $table->date('cuti_sampai')->nullable()->after('cuti_dari');
            $table->string('cuti_ket', 150)->nullable()->after('cuti_sampai');
        });

        Schema::create('jadwal_bimbingan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('dosen_id')->constrained('dosen')->cascadeOnDelete();
            $table->unsignedTinyInteger('hari'); // ISO 1 = Senin
            $table->time('mulai');
            $table->time('selesai');
            $table->string('tempat', 150)->nullable();
            $table->string('catatan', 255)->nullable();
            $table->timestamps();
            $table->index(['dosen_id', 'hari']);
        });

        Schema::create('pengumuman_dosen', function (Blueprint $table) {
            $table->id();
            $table->foreignId('dosen_id')->constrained('dosen')->cascadeOnDelete();
            $table->string('judul', 200);
            $table->text('isi');
            $table->foreignId('lampiran_id')->nullable()->constrained('berkas')->nullOnDelete();
            $table->string('sasaran', 10); // semua | skripsi | wali | pilih
            $table->date('tayang_sampai')->nullable();
            $table->boolean('disematkan')->default(false);
            $table->foreignId('dibuat_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('pengumuman_dosen_penerima', function (Blueprint $table) {
            $table->foreignId('pengumuman_dosen_id')->constrained('pengumuman_dosen')->cascadeOnDelete();
            $table->foreignId('mahasiswa_id')->constrained('mahasiswa')->cascadeOnDelete();
            $table->primary(['pengumuman_dosen_id', 'mahasiswa_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengumuman_dosen_penerima');
        Schema::dropIfExists('pengumuman_dosen');
        Schema::dropIfExists('jadwal_bimbingan');
        Schema::table('dosen', fn (Blueprint $t) => $t->dropColumn(['kontak_email', 'kontak_wa', 'wa', 'kontak_jam', 'kontak_catatan', 'cuti_dari', 'cuti_sampai', 'cuti_ket']));
    }
};
