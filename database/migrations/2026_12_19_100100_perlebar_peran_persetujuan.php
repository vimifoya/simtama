<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** `persetujuan.peran` semula 6 karakter; "kaprodi" (rekomendasi sidang) butuh 7 dan MySQL menolaknya. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('persetujuan', function (Blueprint $table) {
            $table->string('peran', 12)->comment('pu|pp|koord|kaprodi')->change();
        });
    }

    public function down(): void
    {
        // Jangan perkecil kolom: data baru dapat berisi `kaprodi` (7 karakter),
        // sehingga MySQL memotong nilai dan menggagalkan rollback. Lebar 12
        // tetap kompatibel dengan kode lama. Pada migrate:refresh tabel akan
        // dihapus oleh migration pembuat tabel setelah migration ini di-rollback.
    }
};
