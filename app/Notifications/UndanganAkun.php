<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Email undangan akun baru: tautan membuat kata sandi sendiri (berlaku 7 hari), staf tidak perlu membagikan sandi. */
class UndanganAkun extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public string $token) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $url = route('password.reset', ['token' => $this->token, 'email' => $notifiable->email, 'undangan' => 1]);

        return (new MailMessage)
            ->subject('Akun SIMTAMA Anda sudah dibuat')
            ->greeting('Halo, '.$notifiable->name)
            ->line('Akun SIMTAMA (Sistem Informasi Tugas Akhir Mahasiswa) Prodi '.pengaturan('prodi.nama').' '.pengaturan('prodi.universitas').' sudah dibuat untuk Anda.')
            ->line('Nama pengguna: '.$notifiable->username)
            ->action('Buat kata sandi', $url)
            ->line('Tautan berlaku 7 hari. Bila kedaluwarsa, pakai "Lupa kata sandi" di halaman masuk atau hubungi Staf Prodi.');
    }
}
