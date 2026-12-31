<?php

use App\Support\TeksIndonesia;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Kata dasar judul (diisi otomatis saat judul disimpan) untuk cek kemiripan & saran dosen.
        foreach (['skripsi', 'pengajuan_judul', 'tawaran_judul'] as $tabel) {
            Schema::table($tabel, fn (Blueprint $t) => $t->text('token')->nullable());
        }

        // Judul skripsi lama (sebelum SIMTAMA), diimpor staf; ikut dibandingkan saat cek kemiripan.
        Schema::create('arsip_judul', function (Blueprint $table) {
            $table->id();
            $table->string('judul', 500);
            $table->string('nama')->nullable();
            $table->string('npm', 20)->nullable();
            $table->unsignedSmallInteger('tahun')->nullable();
            $table->text('token')->nullable();
            $table->timestamps();
            $table->index('npm');
        });

        foreach (['skripsi', 'pengajuan_judul', 'tawaran_judul'] as $tabel) {
            DB::table($tabel)->select('id', 'judul')->orderBy('id')->chunk(500, function ($rows) use ($tabel) {
                foreach ($rows as $r) {
                    DB::table($tabel)->where('id', $r->id)->update(['token' => TeksIndonesia::teks($r->judul)]);
                }
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('arsip_judul');
        foreach (['skripsi', 'pengajuan_judul', 'tawaran_judul'] as $tabel) {
            Schema::table($tabel, fn (Blueprint $t) => $t->dropColumn('token'));
        }
    }
};
