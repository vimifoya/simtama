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
        Schema::table('persetujuan', function (Blueprint $table) {
            $table->string('peran', 6)->comment('pu|pp|koord')->change();
        });
    }
};
