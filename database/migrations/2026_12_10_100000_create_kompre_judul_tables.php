<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Fase 2: periode, pendaftaran Kompre, pengajuan judul, skripsi, pembimbing,
 * dan notifikasi in-app.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('dosen', function (Blueprint $table) {
            $table->string('jabatan', 10)->nullable()->after('kbk')->comment('aa|lektor|lk|gb — syarat PU/PP');
            $table->string('pendidikan', 5)->nullable()->after('jabatan')->comment('s2|s3');
        });

        // Satu baris per jenis per bulan. Dibuat otomatis saat pertama dibutuhkan.
        Schema::create('periode', function (Blueprint $table) {
            $table->id();
            $table->string('jenis', 10)->comment('kompre|sempro|semhas|sidang');
            $table->unsignedSmallInteger('tahun');
            $table->unsignedTinyInteger('bulan');
            $table->date('buka');
            $table->date('tutup');
            $table->timestamps();
            $table->unique(['jenis', 'tahun', 'bulan']);
        });

        Schema::create('kompre_pendaftaran', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mahasiswa_id')->constrained('mahasiswa')->cascadeOnDelete();
            $table->foreignId('periode_id')->constrained('periode');
            $table->string('kbk');
            $table->string('tema', 255);
            $table->text('fokus')->nullable();
            $table->foreignId('transkrip_id')->nullable()->constrained('berkas')->nullOnDelete();
            $table->boolean('pernyataan_tanpa_de')->default(false);
            $table->unsignedSmallInteger('sks_saat_daftar')->default(0);
            $table->decimal('ipk_saat_daftar', 3, 2)->nullable();
            $table->string('status', 20)->default('diajukan')->index();
            // Persetujuan Dosen PA
            $table->foreignId('pa_id')->nullable()->constrained('dosen')->nullOnDelete();
            $table->timestamp('pa_at')->nullable();
            $table->string('catatan', 500)->nullable()->comment('catatan perbaikan terakhir (PA/staf)');
            $table->foreignId('diverifikasi_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('diverifikasi_at')->nullable();
            // Penjadwalan & penguji Klaster 2 (KBK)
            $table->foreignId('penguji_id')->nullable()->constrained('dosen')->nullOnDelete();
            $table->dateTime('jadwal')->nullable();
            $table->string('ruang', 100)->nullable();
            // Nilai: akhir = 50% K1 + 50% K2
            $table->decimal('nilai_klaster1', 5, 2)->nullable();
            $table->decimal('nilai_klaster2', 5, 2)->nullable();
            $table->decimal('nilai_akhir', 5, 2)->nullable();
            $table->foreignId('dinilai_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('dinilai_at')->nullable();
            $table->boolean('data_lama')->default(false)->comment('dicatat staf dari arsip sebelum SIMTAMA');
            $table->timestamps();
            $table->unique(['mahasiswa_id', 'periode_id']);
        });

        Schema::create('skripsi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mahasiswa_id')->constrained('mahasiswa')->cascadeOnDelete();
            $table->string('judul', 500);
            $table->text('ringkasan')->nullable();
            $table->string('kbk');
            $table->string('jalur', 10)->default('reguler')->comment('reguler|publikasi');
            $table->string('tahap', 30)->default('proposal');
            $table->boolean('aktif')->default(true);
            $table->foreignId('skripsi_asal_id')->nullable()->constrained('skripsi')->nullOnDelete()->comment('ganti judul');
            $table->date('tgl_mulai')->nullable();
            $table->timestamps();
            $table->index(['aktif', 'tahap']);
        });

        Schema::create('pengajuan_judul', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mahasiswa_id')->constrained('mahasiswa')->cascadeOnDelete();
            $table->foreignId('skripsi_id')->nullable()->constrained('skripsi')->nullOnDelete();
            $table->string('jenis', 10)->default('baru')->comment('baru|ganti');
            $table->string('judul', 500);
            $table->text('ringkasan');
            $table->string('kbk');
            $table->string('jalur', 10)->default('reguler');
            $table->foreignId('usul_pu_id')->nullable()->constrained('dosen')->nullOnDelete();
            $table->foreignId('usul_pp_id')->nullable()->constrained('dosen')->nullOnDelete();
            $table->string('alasan_usulan', 500)->nullable();
            $table->foreignId('proposal_id')->nullable()->constrained('berkas')->nullOnDelete();
            $table->string('status', 15)->default('diajukan')->index()->comment('diajukan|revisi|ditolak|disetujui');
            $table->string('catatan', 1000)->nullable();
            $table->foreignId('diputuskan_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('diputuskan_at')->nullable();
            $table->timestamps();
        });

        Schema::create('pembimbing', function (Blueprint $table) {
            $table->id();
            $table->foreignId('skripsi_id')->constrained('skripsi')->cascadeOnDelete();
            $table->foreignId('dosen_id')->constrained('dosen');
            $table->string('peran', 2)->comment('pu|pp');
            $table->boolean('aktif')->default(true);
            $table->foreignId('ditetapkan_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('berakhir_at')->nullable();
            $table->string('alasan_ganti', 255)->nullable();
            $table->timestamps();
            $table->index(['dosen_id', 'aktif']);
            $table->index(['skripsi_id', 'peran', 'aktif']);
        });

        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->morphs('notifiable');
            $table->text('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notifications');
        Schema::dropIfExists('pembimbing');
        Schema::dropIfExists('pengajuan_judul');
        Schema::dropIfExists('skripsi');
        Schema::dropIfExists('kompre_pendaftaran');
        Schema::dropIfExists('periode');
        Schema::table('dosen', fn (Blueprint $t) => $t->dropColumn(['jabatan', 'pendidikan']));
    }
};
