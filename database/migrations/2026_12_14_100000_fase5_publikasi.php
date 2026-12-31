<?php

use App\Models\Persyaratan;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Fase 5 (jalur publikasi ilmiah): artikel, riwayat proses publikasi & LoA, nilai publikasi di sidang. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('artikel', function (Blueprint $table) {
            $table->id();
            $table->foreignId('skripsi_id')->constrained('skripsi')->cascadeOnDelete();
            $table->string('judul', 500);
            $table->string('venue')->comment('nama jurnal / prosiding');
            $table->string('jenis', 10)->comment('jurnal|prosiding');
            $table->string('peringkat', 12)->comment('kunci config simtama.peringkat_publikasi');
            $table->string('url', 500)->nullable();
            $table->string('status', 10)->default('disubmit')->comment('disubmit|review|revisi|diterima|terbit|ditolak');
            $table->date('tgl_submit');
            $table->date('tgl_diterima')->nullable();
            $table->foreignId('naskah_id')->nullable()->constrained('berkas')->nullOnDelete();
            $table->foreignId('loa_id')->nullable()->constrained('berkas')->nullOnDelete();
            $table->timestamps();
            $table->index(['skripsi_id', 'status']);
        });

        Schema::create('artikel_riwayat', function (Blueprint $table) {
            $table->id();
            $table->foreignId('artikel_id')->constrained('artikel')->cascadeOnDelete();
            $table->string('status', 10);
            $table->date('tanggal');
            $table->string('catatan', 1000)->nullable();
            $table->foreignId('berkas_id')->nullable()->constrained('berkas')->nullOnDelete();
            $table->timestamps();
        });

        Schema::table('ujian_dosen', function (Blueprint $table) {
            $table->decimal('nilai_artikel', 5, 2)->nullable()->after('nilai');
        });
        Schema::table('ujian', function (Blueprint $table) {
            $table->decimal('nilai_artikel', 5, 2)->nullable()->after('nilai');
        });

        // Syarat sidang khusus jalur publikasi (Panduan §2.3.2). LoA dicatat di menu Artikel, tidak diunggah ulang.
        if (Persyaratan::query()->where('untuk', 'sidang')->exists() && ! Persyaratan::query()->where('untuk', 'sidang')->where('jalur', 'publikasi')->exists()) {
            $urutan = (int) Persyaratan::query()->where('untuk', 'sidang')->max('urutan');
            foreach ([
                ['Korespondensi jurnal/prosiding', 'Dari awal pengajuan sampai tahap terakhir (email & sistem jurnal).', 'pdf,zip'],
                ['Bukti pembayaran APC / biaya publikasi', 'Bila jurnal/prosiding memungut biaya.', 'pdf,jpg,jpeg,png'],
            ] as $i => [$nama, $ket, $tipe]) {
                Persyaratan::query()->create([
                    'untuk' => 'sidang', 'jalur' => 'publikasi', 'nama' => $nama, 'keterangan' => $ket, 'tipe' => $tipe,
                    'wajib' => $i === 0, 'ttd_basah' => false, 'urutan' => $urutan + ($i + 1) * 10,
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('ujian', fn (Blueprint $t) => $t->dropColumn('nilai_artikel'));
        Schema::table('ujian_dosen', fn (Blueprint $t) => $t->dropColumn('nilai_artikel'));
        Schema::dropIfExists('artikel_riwayat');
        Schema::dropIfExists('artikel');
    }
};
