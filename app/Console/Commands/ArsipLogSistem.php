<?php

namespace App\Console\Commands;

use App\Models\LogSistem;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

/**
 * Salin log sistem satu tahun ke berkas JSONL terkompres (storage/app/arsip-log).
 * Baris di database tetap utuh (log tidak pernah dihapus); arsip untuk disimpan di luar server.
 */
class ArsipLogSistem extends Command
{
    protected $signature = 'simtama:arsip-log {tahun? : Tahun yang diarsipkan, bawaan tahun lalu}';

    protected $description = 'Arsipkan log sistem satu tahun ke berkas';

    public function handle(): int
    {
        $tahun = (int) ($this->argument('tahun') ?: now()->subYear()->year);
        $isi = '';
        $n = 0;
        LogSistem::query()->whereYear('created_at', $tahun)->orderBy('id')->chunk(1000, function ($baris) use (&$isi, &$n) {
            foreach ($baris as $l) {
                $isi .= json_encode($l->getAttributes() + ['sebelum' => $l->sebelum, 'sesudah' => $l->sesudah, 'data' => $l->data], JSON_UNESCAPED_UNICODE)."\n";
                $n++;
            }
        });
        if ($n === 0) {
            $this->info("Tidak ada log tahun $tahun.");

            return self::SUCCESS;
        }
        Storage::disk('local')->put("arsip-log/log-sistem-$tahun.jsonl.gz", gzencode($isi, 9));
        LogSistem::catat('sistem', 'arsip', "Arsip log sistem tahun $tahun dibuat ($n catatan)");
        $this->info("Arsip $tahun: $n catatan.");

        return self::SUCCESS;
    }
}
