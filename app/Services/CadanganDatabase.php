<?php

namespace App\Services;

use App\Models\AkunDrive;
use App\Models\Cadangan;
use App\Models\LogSistem;
use App\Models\User;
use App\Support\Pengaturan;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use ZipArchive;

/**
 * Cadangan database tanpa mysqldump (PHP murni, jalan di hosting biasa): SQL → zip (AES-256 bila sandi diisi admin)
 * → storage/app/cadangan + salinan ke Google Drive (folder SIMTAMA/backup akun giliran). Disimpan `cadangan.simpan` terakhir.
 */
class CadanganDatabase
{
    public const KUNCI_SANDI = 'cadangan.sandi';

    /** Tabel yang hanya disalin strukturnya (isinya sementara). */
    public const TANPA_ISI = ['cache', 'cache_locks', 'sessions', 'jobs', 'job_batches'];

    public function folder(): string
    {
        return storage_path('app/cadangan');
    }

    public static function sandi(): ?string
    {
        $isi = app(Pengaturan::class)->get(self::KUNCI_SANDI);
        if (! is_string($isi) || $isi === '') {
            return null;
        }
        try {
            return Crypt::decryptString($isi);
        } catch (DecryptException) {
            return null;
        }
    }

    public static function aturSandi(?string $sandi): void
    {
        app(Pengaturan::class)->set([self::KUNCI_SANDI => filled($sandi) ? Crypt::encryptString($sandi) : null]);
    }

    /** Dipanggil scheduler tiap hari pada jam pengaturan. */
    public function otomatis(): ?Cadangan
    {
        return pengaturan('cadangan.aktif') ? $this->buat(true) : null;
    }

