<?php

namespace Tests\Feature;

use App\Enums\Peran;
use App\Livewire\Akun\Index as AkunIndex;
use App\Models\Dosen;
use App\Models\Mahasiswa;
use App\Models\User;
use App\Support\SandiReset;
use Database\Seeders\PeranIzinSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Livewire;
use Tests\TestCase;

/** Reset sandi oleh staf = tanggal lahir ddmmyyyy, berlaku terbatas, salah sandi dikunci per akun. */
class ResetSandiTest extends TestCase
{
    use RefreshDatabase;

    protected User $staf;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PeranIzinSeeder::class);
        $this->staf = User::factory()->create();
        $this->staf->assignRole(Peran::Staf->value);
        RateLimiter::clear('masuk|g1a024011');
    }

    private function mahasiswa(?string $lahir): User
    {
        $u = User::factory()->create(['username' => 'G1A024011']);
        $u->assignRole(Peran::Mahasiswa->value);
        Mahasiswa::create(['nim' => 'G1A024011', 'nama' => $u->name, 'angkatan' => 2024, 'status' => 'aktif', 'user_id' => $u->id, 'tgl_lahir' => $lahir]);

        return $u;
    }

    public function test_reset_mahasiswa_pakai_tanggal_lahir(): void
    {
        $u = $this->mahasiswa('2006-02-03');
        Livewire::actingAs($this->staf)->test(AkunIndex::class)->call('resetSandi', $u->id)
            ->assertSet('sandiBaru', SandiReset::KETERANGAN);
        $u->refresh();
        $this->assertTrue(Hash::check('03022006', $u->password));
        $this->assertTrue($u->must_change_password);
        $this->assertTrue($u->sandi_sementara_sampai->between(now()->addDays(3)->subMinute(), now()->addDays(3)->addMinute()));

        // Kartu & CSV menulis keterangan, bukan sandinya.
        $csv = $this->actingAs($this->staf)->get(route('akun.kartu.csv'))->streamedContent();
        $this->assertStringContainsString(SandiReset::KETERANGAN, $csv);
        $this->assertStringNotContainsString('03022006', $csv);
    }

    public function test_reset_dosen_dari_nip_dan_tanpa_data_kode_acak(): void
    {
        $u = User::factory()->create();
        $u->assignRole(Peran::Dosen->value);
        Dosen::query()->create(['user_id' => $u->id, 'nama' => 'Dosen', 'nip' => '198507122010121003', 'homebase' => true]);
        $this->assertSame('12071985', SandiReset::terapkan($u)['sandi']);

        $tanpa = $this->mahasiswa(null);
        Livewire::actingAs($this->staf)->test(AkunIndex::class)->call('resetSandi', $tanpa->id);
        $r = SandiReset::terapkan($tanpa->fresh());
        $this->assertFalse($r['lahir']);
        $this->assertSame(10, strlen($r['sandi']));

        // NIP tanpa tanggal yang sah juga kode acak.
        $u->dosen->update(['nip' => 'K1']);
        $this->assertFalse(SandiReset::terapkan($u->fresh())['lahir']);
    }

    public function test_sandi_sementara_kedaluwarsa_dan_wajib_ganti(): void
    {
        $u = $this->mahasiswa('2006-02-03');
        SandiReset::terapkan($u);

        $this->post('/login', ['login' => 'G1A024011', 'password' => '03022006'])->assertRedirect();
        $this->assertAuthenticatedAs($u);
        // Sandi baru tidak boleh sama dengan sandi sementara.
        $this->from('/profile')->put('/password', ['current_password' => '03022006', 'password' => '03022006', 'password_confirmation' => '03022006'])
            ->assertSessionHasErrorsIn('updatePassword', 'password');
        $this->post('/logout');

        $this->travel(4)->days();
        $this->post('/login', ['login' => 'G1A024011', 'password' => '03022006'])->assertSessionHasErrors('login');
        $this->assertGuest();
        $this->assertStringContainsString('kedaluwarsa', session('errors')->first('login'));
    }

    public function test_ganti_sandi_menghapus_masa_berlaku(): void
    {
        $u = $this->mahasiswa('2006-02-03');
        SandiReset::terapkan($u);
        $this->actingAs($u)->put('/password', ['current_password' => '03022006', 'password' => 'SandiBaru#2026', 'password_confirmation' => 'SandiBaru#2026']);
        $u->refresh();
        $this->assertNull($u->sandi_sementara_sampai);
        $this->assertFalse($u->must_change_password);
    }

    public function test_lima_salah_sandi_mengunci_akun_lima_belas_menit(): void
    {
        $this->mahasiswa('2006-02-03');
        foreach (range(1, 5) as $i) {
            $this->withServerVariables(['REMOTE_ADDR' => "10.0.0.{$i}"])->post('/login', ['login' => 'G1A024011', 'password' => 'salah']);
        }
        // Dari IP lain dan dengan sandi benar pun tetap terkunci.
        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.9'])->post('/login', ['login' => 'g1a024011', 'password' => 'password'])->assertSessionHasErrors('login');
        $this->assertGuest();
        $this->assertStringContainsString('15 menit', session('errors')->first('login'));

        $this->travel(16)->minutes();
        $this->post('/login', ['login' => 'G1A024011', 'password' => 'password']);
        $this->assertAuthenticated();
    }
}
