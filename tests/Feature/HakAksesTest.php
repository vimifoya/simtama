<?php

namespace Tests\Feature;

use App\Enums\Peran;
use App\Livewire\Akun\Index as AkunIndex;
use App\Livewire\Master\MahasiswaIndex;
use App\Models\Mahasiswa;
use App\Models\User;
use Database\Seeders\PeranIzinSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;
use Tests\TestCase;

class HakAksesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PeranIzinSeeder::class);
    }

    protected function akun(Peran ...$peran): User
    {
        return tap(User::factory()->create())->syncRoles(array_map(fn ($p) => $p->value, $peran));
    }

    public function test_halaman_admin_sesuai_peran(): void
    {
        $halaman = ['/akun', '/master/mahasiswa', '/master/dosen', '/kelola/pengumuman', '/kelola/unduhan', '/pengaturan/umum', '/pengaturan/nilai', '/pengaturan/penyimpanan'];

        foreach ($halaman as $h) {
            $this->actingAs($this->akun(Peran::Admin))->get($h)->assertOk();
            $this->actingAs($this->akun(Peran::Mahasiswa))->get($h)->assertForbidden();
            $this->actingAs($this->akun(Peran::Dosen))->get($h)->assertForbidden();
        }

        $staf = $this->akun(Peran::Staf);
        foreach (['/akun', '/master/mahasiswa', '/kelola/pengumuman'] as $h) {
            $this->actingAs($staf)->get($h)->assertOk();
        }
        foreach (['/pengaturan/umum', '/pengaturan/penyimpanan'] as $h) {
            $this->actingAs($staf)->get($h)->assertForbidden();
        }
    }

    public function test_beranda_semua_peran(): void
    {
        foreach (Peran::cases() as $p) {
            $this->actingAs($this->akun($p))->get('/dashboard')->assertOk();
        }
    }

    public function test_ganti_peran_aktif(): void
    {
        $u = $this->akun(Peran::Dosen, Peran::KoordinatorSkripsi);

        $this->actingAs($u)->post('/peran', ['peran' => 'koordinator-skripsi'])->assertRedirect('/dashboard');
        $this->assertSame('koordinator-skripsi', session('peran_aktif'));
        $this->actingAs($u)->post('/peran', ['peran' => 'admin'])->assertSessionHasErrors('peran');
    }

    public function test_staf_membuat_akun_dengan_sandi_sementara(): void
    {
        $this->actingAs($this->akun(Peran::Staf));

        Livewire::test(AkunIndex::class)
            ->call('baru')
            ->set('name', 'Dosen Baru')->set('username', '1990123')->set('email', 'd@example.com')
            ->set('roles', ['dosen'])
            ->call('simpan')
            ->assertHasNoErrors()
            ->assertSet('sandiUntuk', '1990123');

        $u = User::where('username', '1990123')->first();
        $this->assertTrue($u->hasRole('dosen'));
        $this->assertTrue($u->must_change_password);
    }

    public function test_staf_tidak_bisa_memberi_peran_admin_atau_mengubah_admin(): void
    {
        $admin = $this->akun(Peran::Admin);
        $this->actingAs($this->akun(Peran::Staf));

        Livewire::test(AkunIndex::class)
            ->call('baru')
            ->set('name', 'X')->set('username', 'x1')->set('roles', ['admin'])
            ->call('simpan')
            ->assertHasErrors('roles.0');

        Livewire::test(AkunIndex::class)->call('edit', $admin->id)->assertForbidden();
    }

    public function test_impor_csv_mahasiswa_membuat_akun(): void
    {
        $this->actingAs($this->akun(Peran::Staf));
        $csv = "nim;nama;angkatan;nip_pa;sks_lulus;ipk;status;email;hp\nG1A022001;Ani;2022;;120;3.5;aktif;ani@example.com;\nG1A022002;Budi;2022;999;100;3,0;aktif;;\n;Tanpa NIM;2022;;;;;;\n";
        $file = UploadedFile::fake()->createWithContent('mhs.csv', $csv);

        Livewire::test(MahasiswaIndex::class)->set('csv', $file)->call('impor')
            ->assertSet('hasilImpor.dibuat', 2);

        $ani = Mahasiswa::where('nim', 'G1A022001')->first();
        $this->assertNotNull($ani->user);
        $this->assertTrue($ani->user->hasRole('mahasiswa'));
        $this->assertSame(120, $ani->sks_lulus);
        $this->assertSame('3.00', Mahasiswa::where('nim', 'G1A022002')->value('ipk'));
    }
}
