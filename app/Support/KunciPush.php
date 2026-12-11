<?php

namespace App\Support;

use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Log;
use Minishlink\WebPush\VAPID;
use Throwable;

/**
 * Kunci VAPID untuk push notification. Bila .env (VAPID_PUBLIC_KEY/VAPID_PRIVATE_KEY) kosong,
 * kunci dibuat sekali dan disimpan di pengaturan `push.vapid` (kunci privat terenkripsi APP_KEY),
 * jadi tidak perlu langkah tambahan di hosting.
 */
class KunciPush
{
    protected ?array $kunci = null;

    public function __construct(protected Pengaturan $pengaturan) {}

    /** @return array{public_key: string, private_key: string}|null null = push tidak tersedia di server ini. */
    public function kunci(): ?array
    {
        if ($this->kunci !== null) {
            return $this->kunci ?: null;
        }
        if (config('webpush.vapid.public_key') && config('webpush.vapid.private_key')) {
            return $this->kunci = ['public_key' => config('webpush.vapid.public_key'), 'private_key' => config('webpush.vapid.private_key')];
        }
        try {
            $simpan = $this->pengaturan->get('push.vapid');
            if (is_array($simpan) && isset($simpan['public_key'], $simpan['private_key'])) {
                return $this->kunci = ['public_key' => $simpan['public_key'], 'private_key' => Crypt::decryptString($simpan['private_key'])];
            }
            $baru = VAPID::createVapidKeys();
            $this->pengaturan->set(['push.vapid' => ['public_key' => $baru['publicKey'], 'private_key' => Crypt::encryptString($baru['privateKey'])]]);

            return $this->kunci = ['public_key' => $baru['publicKey'], 'private_key' => $baru['privateKey']];
        } catch (Throwable $e) {
            Log::warning('Push notification tidak tersedia: '.$e->getMessage());
            $this->kunci = [];

            return null;
        }
    }

    public function publik(): ?string
    {
        return $this->kunci()['public_key'] ?? null;
    }

    /** Pasang kunci ke config sebelum WebPushChannel dibuat. */
    public function terapkan(): void
    {
        if ($k = $this->kunci()) {
            config([
                'webpush.vapid.public_key' => $k['public_key'],
                'webpush.vapid.private_key' => $k['private_key'],
                'webpush.vapid.subject' => config('webpush.vapid.subject') ?: 'mailto:'.(pengaturan('prodi.email') ?: config('mail.from.address') ?: 'admin@localhost'),
            ]);
        }
    }
}
