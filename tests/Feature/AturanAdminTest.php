<?php

namespace Tests\Feature;

use App\Enums\Peran;
use App\Livewire\Pengaturan\Aturan;
use App\Models\Dosen;
use App\Models\LogSistem;
use App\Models\User;
use App\Support\Pengaturan;
use Database\Seeders\PeranIzinSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AturanAdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PeranIzinSeeder::class);
    }

    private function akun(Peran $peran): User
    {
        $u = User::factory()->create();
        $u->assignRole($peran->value);

        return $u;
    }

    public function test_halaman_pengaturan_baru_hanya_admin(): void
    {
        $admin = $this->akun(Peran::Admin);
        foreach (['pengaturan.akademik', 'pengaturan.judul', 'pengaturan.akun', 'pengaturan.nilai', 'pengaturan.umum'] as $r) {
            $this->actingAs($admin)->get(route($r))->assertOk();
        }
        $this->actingAs($this->akun(Peran::Staf))->get(route('pengaturan.judul'))->assertForbidden();
    }

    public function test_simpan_validasi_kembalikan_dan_tercatat(): void
    {
        $this->actingAs($this->akun(Peran::Admin));
        $d = Dosen::query()->create(['nama' => 'Dosen Uji', 'nip' => 'N99', 'homebase' => true, 'jabatan' => 'lektor', 'aktif' => true]);

        Livewire::test(Aturan::class, ['halaman' => 'akademik'])
            ->set('nilai.kbk__daftar', "Rekayasa Perangkat Lunak\nData Science\n\nData Science")
            ->call('simpan', 'kbk')->assertHasNoErrors();
        $this->assertSame(['Rekayasa Perangkat Lunak', 'Data Science'], pengaturan('kbk.daftar'));

        $c = Livewire::test(Aturan::class, ['halaman' => 'judul'])
            ->set('nilai.kuota__pu', 12)->set('tambahDosen', (string) $d->id)->call('tambahBaris', 'kuota.pengecualian')
            ->set('nilai.kuota__pengecualian.0.pp', '0')
            ->call('simpan', 'kuota')->assertHasNoErrors();
        $this->assertSame(12, pengaturan('kuota.pu'));
        $this->assertSame([(string) $d->id => ['pu' => null, 'pp' => 0]], app(Pengaturan::class)->get('kuota.pengecualian'));
        $this->assertTrue(LogSistem::query()->where('modul', 'pengaturan')->where('keterangan', 'like', '%kuota.pu%')->exists());

        $c->set('nilai.kemiripan__ambang', 60)->set('nilai.kemiripan__merah', 50)->call('simpan', 'judul')->assertHasErrors('nilai.kemiripan__merah');
        $c->call('kembalikan', 'kuota');
        app(Pengaturan::class)->flush();
        $this->assertSame(30, pengaturan('kuota.pu'));

        // Bobot nilai akhir wajib 100%.
        Livewire::test(Aturan::class, ['halaman' => 'nilai'])
            ->set('nilai.nilai_akhir__bobot.reguler.sempro', 50)->call('simpan', 'nilai_akhir')->assertHasErrors('nilai.nilai_akhir__bobot')
            ->set('nilai.nilai_akhir__bobot.reguler.sempro', 20)->set('nilai.rubrik.sempro.0.bobot', 30)->call('simpan', 'rubrik')->assertHasNoErrors();
        $this->assertSame(30, pengaturan('rubrik')['sempro'][0]['bobot']);
    }

    public function test_mode_pemeliharaan_hanya_admin(): void
    {
        $staf = $this->akun(Peran::Staf);
        $admin = $this->akun(Peran::Admin);
        app(Pengaturan::class)->set(['pemeliharaan.aktif' => true, 'pemeliharaan.pesan' => 'Pembaruan server malam ini']);

        $this->get('/')->assertStatus(503)->assertSee('Pembaruan server malam ini');
        $this->get(route('login'))->assertOk();
        $this->actingAs($staf)->get(route('dashboard'))->assertStatus(503);
        $this->actingAs($admin)->get(route('dashboard'))->assertOk()->assertSee('Mode pemeliharaan aktif');
    }
}
