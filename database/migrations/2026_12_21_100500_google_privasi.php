<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->string('google_id', 64)->nullable()->unique(); // "sub" akun Google yang terhubung
            $t->string('google_email')->nullable();
            $t->timestamp('privasi_setuju_at')->nullable();
            $t->string('privasi_versi', 20)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->dropUnique(['google_id']);
            $t->dropColumn(['google_id', 'google_email', 'privasi_setuju_at', 'privasi_versi']);
        });
    }
};
