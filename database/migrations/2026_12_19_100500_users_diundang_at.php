<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Undangan email dikirim bertahap oleh scheduler (hosting murah membatasi email per jam).
            $table->timestamp('undangan_antri_at')->nullable()->after('last_login_at');
            $table->timestamp('diundang_at')->nullable()->after('undangan_antri_at');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['undangan_antri_at', 'diundang_at']);
        });
    }
};
