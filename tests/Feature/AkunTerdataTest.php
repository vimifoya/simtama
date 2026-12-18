<?php

namespace Tests\Feature;

use App\Enums\Peran;
use App\Livewire\Akun\Index as AkunIndex;
use App\Models\Dosen;
use App\Models\Mahasiswa;
use App\Models\User;
use App\Services\AsistenSimtama;
use App\Support\AkunTerdata;
use App\Support\Menu;
use App\Support\Tugas;
use Database\Seeders\PeranIzinSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\TestCase;

/** Akun dari Akun pengguna ikut membuat/menautkan data master; akun lama tanpa master ditandai "Belum terdata". */
class AkunTerdataTest extends TestCase
{
    use RefreshDatabase;

    protected User $staf;

    protected Dosen $pa;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PeranIzinSeeder::class);
        $this->staf = User::factory()->create();
        $this->staf->assignRole(Peran::Staf->value);
        $this->pa = Dosen::create(['nama' => 'Pak Wali', 'nip' => '198001012005011001', 'homebase' => true, 'aktif' => true]);
        Notification::fake();
    }

    public function test_akun_mahasiswa_baru_ikut_membuat_data_mahasiswa(): void
    {
        Livewire::actingAs($this->staf)->test(AkunIndex::class)
            ->call('baru')
            ->set('roles', ['mahasiswa'])
            ->set('name', 'rio  pratama')
            ->set('username', 'g1a-024010')
            ->set('mPa', $this->pa->id)
            ->call('simpan')->assertHasNoErrors();

        $u = User::where('username', 'G1A024010')->firstOrFail();
        $m = $u->mahasiswa;
        $this->assertNotNull($m);
        $this->assertSame('G1A024010', $m->nim);
        $this->assertSame(2024, $m->angkatan);
        $this->assertSame('Rio Pratama', $m->nama);
        $this->assertSame($this->pa->id, $m->dosen_pa_id);
        $this->assertFalse(AkunTerdata::belum($u));

        $menu = collect(Menu::untuk($u->fresh()))->flatMap(fn ($g) => collect($g['item'] ?? $g['items'] ?? [])->pluck('route'))->all();
        $this->assertContains('mahasiswa.kompre', $menu);
    }

    public function test_akun_lama_tanpa_master_ditandai_lalu_dilengkapi(): void
    {
        $rio = User::factory()->create(['name' => 'Rio', 'username' => 'G1A024011']);
        $rio->assignRole(Peran::Mahasiswa->value);
        $this->assertTrue(AkunTerdata::belum($rio));
        $this->assertSame(1, AkunTerdata::jumlah());
        $this->assertTrue(collect(Tugas::untuk($this->staf))->contains(fn ($t) => $t[1] === 'Akun belum terdata' && $t[2] === 1));

        Livewire::actingAs($this->staf)->test(AkunIndex::class)
            ->set('belumTerdata', true)
            ->assertSee('Belum terdata')->assertSee('Rio')
            ->call('lengkapi', $rio->id)
            ->assertSet('mAngkatan', 2024)
            ->call('simpan')->assertHasNoErrors();

        $this->assertNotNull($rio->fresh()->mahasiswa);
        $this->assertSame(0, AkunTerdata::jumlah());
    }

    public function test_menautkan_data_master_tanpa_akun_dan_menolak_milik_akun_lain(): void
    {
        $lama = Mahasiswa::create(['nim' => 'G1A024012', 'nama' => 'Sari', 'angkatan' => 2024, 'status' => 'aktif']);
        Livewire::actingAs($this->staf)->test(AkunIndex::class)
            ->call('baru')->set('roles', ['mahasiswa'])->set('name', 'Sari')->set('username', 'G1A024012')
            ->call('simpan')->assertHasNoErrors();
        $this->assertSame(1, Mahasiswa::where('nim', 'G1A024012')->count());
        $this->assertNotNull($lama->fresh()->user_id);

        // Akun lain dengan NPM sama tidak bisa dibuat (username unik), dan akun lain tidak bisa mengambil NPM itu.
        $lain = User::factory()->create(['username' => 'lain01']);
        $lain->assignRole(Peran::Mahasiswa->value);
        Livewire::actingAs($this->staf)->test(AkunIndex::class)
            ->call('edit', $lain->id)->set('username', 'G1A024099')->set('mAngkatan', 2024)->call('simpan')->assertHasNoErrors();
        Livewire::actingAs($this->staf)->test(AkunIndex::class)
            ->call('edit', $lain->id)->set('username', 'G1A024012')->call('simpan')->assertHasErrors('username');
        $this->assertSame('G1A024099', $lain->fresh()->mahasiswa->nim);
    }

    public function test_akun_dosen_ikut_membuat_data_dosen(): void
    {
        Livewire::actingAs($this->staf)->test(AkunIndex::class)
            ->call('baru')
            ->set('roles', ['dosen'])
            ->set('name', 'Budi Santoso')
            ->set('username', '198502022010121002')
            ->assertSet('dNip', '198502022010121002')
            ->set('dGelarBelakang', 'M.Kom.')
            ->set('dJabatan', 'lektor')
            ->set('dPendidikan', 's2')
            ->call('simpan')->assertHasNoErrors();

        $u = User::where('username', '198502022010121002')->firstOrFail();
        $this->assertSame('lektor', $u->dosen->jabatan);
        $this->assertTrue($u->dosen->homebase);
        $this->assertSame('Budi Santoso, M.Kom.', $u->name);

        // NIP milik dosen yang sudah berakun ditolak untuk akun lain.
        Livewire::actingAs($this->staf)->test(AkunIndex::class)
            ->call('baru')->set('roles', ['dosen'])->set('name', 'X')->set('username', 'x123')->set('dNip', '198502022010121002')
            ->call('simpan')->assertHasErrors('dNip');
    }

    public function test_beranda_dan_asisten_akun_belum_terdata(): void
    {
        $rio = User::factory()->create(['name' => 'Rio']);
        $rio->assignRole(Peran::Mahasiswa->value);
        $this->actingAs($rio)->get(route('dashboard'))->assertOk()->assertSee('Data kamu belum lengkap di sistem');

        $j = app(AsistenSimtama::class)->jawab('kenapa menu saya cuma sedikit?', $rio);
        $this->assertStringContainsString('belum lengkap', $j['teks']);
    }
}
