<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Perubahan judul (Lamp. 24) dan pindah jalur: keduanya permohonan berjenjang PU & PP → Koordinator Skripsi.
 * Isi permohonan (judul lama/baru, jalur tujuan, alasan) disimpan di permohonan_acc.data.
 * Perubahan judul menutup skripsi lama (skripsi_asal_id sudah ada sejak fase 2) (aktif=false, berakhir=ganti_judul) dan membuat skripsi baru yang mengulang dari proposal.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('permohonan_acc', function (Blueprint $table) {
            $table->json('data')->nullable()->after('catatan');
        });
        Schema::table('skripsi', function (Blueprint $table) {
            $table->string('berakhir', 20)->nullable()->after('aktif')->comment('ganti_judul');
        });
    }

    public function down(): void
    {
        Schema::table('skripsi', function (Blueprint $table) {
            $table->dropColumn('berakhir');
        });
        Schema::table('permohonan_acc', function (Blueprint $table) {
            $table->dropColumn('data');
        });
    }
};
