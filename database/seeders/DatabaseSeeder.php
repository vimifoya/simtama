<?php

namespace Database\Seeders;

use App\Enums\Peran;
use App\Models\LogSistem;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([PeranIzinSeeder::class, PengaturanAwalSeeder::class]);

        // Akun admin awal. Ganti kata sandi saat pertama masuk.
        $username = env('ADMIN_USERNAME') ?: 'admin';
        if (! User::query()->where('username', $username)->exists()) {
            $sandi = env('ADMIN_PASSWORD') ?: (app()->environment('local') ? 'password' : Str::random(12));
            $admin = User::query()->create([
                'name' => 'Administrator SIMTAMA',
                'username' => $username,
                'email' => env('ADMIN_EMAIL') ?: null,
                'password' => $sandi,
                'must_change_password' => ! app()->environment('local'),
                'email_verified_at' => now(),
            ]);
            $admin->assignRole(Peran::Admin->value);
            $this->command?->warn("Akun admin: {$username} / {$sandi}  (ganti sandi setelah masuk)");
        }

        if (app()->environment('local') || config('simtama.data_contoh')) {
            // Data contoh tidak perlu masuk Log sistem.
            LogSistem::tanpa(fn () => $this->call(DemoSeeder::class));
        }
    }
}
