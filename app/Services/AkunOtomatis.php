<?php

namespace App\Services;

use App\Enums\Peran;
use App\Models\User;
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
}
