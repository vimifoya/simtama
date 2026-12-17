<?php

namespace Tests\Feature;

use App\Enums\Peran;
use App\Models\Dosen;
use App\Models\User;
use App\Support\Menu;
use Database\Seeders\PeranIzinSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MenuTest extends TestCase
{
    use RefreshDatabase;

    public function test_menu_tanpa_halaman_ganda_dan_grup_bisa_dilipat(): void
    {
        $this->seed(PeranIzinSeeder::class);
        $u = tap(User::factory()->create())->syncRoles([Peran::Admin->value, Peran::Dosen->value, Peran::KoordinatorSkripsi->value, Peran::Staf->value]);
        Dosen::query()->create(['user_id' => $u->id, 'nama' => 'D', 'nip' => '1', 'homebase' => true, 'jabatan' => 'lektor']);

        $rute = collect(Menu::untuk($u->fresh()))->flatMap(fn ($g) => array_column($g['item'], 'route'));
        $this->assertSame($rute->count(), $rute->unique()->count());
        $this->assertContains('kelola.jadwal', $rute->all());

        $this->actingAs($u)->postJson(route('preferensi.menu'), ['tutup' => ['Data master', 'Data master', 123]])->assertNoContent();
        $this->assertSame(['Data master'], $u->fresh()->preferensi('menu_tutup'));
        $this->get(route('dashboard'))->assertOk()->assertSee('aria-label="Sembunyikan tombol asisten"', false);
    }
}
