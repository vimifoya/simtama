<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Nilai & keputusan revisi yang diisi staf atas nama dosen (mis. dosen luar prodi tanpa akun), dengan bukti scan. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ujian_dosen', function (Blueprint $table) {
            $table->foreignId('dinilai_oleh')->nullable()->after('dinilai_at')->constrained('users')->nullOnDelete();
            $table->foreignId('bukti_nilai_id')->nullable()->after('dinilai_oleh')->constrained('berkas')->nullOnDelete();
            $table->foreignId('revisi_oleh')->nullable()->after('revisi_at')->constrained('users')->nullOnDelete();
            $table->foreignId('bukti_revisi_id')->nullable()->after('revisi_oleh')->constrained('berkas')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('ujian_dosen', function (Blueprint $table) {
            foreach (['dinilai_oleh', 'bukti_nilai_id', 'revisi_oleh', 'bukti_revisi_id'] as $kolom) {
                $table->dropConstrainedForeignId($kolom);
            }
        });
    }
};
