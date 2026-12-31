<?php

namespace Tests\Feature;

use App\Enums\Peran;
use App\Models\Dosen;
use App\Models\Mahasiswa;
use App\Models\User;
use Database\Seeders\PeranIzinSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Dashboard: jadwal seminar untuk semua, kartu mahasiswa berfoto untuk dosen. */
class DashboardDosenTest extends TestCase
{
    use RefreshDatabase;

    public function test_dosen_melihat_mahasiswa_pa_dan_semua_melihat_jadwal(): void
    {
        $this->seed(PeranIzinSeeder::class);
        $u = User::factory()->create(['must_change_password' => false]);
        $u->assignRole(Peran::Dosen->value);
        $d = Dosen::query()->create(['user_id' => $u->id, 'nama' => 'Dosen A', 'homebase' => true]);
        Mahasiswa::create(['nim' => 'G1A024123', 'nama' => 'Rina Wati', 'angkatan' => 2024, 'status' => 'aktif', 'dosen_pa_id' => $d->id]);

        $this->actingAs($u)->get(route('dashboard'))->assertOk()
            ->assertSee('Mahasiswa saya')->assertSee('Rina Wati')->assertSee('Jadwal seminar');

        $s = User::factory()->create(['must_change_password' => false]);
        $s->assignRole(Peran::Staf->value);
        $this->actingAs($s)->get(route('dashboard'))->assertOk()->assertSee('Jadwal seminar')->assertDontSee('Mahasiswa saya');
    }
}
