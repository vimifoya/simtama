<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Templat pesan pembuka WA & subjek email milik dosen (kosong = templat default dari pengaturan).
        Schema::table('dosen', function (Blueprint $table) {
            $table->string('templat_wa', 500)->nullable()->after('kontak_catatan');
            $table->string('templat_email', 200)->nullable()->after('templat_wa');
        });
    }

    public function down(): void
    {
        Schema::table('dosen', fn (Blueprint $t) => $t->dropColumn(['templat_wa', 'templat_email']));
    }
};
