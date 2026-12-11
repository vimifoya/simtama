<?php

namespace App\Services;

use App\Enums\Peran;
use App\Models\Dosen;
use App\Models\User;
use App\Notifications\Pemberitahuan;
use Illuminate\Support\Facades\Notification;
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

        if ($user->email) {
            $user->notify(new Pemberitahuan(
                'Akun SIMTAMA Anda',
                "Akun SIMTAMA Prodi Informatika UNIB sudah dibuat. Nama pengguna: {$login}. Untuk membuat kata sandi, buka halaman masuk, pilih \"Lupa kata sandi\", lalu masukkan email ini.",
                route('password.request'), 'user-check',
            ));
        } else {
            $this->kabariStaf('Akun dosen dibuat', "Akun {$d->nama_lengkap} dibuat otomatis (nama pengguna {$login}) tanpa email. Berikan sandi lewat Kelola akun → Reset sandi, atau isi nilai & persetujuan revisi atas nama dosen.");
        }

        return $user;
    }

    protected function kabariStaf(string $judul, string $pesan): void
    {
        $staf = User::role(Peran::Staf->value)->where('is_active', true)->get();
        Notification::send($staf, new Pemberitahuan($judul, $pesan, route('master.dosen'), 'user-check'));
    }
}
