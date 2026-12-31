<?php

namespace Database\Seeders;

use App\Enums\Izin;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class PeranIzinSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (Izin::cases() as $izin) {
            Permission::findOrCreate($izin->value, 'web');
        }

        foreach (Izin::perPeran() as $peran => $daftar) {
            Role::findOrCreate($peran, 'web')->syncPermissions(array_map(fn (Izin $i) => $i->value, $daftar));
        }
    }
}
