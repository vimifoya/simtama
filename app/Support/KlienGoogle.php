<?php

namespace App\Support;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;

/**
 * Client OAuth Google milik prodi (satu client untuk "Masuk dengan Google" dan penyimpanan Google Drive).
 * Diisi admin di Pengaturan → Akun & login, disimpan terenkripsi APP_KEY di `settings` (`google.oauth`);
 * bila kosong memakai GOOGLE_CLIENT_ID/SECRET dari .env.
 */
class KlienGoogle
{
    public const KUNCI = 'google.oauth';

    /** @return array{client_id: ?string, client_secret: ?string} */
    public static function ambil(): array
    {
        $isi = [];
        $sandi = app(Pengaturan::class)->get(self::KUNCI);
        if (is_string($sandi) && $sandi !== '') {
            try {
                $isi = (array) json_decode(Crypt::decryptString($sandi), true);
            } catch (DecryptException) {
                $isi = [];
            }
        }

        return [
            'client_id' => $isi['client_id'] ?? (config('services.google.client_id') ?: null),
            'client_secret' => $isi['client_secret'] ?? (config('services.google.client_secret') ?: null),
        ];
    }

    public static function ada(): bool
    {
        $k = self::ambil();

        return filled($k['client_id']) && filled($k['client_secret']);
    }

    public static function tersimpanDiSistem(): bool
    {
        return filled(app(Pengaturan::class)->get(self::KUNCI));
    }

    /** Kolom rahasia yang dikosongkan mempertahankan nilai lama. */
    public static function simpan(string $clientId, ?string $clientSecret): void
    {
        $lama = self::tersimpanDiSistem() ? self::ambil() : [];
        $baru = ['client_id' => trim($clientId), 'client_secret' => filled($clientSecret) ? trim($clientSecret) : ($lama['client_secret'] ?? null)];
        app(Pengaturan::class)->set([self::KUNCI => Crypt::encryptString(json_encode(array_filter($baru)))]);
    }

    public static function hapus(): void
    {
        app(Pengaturan::class)->set([self::KUNCI => null]);
    }

    public static function urlLogin(): string
    {
        return route('auth.google.callback');
    }

    /** Pasang ke config Socialite sebelum dipakai. */
    public static function terapkan(): void
    {
        $k = self::ambil();
        config(['services.google' => ['client_id' => $k['client_id'], 'client_secret' => $k['client_secret'], 'redirect' => self::urlLogin()]]);
    }
}
