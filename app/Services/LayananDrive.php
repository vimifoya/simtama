<?php

namespace App\Services;

use App\Models\AkunDrive;
use App\Models\Berkas;
use App\Models\Cadangan;
use App\Models\LogSistem;
use App\Models\User;
use App\Notifications\Pemberitahuan;
use App\Support\KlienGoogle;
use Google\Client as GoogleClient;
use Google\Service\Drive;
use Google\Service\Drive\DriveFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Banyak akun Google Drive (Gmail pribadi) yang diisi bergiliran.
 *
 * Tiap akun = disk "gdrive_{id}" (driver "google" dengan `akun_id`), root = folder SIMTAMA milik akun itu.
 * Unggahan baru masuk ke akun teratas (urutan) yang masih ikut giliran, tidak bermasalah, dan belum mencapai
 * ambang `drive.ambang`. Berkas lama selalu dibaca dari akun asalnya (kolom `berkas.disk`).
 * Scope OAuth hanya drive.file: aplikasi hanya melihat berkas yang dibuatnya sendiri.
 */
class LayananDrive
{
    public const FOLDER = 'SIMTAMA';

    protected static bool $terdaftar = false;

    /** Daftarkan konfigurasi disk semua akun (sekali per request). Konfigurasi yang sudah ada (mis. dari tes) tidak ditimpa. */
    public static function daftarkanDisk(bool $ulang = false): void
    {
        if (static::$terdaftar && ! $ulang) {
            return;
        }
        static::$terdaftar = true;
        try {
            if (! Schema::hasTable('akun_drive')) {
                return;
            }
            foreach (AkunDrive::query()->pluck('id') as $id) {
                $disk = AkunDrive::AWALAN.$id;
                if (! config("filesystems.disks.$disk")) {
                    config(["filesystems.disks.$disk" => ['driver' => 'google', 'akun_id' => $id, 'throw' => true, 'report' => false]]);
                }
            }
        } catch (\Throwable) {
            // basis data belum siap (instalasi awal)
        }
    }

    /** Client Google untuk satu akun, dengan token akses disimpan di cache (±55 menit). */
    public function client(AkunDrive $akun): GoogleClient
    {
        $k = KlienGoogle::ambil();
        $client = new GoogleClient;
        $client->setApplicationName(config('app.name'));
        $client->setClientId((string) $k['client_id']);
        $client->setClientSecret((string) $k['client_secret']);
        $client->setScopes([Drive::DRIVE_FILE]);
        $client->setAccessType('offline');

        $kunci = 'drive.token.'.$akun->id;
        $token = Cache::get($kunci);
        if (is_array($token) && ! empty($token['access_token'])) {
            $client->setAccessToken($token);
            if (! $client->isAccessTokenExpired()) {
                return $client;
            }
        }

        $baru = $client->fetchAccessTokenWithRefreshToken($akun->refresh_token);
        if (! empty($baru['error'])) {
            $pesan = $baru['error'] === 'invalid_grant'
                ? 'Izin akses akun ini dicabut atau kedaluwarsa. Hubungkan ulang akun ini.'
                : 'Google menolak: '.($baru['error_description'] ?? $baru['error']);
            $this->tandaiGalat($akun, $pesan);
            throw new \RuntimeException($pesan);
        }
        $baru['created'] = $baru['created'] ?? time();
        Cache::put($kunci, $baru, now()->addSeconds(max(60, (int) ($baru['expires_in'] ?? 3600) - 300)));
        $client->setAccessToken($baru);

        return $client;
    }

    public function layanan(AkunDrive $akun): Drive
    {
        return new Drive($this->client($akun));
    }

    /** Akun untuk unggahan berikutnya, atau null bila semua penuh/bermasalah/tidak ada. */
    public function akunUnggah(int $ukuran = 0): ?AkunDrive
    {
        if (! KlienGoogle::ada()) {
            return null;
        }

        return AkunDrive::query()->where('giliran', true)->whereNull('galat')->whereNotNull('folder_id')
            ->orderBy('urutan')->orderBy('id')->get()
            ->first(fn (AkunDrive $a) => ! $a->penuh($ukuran));
    }

    /** Disk tujuan unggahan Drive saat ini. */
    public function diskUnggah(int $ukuran = 0): ?string
    {
        return $this->akunUnggah($ukuran)?->disk();
    }

    public function catatPakai(string $disk, int $ukuran): void
    {
        if ($akun = AkunDrive::dariDisk($disk)) {
            $akun->increment('kuota_pakai', $ukuran);
            $lewat = $akun->fresh()->penuh();
            if ($lewat && ! Cache::has('drive.penuh.'.$akun->id)) {
                Cache::put('drive.penuh.'.$akun->id, true, now()->addDay());
                $lanjut = $this->akunUnggah();
                LogSistem::catat('penyimpanan', 'drive_penuh', 'Akun Drive '.$akun->email.' mencapai ambang; unggahan pindah ke '.($lanjut?->email ?? 'disk lokal (tidak ada akun tersisa)'));
                if (! $lanjut) {
                    $this->kabariAdmin('Semua akun Google Drive penuh', 'Unggahan baru sementara disimpan di server. Hubungkan akun Google lain di Pengaturan → Penyimpanan.');
                }
            }
        }
    }

    /** Ambil kuota terbaru dari Google. */
    public function cekKuota(AkunDrive $akun): AkunDrive
    {
        $about = $this->layanan($akun)->about->get(['fields' => 'storageQuota,user']);
        $q = $about->getStorageQuota();
        $akun->update([
            'kuota_batas' => $q?->getLimit() ? (int) $q->getLimit() : null,
            'kuota_pakai' => (int) ($q?->getUsage() ?? 0),
            'kuota_dicek_at' => now(),
            'nama' => $about->getUser()?->getDisplayName() ?: $akun->nama,
            'galat' => null,
        ]);

        return $akun;
    }

