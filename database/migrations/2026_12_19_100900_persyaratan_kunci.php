<?php

use Database\Seeders\PersyaratanAwalSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        // Syarat dengan kunci yang sama memakai satu berkas: sekali valid, dipakai lagi di tahap berikutnya.
        Schema::table('persyaratan', function (Blueprint $table) {
            $table->string('kunci', 100)->nullable()->after('kondisi')->index();
        });
        foreach (PersyaratanAwalSeeder::SEKALI as $nama) {
            DB::table('persyaratan')->where('nama', $nama)->whereIn('untuk', ['sempro', 'semhas', 'sidang'])->update(['kunci' => Str::slug($nama)]);
        }
    }

    public function down(): void
    {
        Schema::table('persyaratan', function (Blueprint $table) {
            $table->dropIndex(['kunci']);
            $table->dropColumn('kunci');
        });
    }
};
