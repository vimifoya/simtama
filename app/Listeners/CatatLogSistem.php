<?php

namespace App\Listeners;

use App\Models\LogSistem;
use App\Models\User;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Console\Events\ScheduledTaskFailed;
use Illuminate\Console\Events\ScheduledTaskFinished;
use Illuminate\Events\Dispatcher;
use Illuminate\Notifications\Events\NotificationFailed;
use Illuminate\Notifications\Events\NotificationSent;
use Illuminate\Queue\Events\JobFailed;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/** Kejadian Laravel (masuk, notifikasi, scheduler, antrean) yang dicatat ke Log sistem. */
class CatatLogSistem
{
    public const CRON_TERAKHIR = 'simtama.cron_terakhir';

    public function subscribe(Dispatcher $events): array
    {
        return [
            Login::class => 'login',
            Failed::class => 'gagal',
            Lockout::class => 'terkunci',
            Logout::class => 'logout',
            PasswordReset::class => 'reset',
            NotificationSent::class => 'notifikasi',
            NotificationFailed::class => 'notifikasiGagal',
            ScheduledTaskFinished::class => 'tugasSelesai',
            ScheduledTaskFailed::class => 'tugasGagal',
            JobFailed::class => 'antreanGagal',
        ];
    }

    public function login(Login $e): void
    {
        if (session('penyamar_id')) {
            return; // "Masuk sebagai" dicatat terpisah.
        }
        LogSistem::catat('auth', 'login', 'Masuk ke SIMTAMA'.($e->remember ? ' (ingat saya)' : ''), $e->user, pelaku: $e->user);
    }

    public function gagal(Failed $e): void
    {
        $login = Str::limit((string) ($e->credentials['login'] ?? $e->credentials['username'] ?? $e->credentials['email'] ?? ''), 80);
        LogSistem::catat('auth', 'login_gagal', 'Gagal masuk dengan akun "'.$login.'"'.($e->user ? '' : ' (akun tidak ditemukan)'), $e->user, data: ['login' => $login]);
    }

    public function terkunci(Lockout $e): void
    {
        $login = Str::limit((string) $e->request->input('login'), 80);
        LogSistem::catat('auth', 'terkunci', 'Terlalu banyak salah sandi untuk "'.$login.'", dikunci sementara', data: ['login' => $login]);
    }

    public function logout(Logout $e): void
    {
        if ($e->user) {
            LogSistem::catat('auth', 'logout', 'Keluar dari SIMTAMA', $e->user, pelaku: $e->user);
        }
    }

    public function reset(PasswordReset $e): void
    {
        LogSistem::catat('auth', 'reset_sandi', 'Sandi diatur ulang lewat tautan lupa sandi', $e->user, pelaku: $e->user);
    }

    public function notifikasi(NotificationSent $e): void
    {
        if ($e->channel === 'database') {
            return; // Notifikasi di aplikasi sudah tersimpan di tabel notifications.
        }
        $kanal = $this->kanal($e->channel);
        LogSistem::catat('notifikasi', 'terkirim', $kanal.' "'.$this->judul($e->notification).'" ke '.$this->nama($e->notifiable),
            $e->notifiable instanceof User ? $e->notifiable : null, data: ['kanal' => $e->channel]);
    }

    public function notifikasiGagal(NotificationFailed $e): void
    {
        LogSistem::catat('notifikasi', 'gagal', $this->kanal($e->channel).' "'.$this->judul($e->notification).'" ke '.$this->nama($e->notifiable).' gagal dikirim',
            $e->notifiable instanceof User ? $e->notifiable : null, data: ['kanal' => $e->channel]);
    }

    public function tugasSelesai(ScheduledTaskFinished $e): void
    {
        Cache::forever(self::CRON_TERAKHIR, now()->toIso8601String());
    }

    public function tugasGagal(ScheduledTaskFailed $e): void
    {
        LogSistem::catat('sistem', 'tugas_gagal', 'Tugas terjadwal "'.($e->task->description ?: $e->task->command).'" gagal: '.Str::limit($e->exception->getMessage(), 300));
    }

    public function antreanGagal(JobFailed $e): void
    {
        LogSistem::catat('sistem', 'antrean_gagal', 'Antrean "'.$e->job->resolveName().'" gagal: '.Str::limit($e->exception->getMessage(), 300));
    }

    protected function kanal(string $c): string
    {
        return match (true) {
            $c === 'mail' => 'Email',
            str_contains($c, 'WebPush') || $c === 'webpush' => 'Notifikasi push',
            default => 'Notifikasi',
        };
    }

    protected function judul(object $n): string
    {
        return Str::limit((string) ($n->judul ?? class_basename($n)), 120);
    }

    protected function nama(mixed $n): string
    {
        return $n instanceof User ? $n->name : (method_exists($n, 'routeNotificationFor') ? (string) $n->routeNotificationFor('mail') : 'penerima');
    }
}