    public function cekSemuaKuota(): void
    {
        if (! KlienGoogle::ada()) {
            return;
        }
        foreach (AkunDrive::all() as $akun) {
            try {
                $this->cekKuota($akun);
            } catch (\Throwable $e) {
                report($e);
            }
        }
    }

    /** Cari atau buat folder SIMTAMA di akun itu, simpan ID-nya sebagai root disk. */
    public function siapkanFolder(AkunDrive $akun): string
    {
        $drive = $this->layanan($akun);
        $q = "name = '".self::FOLDER."' and mimeType = 'application/vnd.google-apps.folder' and 'root' in parents and trashed = false";
        $ada = $drive->files->listFiles(['q' => $q, 'fields' => 'files(id)', 'pageSize' => 1])->getFiles();
        if ($ada) {
            $id = $ada[0]->getId();
        } else {
            $folder = new DriveFile(['name' => self::FOLDER, 'mimeType' => 'application/vnd.google-apps.folder']);
            $id = $drive->files->create($folder, ['fields' => 'id'])->getId();
        }
        $akun->update(['folder_id' => $id]);

        return $id;
    }

    /** Simpan akun hasil "Hubungkan akun Google" (akun lama dengan email sama diperbarui tokennya). */
    public function hubungkan(string $email, ?string $nama, string $refreshToken): AkunDrive
    {
        $email = Str::lower($email);
        $akun = AkunDrive::query()->firstOrNew(['email' => $email]);
        $baru = ! $akun->exists;
        $akun->fill([
            'nama' => $nama,
            'refresh_token' => $refreshToken,
            'galat' => null,
            'urutan' => $akun->exists ? $akun->urutan : ((int) AkunDrive::max('urutan') + 1),
        ])->save();
        Cache::forget('drive.token.'.$akun->id);
        static::daftarkanDisk(true);

        $this->siapkanFolder($akun);
        $this->cekKuota($akun);
        $hasil = $this->uji($akun);

        LogSistem::catat('penyimpanan', $baru ? 'drive_hubung' : 'drive_hubung_ulang', ($baru ? 'Menghubungkan' : 'Menghubungkan ulang').' akun Google Drive '.$email, data: ['uji' => $hasil['ok']]);

        return $akun->fresh();
    }

    /** Uji tulis-baca-hapus di akun ini. */
    public function uji(AkunDrive $akun): array
    {
        static::daftarkanDisk();
        try {
            $fs = Storage::disk($akun->disk());
            $path = '_uji/'.Str::random(10).'.txt';
            $fs->put($path, 'SIMTAMA '.now());
            $ok = $fs->exists($path);
            $fs->delete($path);
            $akun->update($ok ? ['diuji_at' => now(), 'galat' => null] : ['diuji_at' => null]);

            return ['ok' => $ok, 'pesan' => $ok ? 'Berhasil menyimpan dan menghapus berkas uji.' : 'Berkas uji tidak ditemukan setelah disimpan.'];
        } catch (\Throwable $e) {
            $pesan = Str::limit($e->getMessage(), 250);
            $this->tandaiGalat($akun, $pesan);

            return ['ok' => false, 'pesan' => $pesan];
        }
    }

    /** Akun yang masih menyimpan berkas/cadangan tidak bisa diputus (berkasnya tidak akan terbaca lagi). */
    public function bisaDiputus(AkunDrive $akun): bool
    {
        return $akun->jumlahBerkas() === 0
            && ! Cadangan::query()->where('disk', $akun->disk())->where('status', 'ok')->exists();
    }

    public function putuskan(AkunDrive $akun): void
    {
        abort_unless($this->bisaDiputus($akun), 422);
        try {
            $this->client($akun)->revokeToken($akun->refresh_token);
        } catch (\Throwable) {
            // token mungkin sudah dicabut dari sisi Google
        }
        Cache::forget('drive.token.'.$akun->id);
        LogSistem::catat('penyimpanan', 'drive_putus', 'Memutus akun Google Drive '.$akun->email);
        $akun->delete();
    }

    protected function tandaiGalat(AkunDrive $akun, string $pesan): void
    {
        if ($akun->galat !== $pesan) {
            $akun->update(['galat' => $pesan]);
            LogSistem::catat('penyimpanan', 'drive_galat', 'Akun Google Drive '.$akun->email.' bermasalah: '.$pesan);
            $this->kabariAdmin('Akun Google Drive bermasalah', $akun->email.': '.$pesan);
        }
    }

    public function kabariAdmin(string $judul, string $pesan): void
    {
        try {
            $admin = User::role('admin')->where('is_active', true)->get();
            Notification::send($admin, new Pemberitahuan($judul, $pesan, route('pengaturan.penyimpanan'), 'cloud'));
        } catch (\Throwable $e) {
            report($e);
        }
    }

    /** Ringkasan untuk halaman: total kapasitas & pemakaian semua akun. */
    public function ringkasan(): array
    {
        $akun = AkunDrive::query()->orderBy('urutan')->orderBy('id')->get();
        $aktif = $this->akunUnggah();

        return [
            'akun' => $akun,
            'aktif_id' => $aktif?->id,
            'batas' => (int) $akun->sum('kuota_batas'),
            'pakai' => (int) $akun->sum('kuota_pakai'),
            'berkas' => Berkas::query()->where('disk', 'like', AkunDrive::AWALAN.'%')->selectRaw('disk, count(*) as n')->groupBy('disk')->pluck('n', 'disk')->all(),
        ];
    }
}
