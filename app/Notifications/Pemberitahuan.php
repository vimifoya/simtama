<?php

namespace App\Notifications;

use App\Support\TemplatPesan;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\AnonymousNotifiable;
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

    /** Notifikasi dari templat yang bisa diubah admin (App\Support\TemplatPesan). */
    public static function dari(string $kode, array $data, ?string $url = null, string $ikon = 'bell'): self
    {
        [$judul, $pesan] = TemplatPesan::isi($kode, $data);

        return new self($judul, $pesan, $url, $ikon);
    }

    /** {nama} diisi nama penerima. */
    protected function untuk(object $notifiable, string $teks): string
    {
        return str_replace('{nama}', (string) ($notifiable->name ?? 'Bapak/Ibu'), $teks);
    }

    public function via(object $notifiable): array
    {
        if ($notifiable instanceof AnonymousNotifiable) {
            return ['mail']; // alamat di luar akun (mis. email lama setelah diganti)
        }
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
        $m = (new MailMessage)->subject($this->untuk($notifiable, $this->judul).' · SIMTAMA')
            ->greeting($this->untuk($notifiable, TemplatPesan::ganti(TemplatPesan::email('templat.email.salam'), [])))
            ->line($this->untuk($notifiable, $this->pesan));
        if ($this->url) {
            $m->action('Buka SIMTAMA', $this->url);
        }

        return $m->salutation(str_replace("\n", "  \n", TemplatPesan::ganti(TemplatPesan::email('templat.email.penutup'), [])))
            ->line(TemplatPesan::ganti(TemplatPesan::email('templat.email.kaki'), []));
    }

    public function toWebPush(object $notifiable, mixed $notification = null): WebPushMessage
    {
        return (new WebPushMessage)
            ->title($this->untuk($notifiable, $this->judul))
            ->body(Str::limit($this->untuk($notifiable, $this->pesan), 160))
            ->icon(asset('img/ikon-192.png'))
            ->badge(asset('img/badge-96.png'))
            ->tag('simtama-'.md5($this->judul.$this->url))
            ->data(['url' => $this->url ?: route('notifikasi.index')])
            ->options(['TTL' => 86400, 'urgency' => 'normal']);
    }

    public function toArray(object $notifiable): array
    {
        return ['judul' => $this->untuk($notifiable, $this->judul), 'pesan' => $this->untuk($notifiable, $this->pesan), 'url' => $this->url, 'ikon' => $this->ikon];
    }
}
