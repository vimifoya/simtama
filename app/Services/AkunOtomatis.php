<?php

namespace App\Services;

use App\Enums\Peran;
use App\Models\Dosen;
use App\Models\User;
use App\Notifications\Pemberitahuan;
use App\Notifications\UndanganAkun;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

/** Membuat / menautkan akun login untuk data master mahasiswa & dosen. */
class AkunOtomatis
{
    /**
     * @return array{0: User, 1: ?string} user dan sandi sementara (null bila akun sudah ada)
     */
    public function pastikan(string $username, string $nama, ?string $email, Peran $peran): array
    {
        $user = User::query()->where('username', $username)->first();
        $sandi = null;

        if (! $user) {
            $sandi = Str::lower(Str::random(10));
            $emailBebas = $email && ! User::query()->where('email', $email)->exists() ? $email : null;
            $user = User::query()->create([
                'name' => $nama,
                'username' => $username,
                'email' => $emailBebas,
                'password' => $sandi,
                'must_change_password' => true,
            ]);
            $this->antrekanUndangan($user);
        }

        if (! $user->hasRole($peran->value)) {
            $user->assignRole($peran->value);
        }

        return [$user, $sandi];
    }

    /**
     * Dosen (biasanya luar prodi) yang ditetapkan sebagai PU/PP/penguji tetapi belum punya akun:
     * akun dibuat otomatis (login NIP/NIDN). Dosen ber-email diberi tahu cara membuat sandi
     * lewat "Lupa kata sandi"; selain itu staf diberi tahu. Tanpa NIP/NIDN akun tidak bisa dibuat,
     * nilai & persetujuan revisi diisi staf atas nama dosen.
     */
    public function untukDosen(Dosen $d): ?User
    {
        if ($d->user_id) {
            return $d->user;
        }

        $login = $d->nip ?: $d->nidn;
        if (! $login) {
            $this->kabariStaf('Dosen belum punya akun', "{$d->nama_lengkap} ditetapkan sebagai pembimbing/penguji tetapi belum punya akun dan tidak ada NIP/NIDN. Lengkapi data dosen, atau isi nilai & persetujuan revisi atas nama dosen di halaman hari pelaksanaan.");

            return null;
        }

        [$user] = $this->pastikan($login, $d->nama_lengkap, $d->email, Peran::Dosen);
        $d->update(['user_id' => $user->id]);
        $d->setRelation('user', $user);

        // Satu dosen yang baru ditetapkan: undangan langsung dikirim (tidak menunggu antrean massal).
        if ($user->undangan_antri_at) {
            $this->undang($user);
        }
        if (! $user->email) {
            $this->kabariStaf('Akun dosen dibuat', "Akun {$d->nama_lengkap} dibuat otomatis (nama pengguna {$login}) tanpa email. Berikan sandi lewat Kelola akun → Reset sandi, atau isi nilai & persetujuan revisi atas nama dosen.");
        }

        return $user;
    }

    /** Masukkan akun ber-email ke antrean undangan (dikirim bertahap oleh scheduler). */
    public function antrekanUndangan(User $user): bool
    {
        if (! filled($user->email) || $user->is_active === false) {
            return false;
        }
        $user->forceFill(['undangan_antri_at' => now()])->saveQuietly();

        return true;
    }

    /** Kirim satu email undangan membuat sandi sekarang. */
    public function undang(User $user): bool
    {
        if (! filled($user->email) || $user->is_active === false) {
            return false;
        }
        $user->notify(new UndanganAkun(Password::broker('undangan')->createToken($user)));
        $user->forceFill(['diundang_at' => now(), 'undangan_antri_at' => null])->saveQuietly();

        return true;
    }

    /** Akun yang belum pernah masuk & masih bersandi awal. */
    public static function belumAktif(): Builder
    {
        return User::query()->where('is_active', true)->where('must_change_password', true)->whereNull('last_login_at');
    }

    /** Antrekan undangan untuk semua akun ber-email yang belum pernah masuk. @return int jumlah masuk antrean */
    public function undangMassal(): int
    {
        return static::belumAktif()->whereNotNull('email')->where('email', '!=', '')->whereNull('undangan_antri_at')
            ->update(['undangan_antri_at' => now()]);
    }

    /**
     * Dipanggil scheduler: kirim undangan dari antrean tanpa melewati batas `email.undangan_per_jam`
     * (hitungan 60 menit terakhir), agar tidak kena limit hosting.
     */
    public function kirimAntrean(): int
    {
        $batas = max(1, (int) pengaturan('email.undangan_per_jam'));
        $sisa = $batas - User::query()->where('diundang_at', '>=', now()->subHour())->count();
        if ($sisa <= 0) {
            return 0;
        }
        $n = 0;
        User::query()->whereNotNull('undangan_antri_at')->orderBy('undangan_antri_at')->orderBy('id')->limit($sisa)->get()
            ->each(function (User $u) use (&$n) {
                $n += (int) $this->undang($u);
                if (! $u->email || ! $u->is_active) {
                    $u->forceFill(['undangan_antri_at' => null])->saveQuietly();
                }
            });

        return $n;
    }

    protected function kabariStaf(string $judul, string $pesan): void
    {
        $staf = User::role(Peran::Staf->value)->where('is_active', true)->get();
        Notification::send($staf, new Pemberitahuan($judul, $pesan, route('master.dosen'), 'user-check'));
    }
}
