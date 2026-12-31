<?php

namespace App\Models;

use App\Enums\Peran;
use App\Models\Concerns\DicatatLog;
use App\Notifications\Pemberitahuan;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Notification;
use NotificationChannels\WebPush\HasPushSubscriptions;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use DicatatLog;

    protected string $modulLog = 'akun';

    /** @use HasFactory<UserFactory> */
    use HasFactory, HasPushSubscriptions, HasRoles, Notifiable;

    protected $fillable = [
        'name', 'username', 'email', 'phone', 'password', 'is_active', 'must_change_password',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected static function booted(): void
    {
        // Email diganti → sambungan Google lama diputus (Google dengan email baru tersambung lagi saat masuk), kabari email lama & baru.
        static::updating(function (User $u) {
            if ($u->isDirty('email') && ! $u->isDirty('google_id') && $u->google_id) {
                $u->google_id = null;
                $u->google_email = null;
            }
        });
        static::updated(function (User $u) {
            if (! $u->wasChanged('email')) {
                return;
            }
            $lama = $u->getOriginal('email');
            $pesan = 'Email akun SIMTAMA '.$u->username.' diganti'.($u->email ? ' menjadi '.$u->email : '').'. Bila Anda tidak memintanya, hubungi Staf Prodi.';
            if (filled($u->email)) {
                $u->notify(new Pemberitahuan('Email akun diganti', $pesan, route('profile.edit'), 'mail'));
            }
            if (filled($lama) && $lama !== $u->email) {
                Notification::route('mail', $lama)->notify(new Pemberitahuan('Email akun diganti', $pesan));
            }
        });
    }

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'sandi_sementara_sampai' => 'datetime',
            'tur_selesai' => 'array',
            'preferensi' => 'array',
            'diundang_at' => 'datetime',
            'undangan_antri_at' => 'datetime',
            'diaktifkan_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'must_change_password' => 'boolean',
        ];
    }

    /** Preferensi tampilan per akun (mis. mode penjadwalan). */
    public function preferensi(string $kunci, mixed $bawaan = null): mixed
    {
        return ($this->preferensi ?? [])[$kunci] ?? $bawaan;
    }

    public function aturPreferensi(string $kunci, mixed $nilai): void
    {
        $this->forceFill(['preferensi' => array_merge($this->preferensi ?? [], [$kunci => $nilai])])->saveQuietly();
    }

    public function foto(): BelongsTo
    {
        return $this->belongsTo(Berkas::class, 'foto_id');
    }

    public function fotoUrl(): ?string
    {
        return $this->foto_id && $this->foto ? route('foto.show', $this->foto->uuid) : null;
    }

    public function inisial(): string
    {
        return collect(explode(' ', preg_replace('/[^A-Za-z ]/', '', $this->name)))->filter()->take(2)->map(fn ($k) => strtoupper($k[0]))->join('') ?: 'U';
    }

    public function dosen(): HasOne
    {
        return $this->hasOne(Dosen::class);
    }

    public function mahasiswa(): HasOne
    {
        return $this->hasOne(Mahasiswa::class);
    }

    public function hasPeran(Peran $peran): bool
    {
        return $this->hasRole($peran->value);
    }

    /** Peran yang sedang dipakai (akun bisa punya lebih dari satu peran). */
    public function peranAktif(): ?Peran
    {
        $names = $this->getRoleNames();
        $pilihan = session('peran_aktif');

        if ($pilihan && $names->contains($pilihan)) {
            return Peran::from($pilihan);
        }

        foreach (Peran::cases() as $p) {
            if ($names->contains($p->value)) {
                return $p;
            }
        }

        return null;
    }
}
