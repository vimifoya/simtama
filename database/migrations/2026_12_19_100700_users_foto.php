<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Foto profil (JPEG 400×400 hasil kompresi sistem), disimpan sebagai baris `berkas`.
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('foto_id')->nullable()->after('phone')->constrained('berkas')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->dropConstrainedForeignId('foto_id'));
    }
};
