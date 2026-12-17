<?php

namespace Tests\Feature;

use App\Enums\Peran;
use App\Livewire\Pengaturan\AkunLogin;
use App\Livewire\Pengaturan\Notifikasi;
use App\Models\User;
use App\Notifications\Pemberitahuan;
use App\Support\KlienGoogle;
use App\Support\Pengaturan;
use App\Support\TemplatPesan;
use Database\Seeders\PeranIzinSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as GoogleUser;
use Livewire\Livewire;
use Mockery;
use Tests\TestCase;

class GooglePrivasiTemplatTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PeranIzinSeeder::class);
        $this->admin = tap(User::factory()->create())->syncRoles([Peran::Admin->value]);
    }

    protected function googleKembali(string $sub, string $email): void
    {
        $g = (new GoogleUser)->map(['id' => $sub, 'email' => $email, 'name' => 'X']);
        $g->user = ['email_verified' => true];
        $driver = Mockery::mock();
        $driver->shouldReceive('user')->once()->andReturn($g);
        Socialite::shouldReceive('driver')->with('google')->once()->andReturn($driver);
    }

    protected function aktifkanGoogle(): void
    {
        $this->actingAs($this->admin);
        Livewire::test(AkunLogin::class)->set('clientId', 'abc.apps.googleusercontent.com')->set('clientSecret', 'rahasia')->call('simpanGoogle')->assertHasNoErrors();
        app(Pengaturan::class)->set(['login.google' => true]);
        auth()->logout();
    }

    public function test_masuk_dengan_google_hanya_akun_terdaftar(): void
    {
        $this->get(route('login'))->assertDontSee('Masuk dengan Google');
        $this->aktifkanGoogle();
        $this->assertTrue(KlienGoogle::ada());
        $this->assertSame('rahasia', KlienGoogle::ambil()['client_secret']);
        $this->get(route('login'))->assertSee('Masuk dengan Google');

        $u = User::factory()->create(['email' => 'Andi@Gmail.com']);

        // Email tidak terdaftar → ditolak, tidak membuat akun.
        $this->googleKembali('sub-1', 'orang@lain.com');
        $jumlah = User::count();
        $this->get(route('auth.google.callback'))->assertRedirect(route('login'))->assertSessionHasErrors('login');
        $this->assertSame($jumlah, User::count());
        $this->assertGuest();

        // Email terdaftar → masuk + google_id tersimpan.
        $this->googleKembali('sub-2', 'andi@gmail.com');
        $this->get(route('auth.google.callback'))->assertRedirect(route('dashboard', absolute: false));
        $this->assertAuthenticatedAs($u);
        $this->assertSame('sub-2', $u->fresh()->google_id);

        // Email akun diganti staf → sambungan Google diputus, email lama & baru dikabari.
        auth()->logout();
        Notification::fake();
        $u->fresh()->update(['email' => 'andi.baru@gmail.com']);
        $this->assertNull($u->fresh()->google_id);
        Notification::assertSentTo($u->fresh(), Pemberitahuan::class);
        Notification::assertSentOnDemand(Pemberitahuan::class, fn ($n, $ch, $tujuan) => $tujuan->routes['mail'] === 'Andi@Gmail.com');

        // Akun nonaktif ditolak.
        $u->fresh()->update(['is_active' => false]);
        $this->googleKembali('sub-3', 'andi.baru@gmail.com');
        $this->get(route('auth.google.callback'))->assertSessionHasErrors('login');
        $this->assertGuest();
    }

    public function test_persetujuan_privasi_wajib_sebelum_memakai_sistem(): void
    {
        config(['simtama.privasi' => true]);
        $u = User::factory()->create();
        $this->actingAs($u)->get(route('dashboard'))->assertRedirect(route('privasi.setuju'));
        $this->get(route('privasi.setuju'))->assertOk()->assertSee('Kebijakan Privasi');
        $this->post(route('privasi.simpan'))->assertSessionHasErrors('setuju');
        $this->post(route('privasi.simpan'), ['setuju' => '1'])->assertRedirect();
        $this->assertSame('1', $u->fresh()->privasi_versi);
        $this->get(route('dashboard'))->assertOk();

        // Versi naik → setujui ulang.
        app(Pengaturan::class)->set(['privasi.versi' => '2']);
        $this->get(route('dashboard'))->assertRedirect(route('privasi.setuju'));
        $this->get(route('privasi.kebijakan'))->assertOk()->assertSee('Versi 2');
    }

    public function test_templat_pemberitahuan_diubah_admin(): void
    {
        $this->actingAs($this->admin);
        Livewire::test(Notifikasi::class)->call('buka', 'lulus')
            ->set('judul', 'Selamat {nama}!')->set('isi', 'Nilai {nilai} / {huruf} · Prodi {prodi}')
            ->assertSee('Selamat '.$this->admin->name.'!')
            ->call('simpan')->assertHasNoErrors();
        $this->assertTrue(TemplatPesan::diubah('lulus'));

        $m = User::factory()->create(['name' => 'Budi']);
        $m->notify(Pemberitahuan::dari('lulus', ['nilai' => '88', 'huruf' => 'A']));
        $data = $m->notifications()->first()->data;
        $this->assertSame('Selamat Budi!', $data['judul']);
        $this->assertStringContainsString('Nilai 88 / A', $data['pesan']);

        Livewire::test(Notifikasi::class)->call('buka', 'lulus')->call('kembalikan');
        $this->assertFalse(TemplatPesan::diubah('lulus'));
        $this->get(route('pengaturan.notifikasi'))->assertOk();
        $this->get(route('pengaturan.akun'))->assertOk()->assertSee('Client Google');
    }
}
