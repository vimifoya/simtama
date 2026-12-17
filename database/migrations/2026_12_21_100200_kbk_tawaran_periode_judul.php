<?php

use Database\Seeders\MkPilihanAwalSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Syarat KBK (MK pilihan per KBK, nilai MK pilihan di data akademik, pengecualian Koord. Skripsi),
 * ACC tawaran judul oleh Koordinator Skripsi, dan periode pengajuan judul.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mk_pilihan', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 20)->unique();
            $table->string('nama');
            $table->unsignedTinyInteger('sks')->default(3);
            $table->text('kbk'); // JSON: daftar KBK (satu MK bisa masuk lebih dari satu KBK)
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });

        Schema::table('data_akademik', fn (Blueprint $t) => $t->text('mk_pilihan')->nullable()); // [{id, kode, nama, nilai}]
        Schema::table('mahasiswa', fn (Blueprint $t) => $t->text('mk_pilihan')->nullable()); // salinan saat data akademik sah

        Schema::create('pengecualian_kbk', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mahasiswa_id')->constrained('mahasiswa')->cascadeOnDelete();
            $table->string('kbk');
            $table->string('alasan', 500);
            $table->foreignId('oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['mahasiswa_id', 'kbk']);
        });

        Schema::table('tawaran_judul', function (Blueprint $t) {
            $t->string('status', 12)->default('menunggu')->index(); // draf | menunggu | tayang | dikembalikan
            $t->string('catatan_acc', 1000)->nullable();
            $t->foreignId('diacc_oleh')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('diacc_at')->nullable();
            $t->timestamp('diajukan_at')->nullable();
        });
        // Tawaran yang sudah tayang dianggap sudah di-ACC.
        DB::table('tawaran_judul')->update(['status' => 'tayang']);

        Schema::table('pengajuan_judul', fn (Blueprint $t) => $t->foreignId('periode_id')->nullable()->constrained('periode')->nullOnDelete());

        (new MkPilihanAwalSeeder)->run();
    }

    public function down(): void
    {
        Schema::table('pengajuan_judul', fn (Blueprint $t) => $t->dropConstrainedForeignId('periode_id'));
        Schema::table('tawaran_judul', function (Blueprint $t) {
            $t->dropConstrainedForeignId('diacc_oleh');
            $t->dropColumn(['status', 'catatan_acc', 'diacc_at', 'diajukan_at']);
        });
        Schema::dropIfExists('pengecualian_kbk');
        Schema::table('mahasiswa', fn (Blueprint $t) => $t->dropColumn('mk_pilihan'));
        Schema::table('data_akademik', fn (Blueprint $t) => $t->dropColumn('mk_pilihan'));
        Schema::dropIfExists('mk_pilihan');
    }
};
