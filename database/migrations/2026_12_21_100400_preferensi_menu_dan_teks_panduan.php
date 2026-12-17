<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Nama menu staf berubah (sidebar baru): perbarui teks panduan bawaan yang sudah tersimpan. */
    public function up(): void
    {
        if (! Schema::hasTable('panduan')) {
            return;
        }
        $ganti = [
            '**Kelola seminar**' => '**Seminar & sidang** (Layanan prodi)',
            '**Kelola Kompre**' => '**Kompre** (Layanan prodi)',
            '3. Setelah Koordinator Skripsi menetapkan penguji, atur tanggal, jam, dan ruang lalu simpan. Jadwal bentrok ditolak otomatis.' => '3. Setelah Koordinator Skripsi menetapkan penguji, buka **Penjadwalan seminar**: pilih kartu, ketuk slot hijau (atau **Susun otomatis**), lalu **Terbitkan**.',
        ];
        foreach (DB::table('panduan')->get(['id', 'isi']) as $p) {
            $baru = strtr((string) $p->isi, $ganti);
            if ($baru !== $p->isi) {
                DB::table('panduan')->where('id', $p->id)->update(['isi' => $baru]);
            }
        }
    }

    public function down(): void {}
};
