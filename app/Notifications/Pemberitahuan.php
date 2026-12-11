<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;
use NotificationChannels\WebPush\WebPushChannel;
use NotificationChannels\WebPush\WebPushMessage;

/**
 * Notifikasi umum SIMTAMA: tampil di lonceng aplikasi dan dikirim ke email
 * (bila pengguna punya alamat email). Email diproses antrean database.
 */
class Pemberitahuan extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public string $judul,
        public string $pesan,
        public ?string $url = null,
        public string $ikon = 'bell',
    ) {}

    public function via(object $notifiable): array
    {
        $via = filled($notifiable->email ?? null) ? ['database', 'mail'] : ['database'];
        // Push ke perangkat yang sudah mengaktifkan notifikasi (PWA).
        if (method_exists($notifiable, 'pushSubscriptions') && $notifiable->pushSubscriptions()->exists()) {
            $via[] = WebPushChannel::class;
        }

        return $via;
    }

    /** Lonceng langsung terisi; email & push lewat antrean. */
    public function viaConnections(): array
    {
        return ['database' => 'sync'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $m = (new MailMessage)->subject($this->judul.' · SIMTAMA')->greeting('Halo, '.$notifiable->name)->line($this->pesan);

        return $this->url ? $m->action('Buka SIMTAMA', $this->url) : $m;
    }

    public function toWebPush(object $notifiable, mixed $notification = null): WebPushMessage
    {
        return (new WebPushMessage)
            ->title($this->judul)
            ->body(Str::limit($this->pesan, 160))
            ->icon(asset('img/ikon-192.png'))
            ->badge(asset('img/badge-96.png'))
            ->tag('simtama-'.md5($this->judul.$this->url))
            ->data(['url' => $this->url ?: route('notifikasi.index')])
            ->options(['TTL' => 86400, 'urgency' => 'normal']);
    }

    public function toArray(object $notifiable): array
    {
        return ['judul' => $this->judul, 'pesan' => $this->pesan, 'url' => $this->url, 'ikon' => $this->ikon];
    }
}
