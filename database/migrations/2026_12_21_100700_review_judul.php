<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Dosen reviewer (calon PU/PP) untuk pengajuan judul: hasil per putaran kembali ke Koordinator Skripsi. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('review_judul', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pengajuan_judul_id')->constrained('pengajuan_judul')->cascadeOnDelete();
            $table->foreignId('dosen_id')->constrained('dosen');
            $table->string('peran_calon', 2)->comment('pu|pp');
            $table->unsignedSmallInteger('putaran')->default(1);
            $table->string('keputusan', 16)->nullable()->comment('acc|revisi|tidak_bersedia');
            $table->text('catatan')->nullable();
            $table->foreignId('berkas_id')->nullable()->constrained('berkas')->nullOnDelete();
            $table->date('tenggat')->nullable();
            $table->timestamp('diputuskan_at')->nullable();
            $table->boolean('aktif')->default(true)->comment('false = diganti / ditutup');
            $table->boolean('otomatis')->default(false)->comment('penawar judul tawaran dianggap ACC');
            $table->foreignId('ditunjuk_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['dosen_id', 'aktif', 'keputusan']);
            $table->index(['pengajuan_judul_id', 'putaran']);
        });

        Schema::table('pengajuan_judul', function (Blueprint $table) {
            $table->unsignedSmallInteger('jumlah_revisi')->default(0)->after('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('review_judul');
        Schema::table('pengajuan_judul', fn (Blueprint $t) => $t->dropColumn('jumlah_revisi'));
    }
};
