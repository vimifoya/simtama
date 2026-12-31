<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Data akademik diisi mahasiswa (reguler) + transkrip, disahkan Dosen PA (atau cadangan setelah batas waktu).
        Schema::create('data_akademik', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mahasiswa_id')->constrained('mahasiswa')->cascadeOnDelete();
            $table->unsignedSmallInteger('sks_lulus');
            $table->decimal('ipk', 3, 2);
            $table->boolean('ada_de')->default(false);
            $table->foreignId('transkrip_id')->nullable()->constrained('berkas')->nullOnDelete();
            $table->string('status', 10)->default('menunggu'); // menunggu | sah | ditolak | diganti
            $table->json('isian_awal')->nullable(); // angka asli mahasiswa bila dibetulkan pengesah
            $table->string('catatan', 1000)->nullable();
            $table->foreignId('diputuskan_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->string('peran_pengesah', 30)->nullable(); // pa | koordinator-skripsi | koordinator-prodi | staf | admin
            $table->timestamp('diputuskan_at')->nullable();
            $table->timestamp('diingatkan_at')->nullable(); // cadangan sudah diberi tahu PA lewat batas
            $table->timestamps();
            $table->index(['mahasiswa_id', 'status']);
        });

        Schema::table('mahasiswa', function (Blueprint $table) {
            $table->boolean('ada_de')->nullable()->after('ipk');
        });
    }

    public function down(): void
    {
        Schema::table('mahasiswa', fn (Blueprint $t) => $t->dropColumn('ada_de'));
        Schema::dropIfExists('data_akademik');
    }
};
