<?php

namespace App\Support;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;

/**
 * Kredensial disk cloud yang diisi admin lewat halaman Pengaturan → Penyimpanan.
 *
 * Disimpan terenkripsi (APP_KEY) di tabel `settings` dengan kunci `penyimpanan.kredensial.{disk}`.
 * Isian yang ada menimpa nilai dari .env; isian kosong tetap memakai .env sebagai cadangan.
 * Nilai rahasia tidak pernah dikirim balik ke browser.
 */
class KredensialPenyimpanan
{
    /**
     * Kolom yang bisa diisi admin per disk. `rahasia` = tidak ditampilkan ulang.
     *
     * @var array<string, array<string, array{label: string, rahasia?: bool, bantuan?: string}>>
     */
    public const KOLOM = [
        'gdrive' => [
            'serviceAccountJson' => ['label' => 'Berkas JSON service account', 'rahasia' => true],
            'sharedDriveId' => ['label' => 'ID Shared Drive', 'bantuan' => 'Bagian akhir URL Shared Drive: drive.google.com/drive/folders/<ID>'],
            'folder' => ['label' => 'Folder induk', 'bantuan' => 'Nama folder di dalam Shared Drive, mis. SIMTAMA'],
            'clientId' => ['label' => 'OAuth Client ID'],
            'clientSecret' => ['label' => 'OAuth Client Secret', 'rahasia' => true],
            'refreshToken' => ['label' => 'OAuth Refresh Token', 'rahasia' => true],
        ],
        's3' => [
            'endpoint' => ['label' => 'Endpoint', 'bantuan' => 'mis. https://<akun>.r2.cloudflarestorage.com'],
            'region' => ['label' => 'Region'],
            'bucket' => ['label' => 'Bucket'],
            'key' => ['label' => 'Access key ID'],
            'secret' => ['label' => 'Secret access key', 'rahasia' => true],
            'use_path_style_endpoint' => ['label' => 'Path-style endpoint'],
        ],
    ];

    protected bool $diterapkan = false;

    /** @var array<string, string> disk => pesan galat dekripsi */
    protected array $galat = [];

    public function __construct(protected Pengaturan $pengaturan) {}

    public static function kunci(string $disk): string
    {
        return "penyimpanan.kredensial.$disk";
    }

    /** @return array<string, mixed> */
    public function ambil(string $disk): array
    {
        $sandi = $this->pengaturan->get(self::kunci($disk));
        if (! is_string($sandi) || $sandi === '') {
            return [];
        }

        try {
            unset($this->galat[$disk]);

            return (array) json_decode(Crypt::decryptString($sandi), true);
        } catch (DecryptException) {
            $this->galat[$disk] = 'Kredensial tersimpan tidak bisa dibuka (APP_KEY server berubah?). Isi ulang kredensial disk ini.';

            return [];
        }
    }

    public function galat(string $disk): ?string
    {
        $this->ambil($disk);

        return $this->galat[$disk] ?? null;
    }

    /**
     * Simpan isian baru. Kolom rahasia yang dikosongkan mempertahankan nilai lama.
     *
     * @param  array<string, mixed>  $isian
     */
    public function simpan(string $disk, array $isian): void
    {
        $kolom = self::KOLOM[$disk] ?? abort(404);
        $lama = $this->ambil($disk);
        $baru = [];

        foreach ($kolom as $nama => $def) {
            $nilai = $isian[$nama] ?? null;
            $nilai = is_string($nilai) ? trim($nilai) : $nilai;
            if (($def['rahasia'] ?? false) && blank($nilai)) {
                $nilai = $lama[$nama] ?? null;
            }
            if (! blank($nilai)) {
                $baru[$nama] = $nilai;
            }
        }

        $this->pengaturan->set([
            self::kunci($disk) => $baru ? Crypt::encryptString(json_encode($baru)) : null,
            "penyimpanan.uji_ok.$disk" => null, // kredensial berubah → wajib uji ulang
        ]);
        $this->diterapkan = false;
        $this->terapkan();
    }

    public function hapus(string $disk): void
    {
        $this->pengaturan->set([self::kunci($disk) => null, "penyimpanan.uji_ok.$disk" => null]);
        $this->diterapkan = false;
        $this->terapkan(paksa: true);
    }

    /**
     * Ringkasan aman untuk ditampilkan: nilai biasa apa adanya, rahasia hanya "tersimpan".
     *
     * @return array{sumber: string, nilai: array<string, mixed>, tersimpan: array<string, bool>, info: ?string}
     */
    public function ringkasan(string $disk): array
    {
        $isi = $this->ambil($disk);
        $nilai = $tersimpan = [];
        foreach (self::KOLOM[$disk] ?? [] as $nama => $def) {
            if ($def['rahasia'] ?? false) {
                $tersimpan[$nama] = filled($isi[$nama] ?? null);
            } else {
                $nilai[$nama] = $isi[$nama] ?? null;
            }
        }

        $sa = $isi['serviceAccountJson'] ?? null;

        return [
            'sumber' => $isi ? 'sistem' : 'env',
            'nilai' => $nilai,
            'tersimpan' => $tersimpan,
            'info' => is_array($sa) ? ($sa['client_email'] ?? null) : null,
        ];
    }

    /** Timpa config filesystems dengan kredensial dari pengaturan (sekali per request). */
    public function terapkan(bool $paksa = false): void
    {
        if ($this->diterapkan) {
            return;
        }
        $this->diterapkan = true;

        foreach (array_keys(self::KOLOM) as $disk) {
            if (! config("filesystems.disks.$disk")) {
                continue;
            }
            try {
                $isi = $this->ambil($disk);
            } catch (\Throwable) {
                continue; // tabel settings belum ada (mis. saat migrasi pertama)
            }
            if (! $isi && ! $paksa) {
                continue;
            }
            if ($isi) {
                $env = $this->dariEnv($disk);
                config(["filesystems.disks.$disk" => array_merge($env, $isi)]);
            } else {
                config(["filesystems.disks.$disk" => $this->dariEnv($disk)]);
            }
            Storage::forgetDisk($disk);
        }
    }

    /** Konfigurasi asli dari config/filesystems.php (.env), sebelum ditimpa. */
    protected function dariEnv(string $disk): array
    {
        if (! config()->has("simtama._disk_env.$disk")) {
            config(["simtama._disk_env.$disk" => (array) config("filesystems.disks.$disk")]);
        }

        return config("simtama._disk_env.$disk");
    }
}
