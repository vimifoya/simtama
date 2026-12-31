<?php

namespace Tests\Feature;

use App\Enums\Peran;
use App\Livewire\Akun\Index as AkunIndex;
use App\Livewire\Master\MahasiswaIndex;
use App\Models\User;
use App\Notifications\UndanganAkun;
use App\Services\AkunOtomatis;
use App\Support\Pengaturan;
use Database\Seeders\PeranIzinSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Livewire\Livewire;
use Tests\TestCase;

/** Akun massal: kartu akun cetak/CSV dari impor, undangan email bertahap sesuai batas per jam. */
class AkunMassalTest extends TestCase
{
    use RefreshDatabase;

    protected User $staf;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PeranIzinSeeder::class);
        $this->staf = User::factory()->create();
        $this->staf->assignRole(Peran::Staf->value);
        Notification::fake();
    }

    private function impor(): void
    {
        $csv = "nim;nama;angkatan;nip_pa;sks_lulus;ipk;status;email;hp\n"
            ."G1A022001;Ani;2022;;120;3.5;aktif;ani@example.com;\n"
            ."G1A022002;Budi;2022;;100;3.0;aktif;budi@example.com;\n"
            ."G1A022003;Cici;2022;;100;3.0;aktif;cici@example.com;\n"
            ."G1A022004;Dodi;2022;;100;3.0;aktif;;\n";
        Livewire::actingAs($this->staf)->test(MahasiswaIndex::class)
            ->set('csv', UploadedFile::fake()->createWithContent('m.csv', $csv))->call('impor')
            ->assertSee('Cetak kartu');
    }

    public function test_impor_menyiapkan_kartu_akun_dan_csv(): void
    {
        $this->impor();
        $this->actingAs($this->staf)->get(route('akun.kartu'))->assertOk()->assertSee('G1A022004')->assertSee('Dodi');
        $csv = $this->get(route('akun.kartu.csv'))->assertOk()->streamedContent();
        $this->assertStringContainsString('G1A022001;Ani;Mahasiswa;', $csv);
        // Sandi di CSV memang sandi akun.
        preg_match('/G1A022004;Dodi;Mahasiswa;([a-z0-9]+);/', $csv, $m);
        $this->assertTrue(Hash::check($m[1], User::where('username', 'G1A022004')->value('password')));

        $this->post(route('akun.kartu.hapus'))->assertRedirect();
        $this->get(route('akun.kartu'))->assertDontSee('G1A022004');

        $dosen = User::factory()->create();
        $dosen->assignRole(Peran::Dosen->value);
        $this->actingAs($dosen)->get(route('akun.kartu'))->assertForbidden();
    }

    public function test_undangan_email_dikirim_bertahap_sesuai_batas_per_jam(): void
    {
        app(Pengaturan::class)->set(['email.undangan_per_jam' => 2]);
        $this->impor();
        $this->assertSame(3, User::whereNotNull('undangan_antri_at')->count());
        Notification::assertNothingSent();

        $akun = app(AkunOtomatis::class);
        $this->assertSame(2, $akun->kirimAntrean());
        $this->assertSame(0, $akun->kirimAntrean());
        $this->travel(61)->minutes();
        $this->assertSame(1, $akun->kirimAntrean());
        Notification::assertSentTimes(UndanganAkun::class, 3);

        // Tautan undangan (broker "undangan", 7 hari) bisa dipakai membuat sandi.
        $this->travel(3)->days();
        $u = User::where('username', 'G1A022001')->first();
        $token = Password::broker('undangan')->createToken($u);
        Auth::logout();
        $this->post(route('password.store'), ['token' => $token, 'email' => $u->email, 'undangan' => 1, 'password' => 'sandiBaru123', 'password_confirmation' => 'sandiBaru123'])
            ->assertRedirect(route('login'));
        $this->assertTrue(Hash::check('sandiBaru123', $u->fresh()->password));
        $this->assertFalse($u->fresh()->must_change_password);
    }

    public function test_halaman_akun_undang_massal_dan_sandi_massal(): void
    {
        $this->impor();
        User::query()->update(['undangan_antri_at' => null]);
        $lama = User::where('username', 'G1A022004')->value('password');

        Livewire::actingAs($this->staf)->test(AkunIndex::class)
            ->assertSee('4 akun belum pernah masuk')
            ->call('undangMassal')
            ->call('sandiMassal')->assertRedirect(route('akun.kartu'));
        $this->assertSame(3, User::whereNotNull('undangan_antri_at')->count());
        $this->assertNotSame($lama, User::where('username', 'G1A022004')->value('password'));
        $this->actingAs($this->staf)->get(route('akun.kartu'))->assertSee('G1A022004');
    }
}
