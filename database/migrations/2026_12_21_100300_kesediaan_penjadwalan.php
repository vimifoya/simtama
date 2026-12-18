<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Kesediaan dosen per slot, konfirmasi per periode, papan penjadwalan (draf), riwayat perubahan jadwal. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kesediaan_dosen', function (Blueprint $table) {
            $table->id();
            $table->foreignId('dosen_id')->constrained('dosen')->cascadeOnDelete();
            $table->date('tanggal')->nullable(); // satu tanggal; null = pola rutin
            $table->string('jam', 5)->nullable(); // slot HH:MM; null = sehari penuh
            $table->unsignedTinyInteger('hari_iso')->nullable(); // pola rutin: 1 Senin … 7 Minggu
            $table->date('berlaku_dari')->nullable();
            $table->date('berlaku_sampai')->nullable();
            $table->string('catatan', 200)->nullable();
            $table->foreignId('dibuat_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['dosen_id', 'tanggal']);
        });

        Schema::create('konfirmasi_kesediaan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('dosen_id')->constrained('dosen')->cascadeOnDelete();
            $table->foreignId('periode_id')->constrained('periode')->cascadeOnDelete();
            $table->foreignId('oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['dosen_id', 'periode_id']);
        });

        Schema::create('riwayat_jadwal', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ujian_id')->constrained('ujian')->cascadeOnDelete();
            $table->string('tindakan', 20); // terbit | pindah | daring | tetap | tunda
            $table->dateTime('mulai_lama')->nullable();
            $table->string('ruang_lama')->nullable();
            $table->dateTime('mulai_baru')->nullable();
            $table->string('ruang_baru')->nullable();
            $table->string('alasan', 500)->nullable();
            $table->text('data')->nullable();
            $table->foreignId('oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::table('ujian', function (Blueprint $t) {
            $t->dateTime('draf_mulai')->nullable();
            $t->string('draf_ruang')->nullable();
            $t->string('mode', 8)->nullable(); // null = luring | daring | hibrid
            $t->timestamp('diubah_at')->nullable();
            $t->timestamp('ditunda_at')->nullable();
        });

        Schema::table('users', fn (Blueprint $t) => $t->text('preferensi')->nullable());

        // Tanggal tidak tersedia lama (pagi/siang) → kesediaan per slot.
        $slot = ['08:00', '10:00', '13:00', '15:00'];
        foreach (DB::table('dosen_tidak_tersedia')->whereDate('tanggal', '>=', now()->subDays(1)->toDateString())->get() as $r) {
            $jam = match ($r->sesi) {
                'pagi' => array_filter($slot, fn ($s) => $s < '12:00'),
                'siang' => array_filter($slot, fn ($s) => $s >= '12:00'),
                default => [null],
            };
            foreach ($jam as $j) {
                DB::table('kesediaan_dosen')->insert(['dosen_id' => $r->dosen_id, 'tanggal' => $r->tanggal, 'jam' => $j, 'catatan' => $r->keterangan, 'created_at' => now(), 'updated_at' => now()]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn('preferensi'));
        Schema::table('ujian', fn (Blueprint $t) => $t->dropColumn(['draf_mulai', 'draf_ruang', 'mode', 'diubah_at', 'ditunda_at']));
        Schema::dropIfExists('riwayat_jadwal');
        Schema::dropIfExists('konfirmasi_kesediaan');
        Schema::dropIfExists('kesediaan_dosen');
    }
};
