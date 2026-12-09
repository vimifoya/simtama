<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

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
        return filled($notifiable->email ?? null) ? ['database', 'mail'] : ['database'];
    }

    /** Lonceng langsung terisi; hanya email yang lewat antrean. */
    public function viaConnections(): array
    {
        return ['database' => 'sync'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $m = (new MailMessage)->subject($this->judul.' · SIMTAMA')->greeting('Halo, '.$notifiable->name)->line($this->pesan);

        return $this->url ? $m->action('Buka SIMTAMA', $this->url) : $m;
    }

    public function toArray(object $notifiable): array
    {
        return ['judul' => $this->judul, 'pesan' => $this->pesan, 'url' => $this->url, 'ikon' => $this->ikon];
    }
}
