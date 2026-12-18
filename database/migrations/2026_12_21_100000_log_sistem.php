<?php

use App\Models\LogSistem;
use Database\Seeders\PeranIzinSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Log sistem (khusus admin): satu tabel untuk semua kejadian, tidak bisa diubah/dihapus.
 * Tanpa foreign key agar penghapusan akun tidak ikut mengubah baris log. Teks JSON disimpan
 * sebagai text (bukan kolom json) supaya isinya tidak dinormalisasi database dan rantai hash tetap cocok.
 * Isi log_admin lama disalin ke sini.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('log_sistem', function (Blueprint $table) {
            $table->id();
            $table->timestamp('created_at')->index();
            $table->unsignedBigInteger('user_id')->nullable()->index();
            $table->string('pelaku_nama')->nullable();
            $table->string('peran', 120)->nullable();
            $table->unsignedBigInteger('penyamar_id')->nullable();
            $table->string('modul', 30)->index();
            $table->string('aksi', 40)->index();
            $table->string('subjek_type', 120)->nullable();
            $table->unsignedBigInteger('subjek_id')->nullable();
            $table->string('subjek_label')->nullable();
            $table->text('keterangan');
            $table->longText('sebelum')->nullable();
            $table->longText('sesudah')->nullable();
            $table->longText('data')->nullable();
            $table->string('ip', 45)->nullable();
            $table->string('perangkat')->nullable();
            $table->char('hash_sebelum', 64)->nullable();
            $table->char('hash', 64);
            $table->index(['subjek_type', 'subjek_id']);
        });

        (new PeranIzinSeeder)->run();

        if (! Schema::hasTable('log_admin')) {
            return;
        }
        $nama = DB::table('users')->pluck('name', 'id');
        DB::table('log_admin')->orderBy('id')->chunk(200, function ($baris) use ($nama) {
            foreach ($baris as $l) {
                $data = $l->data ? json_decode($l->data, true) : [];
                LogSistem::tulis([
                    'created_at' => $l->created_at,
                    'user_id' => $l->user_id,
                    'pelaku_nama' => $nama[$l->user_id] ?? null,
                    'peran' => 'admin',
                    'modul' => 'admin',
                    'aksi' => $l->aksi,
                    'subjek_type' => $l->subjek_type,
                    'subjek_id' => $l->subjek_id,
                    'keterangan' => $l->keterangan,
                    'sebelum' => $data['sebelum'] ?? null,
                    'sesudah' => $data['sesudah'] ?? null,
                    'data' => collect($data)->except(['sebelum', 'sesudah'])->all() ?: null,
                    'ip' => $l->ip,
                ]);
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('log_sistem');
    }
};
