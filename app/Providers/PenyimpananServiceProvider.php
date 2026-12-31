<?php

namespace App\Providers;

use App\Models\AkunDrive;
use App\Services\LayananDrive;
use App\Support\KredensialPenyimpanan;
use Google\Client as GoogleClient;
use Google\Service\Drive;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\ServiceProvider;
use League\Flysystem\Filesystem;
use Masbug\Flysystem\GoogleDriveAdapter;

/**
 * Mendaftarkan driver disk "google" (Google Drive / Shared Drive).
 * Disk lain (S3-kompatibel, lokal) memakai driver bawaan Laravel.
 */
class PenyimpananServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Satu instans per request: kredensial dari pengaturan diterapkan sekali saat berkas pertama diakses.
        $this->app->scoped(KredensialPenyimpanan::class);
    }

    public function boot(): void
    {
        Storage::extend('google', function ($app, array $config) {
            // Akun Google Drive yang dihubungkan admin (disk gdrive_{id}): root = folder SIMTAMA milik akun itu.
            if (! empty($config['akun_id'])) {
                $akun = AkunDrive::findOrFail($config['akun_id']);
                abort_if(blank($akun->folder_id), 500, 'Folder SIMTAMA akun Drive belum siap.');
                $adapter = new GoogleDriveAdapter($app->make(LayananDrive::class)->layanan($akun), null, ['sharedFolderId' => $akun->folder_id]);

                return new FilesystemAdapter(new Filesystem($adapter, $config), $adapter, $config);
            }

            $client = new GoogleClient;
            $client->setApplicationName(config('app.name'));
            $client->setScopes([Drive::DRIVE]);

            if (! empty($config['serviceAccountJson'])) {
                // Disarankan: service account yang ditambahkan sebagai anggota Shared Drive.
                $client->setAuthConfig($config['serviceAccountJson']);
            } else {
                $client->setClientId($config['clientId'] ?? '');
                $client->setClientSecret($config['clientSecret'] ?? '');
                $client->refreshToken($config['refreshToken'] ?? '');
            }

            $options = [];
            if (! empty($config['sharedDriveId'])) {
                $options['teamDriveId'] = $config['sharedDriveId'];
            }

            $adapter = new GoogleDriveAdapter(new Drive($client), $config['folder'] ?? null, $options);

            return new FilesystemAdapter(new Filesystem($adapter, $config), $adapter, $config);
        });
    }
}
