<?php

namespace App\Providers;

use App\Enums\Peran;
use App\Http\Middleware\PastikanAkunAktif;
use App\Support\KalenderKerja;
use App\Support\Pengaturan;
use Carbon\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Livewire\Livewire;
use Spatie\Permission\Middleware\PermissionMiddleware;

use function Livewire\on;
use function Livewire\store;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(Pengaturan::class);
        $this->app->scoped(KalenderKerja::class);
    }

    public function boot(): void
    {
        Carbon::setLocale('id');

        // Admin memiliki semua izin.
        Gate::before(fn ($user) => $user->hasRole(Peran::Admin->value) ? true : null);

        Password::defaults(fn () => Password::min(8));

        // Cek ulang izin route pada setiap aksi Livewire, bukan hanya saat halaman dimuat.
        Livewire::addPersistentMiddleware([
            PermissionMiddleware::class,
            PastikanAkunAktif::class,
        ]);

        // Aksi Livewire tidak memuat ulang layout, jadi session('status') tidak pernah tampil.
        // Setelah aksi selesai (tanpa redirect), pesan diteruskan sebagai event browser "toast".
        on('call', fn ($component) => function () use ($component) {
            if (! session()->has('status') || store($component)->get('redirect')) {
                return;
            }
            $component->dispatch('toast', pesan: session()->pull('status'));
        });
    }
}