    public function buat(bool $otomatis = false, ?User $oleh = null): Cadangan
    {
        @mkdir($this->folder(), 0775, true);
        $nama = 'simtama-'.now()->format('Ymd-His').'.zip';
        $zipPath = $this->folder().'/'.$nama;
        $sqlPath = tempnam(sys_get_temp_dir(), 'simtama-sql');
        $sandi = self::sandi();

        try {
            $this->dump($sqlPath);

            $zip = new ZipArchive;
            if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
                throw new \RuntimeException('Tidak bisa membuat berkas zip.');
            }
            $dalam = 'simtama-'.now()->format('Ymd-His').'.sql';
            $zip->addFile($sqlPath, $dalam);
            if ($sandi) {
                $zip->setPassword($sandi);
                $zip->setEncryptionName($dalam, ZipArchive::EM_AES_256);
            }
            $zip->close();

            $cadangan = Cadangan::create([
                'nama' => $nama,
                'ukuran' => filesize($zipPath),
                'sha256' => hash_file('sha256', $zipPath),
                'lokal' => 'cadangan/'.$nama,
                'bersandi' => (bool) $sandi,
                'otomatis' => $otomatis,
                'dibuat_oleh' => $oleh?->id,
                'status' => 'ok',
            ]);

            if (pengaturan('cadangan.ke_drive')) {
                $this->kirimKeDrive($cadangan, $zipPath);
            }

            LogSistem::catat('sistem', 'cadangan', 'Cadangan database '.$nama.' ('.number_format($cadangan->ukuran / 1048576, 1, ',', '.').' MB)'.($cadangan->disk ? ' disalin ke Google Drive' : ''), pelaku: $oleh);
            $this->pangkas();

            return $cadangan;
        } catch (\Throwable $e) {
            report($e);
            @unlink($zipPath);
            $cadangan = Cadangan::create([
                'nama' => $nama, 'status' => 'gagal', 'pesan' => Str::limit($e->getMessage(), 500),
                'otomatis' => $otomatis, 'dibuat_oleh' => $oleh?->id,
            ]);
            LogSistem::catat('sistem', 'cadangan_gagal', 'Cadangan database gagal: '.Str::limit($e->getMessage(), 200), pelaku: $oleh);
            app(LayananDrive::class)->kabariAdmin('Cadangan database gagal', Str::limit($e->getMessage(), 200));

            return $cadangan;
        } finally {
            @unlink($sqlPath);
        }
    }

    protected function kirimKeDrive(Cadangan $cadangan, string $zipPath): void
    {
        $drive = app(LayananDrive::class);
        $akun = $drive->akunUnggah($cadangan->ukuran);
        if (! $akun) {
            $cadangan->update(['pesan' => 'Hanya tersimpan di server (belum ada akun Google Drive yang siap).']);

            return;
        }
        try {
            LayananDrive::daftarkanDisk();
            $path = 'backup/'.$cadangan->nama;
            $h = fopen($zipPath, 'r');
            Storage::disk($akun->disk())->writeStream($path, $h);
            is_resource($h) && fclose($h);
            $drive->catatPakai($akun->disk(), $cadangan->ukuran);
            $cadangan->update(['disk' => $akun->disk(), 'path' => $path]);
        } catch (\Throwable $e) {
            report($e);
            $cadangan->update(['pesan' => 'Tersimpan di server, gagal disalin ke Google Drive: '.Str::limit($e->getMessage(), 200)]);
        }
    }

    /** Hapus cadangan lama di luar jumlah yang disimpan (server + Drive). */
    public function pangkas(): void
    {
        $simpan = max(1, (int) pengaturan('cadangan.simpan'));
        $lama = Cadangan::query()->where('status', 'ok')->latest('id')->skip($simpan)->take(1000)->get();
        foreach ($lama as $c) {
            $this->hapus($c);
        }
        Cadangan::query()->where('status', 'gagal')->where('created_at', '<', now()->subDays(60))->delete();
    }

    public function hapus(Cadangan $c): void
    {
        if ($c->lokal) {
            @unlink(storage_path('app/'.$c->lokal));
        }
        if ($c->disk && $c->path) {
            try {
                LayananDrive::daftarkanDisk();
                Storage::disk($c->disk)->delete($c->path);
                if ($akun = AkunDrive::dariDisk($c->disk)) {
                    $akun->update(['kuota_pakai' => max(0, $akun->kuota_pakai - $c->ukuran)]);
                }
            } catch (\Throwable $e) {
                report($e);
            }
        }
        $c->delete();
    }

    /** Isi zip untuk diunduh admin: dari server, atau dari Drive bila salinan server sudah tidak ada. */
    public function aliran(Cadangan $c)
    {
        $lokal = $c->lokal ? storage_path('app/'.$c->lokal) : null;
        if ($lokal && is_file($lokal)) {
            return fopen($lokal, 'r');
        }
        abort_unless($c->disk && $c->path, 404);
        LayananDrive::daftarkanDisk();

        return Storage::disk($c->disk)->readStream($c->path);
    }

    /** Tulis seluruh basis data sebagai SQL (MySQL/MariaDB atau SQLite). */
    public function dump(string $tujuan): void
    {
        $db = DB::connection();
        $pdo = $db->getPdo();
        $driver = $db->getDriverName();
        $f = fopen($tujuan, 'w');
        fwrite($f, '-- Cadangan SIMTAMA '.now()->toDateTimeString().' ('.$driver.")\n");

        if ($driver === 'sqlite') {
            $tabel = collect($db->select("select name, sql from sqlite_master where type = 'table' and name not like 'sqlite_%' order by name"));
            fwrite($f, "PRAGMA foreign_keys=OFF;\nBEGIN TRANSACTION;\n");
            foreach ($tabel as $t) {
                fwrite($f, "\nDROP TABLE IF EXISTS \"{$t->name}\";\n{$t->sql};\n");
                $this->isi($f, $pdo, $t->name, '"');
            }
            foreach ($db->select("select sql from sqlite_master where type = 'index' and sql is not null") as $i) {
                fwrite($f, $i->sql.";\n");
            }
            fwrite($f, "COMMIT;\nPRAGMA foreign_keys=ON;\n");
        } else {
            fwrite($f, "SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\n");
            $tabel = array_map(fn ($r) => array_values((array) $r)[0], $db->select("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'"));
            foreach ($tabel as $nama) {
                $buat = array_values((array) $db->selectOne("SHOW CREATE TABLE `$nama`"))[1];
                fwrite($f, "\nDROP TABLE IF EXISTS `$nama`;\n$buat;\n");
                $this->isi($f, $pdo, $nama, '`');
            }
            fwrite($f, "SET FOREIGN_KEY_CHECKS=1;\n");
        }
        fclose($f);
    }

    protected function isi($f, \PDO $pdo, string $tabel, string $q): void
    {
        if (in_array($tabel, self::TANPA_ISI, true)) {
            return;
        }
        $stmt = $pdo->query("SELECT * FROM {$q}{$tabel}{$q}");
        $stmt->setFetchMode(\PDO::FETCH_ASSOC);
        $baris = [];
        $kolom = null;
        foreach ($stmt as $r) {
            $kolom ??= implode(',', array_map(fn ($k) => $q.$k.$q, array_keys($r)));
            $baris[] = '('.implode(',', array_map(fn ($v) => $v === null ? 'NULL' : (is_int($v) || is_float($v) ? $v : $pdo->quote((string) $v)), $r)).')';
            if (count($baris) >= 200) {
                fwrite($f, "INSERT INTO {$q}{$tabel}{$q} ($kolom) VALUES\n".implode(",\n", $baris).";\n");
                $baris = [];
            }
        }
        if ($baris) {
            fwrite($f, "INSERT INTO {$q}{$tabel}{$q} ($kolom) VALUES\n".implode(",\n", $baris).";\n");
        }
    }

    /** Cadangan berhasil terakhir. */
    public static function terakhir(): ?Cadangan
    {
        return Cadangan::query()->where('status', 'ok')->latest('id')->first();
    }
}
