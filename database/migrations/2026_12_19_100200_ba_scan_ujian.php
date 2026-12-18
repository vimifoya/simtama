<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Nilai diisi staf; keputusan dikunci staf setelah berita acara bertanda tangan basah dipindai dan diunggah. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ujian', function (Blueprint $table) {
            $table->foreignId('ba_scan_id')->nullable()->after('dikunci_at')->constrained('berkas')->nullOnDelete();
            $table->foreignId('dikunci_oleh')->nullable()->after('ba_scan_id')->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('ujian', function (Blueprint $table) {
            $table->dropConstrainedForeignId('dikunci_oleh');
            $table->dropConstrainedForeignId('ba_scan_id');
        });
    }
};
