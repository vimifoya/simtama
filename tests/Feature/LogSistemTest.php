<?php

namespace Tests\Feature;

use App\Enums\Peran;
use App\Livewire\Admin\LogSistem as Halaman;
use App\Models\LogSistem;
use App\Models\Pengumuman;
use App\Models\User;
use App\Support\Pengaturan;
use Database\Seeders\PeranIzinSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class LogSistemTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['simtama.log_model' => true]);
        $this->seed(PeranIzinSeeder::class);
    }

    private function akun(Peran $peran, array $isi = []): User
    {
        $u = User::factory()->create($isi);
        $u->assignRole($peran->value);

        return $u;
    }

    public function test_login_gagal_dan_berhasil_tercatat_tanpa_sandi(): void
    {
        $u = $this->akun(Peran::Staf, ['username' => 'stafprodi', 'password' => 'rahasia123']);
        $this->post('/login', ['login' => 'stafprodi', 'password' => 'salah-sekali']);
        $this->post('/login', ['login' => 'stafprodi', 'password' => 'rahasia123']);

        $this->assertTrue(LogSistem::query()->where('aksi', 'login_gagal')->exists());
        $this->assertTrue(LogSistem::query()->where('aksi', 'login')->where('user_id', $u->id)->exists());
        $this->assertStringNotContainsString('salah-sekali', LogSistem::query()->pluck('data')->toJson());
        $this->assertStringNotContainsString('rahasia123', LogSistem::query()->get()->toJson());
    }

    public function test_perubahan_model_dan_pengaturan_tercatat_sebelum_sesudah(): void
    {
        $admin = $this->akun(Peran::Admin);
        $this->actingAs($admin);
        $p = Pengumuman::query()->create(['judul' => 'Jadwal Sempro', 'slug' => 'jadwal-sempro', 'isi' => 'Isi', 'dibuat_oleh' => $admin->id]);
        $p->update(['judul' => 'Jadwal Sempro Mei']);
        app(Pengaturan::class)->set(['bimbingan.min_log' => 8, 'aktivasi.rahasia' => 'abc123']);

        $ubah = LogSistem::query()->where('subjek_type', $p->getMorphClass())->where('aksi', 'ubah')->first();
        $this->assertSame(['judul' => 'Jadwal Sempro'], $ubah->sebelum);
        $this->assertSame(['judul' => 'Jadwal Sempro Mei'], $ubah->sesudah);
        $this->assertSame('admin', $ubah->peran);

        $set = LogSistem::query()->where('modul', 'pengaturan')->latest('id')->first();
        $this->assertSame(10, $set->sebelum['bimbingan.min_log']);
        $this->assertSame(8, $set->sesudah['bimbingan.min_log']);
        $this->assertSame('••••', $set->sesudah['aktivasi.rahasia']);
    }

    public function test_log_tidak_bisa_diubah_dihapus_dan_keutuhan_terdeteksi(): void
    {
        $admin = $this->akun(Peran::Admin);
        $this->actingAs($admin);
        LogSistem::catat('admin', 'ubah', 'Satu');
        $dua = LogSistem::catat('admin', 'ubah', 'Dua');
        LogSistem::catat('admin', 'ubah', 'Tiga');

        $this->assertNull(LogSistem::cekKeutuhan()['rusak']);
        $this->expectException(\LogicException::class);
        try {
            $dua->update(['keterangan' => 'Diubah']);
        } finally {
            DB::table('log_sistem')->where('id', $dua->id)->update(['keterangan' => 'Diubah diam-diam']);
            $this->assertSame($dua->id, LogSistem::cekKeutuhan()['rusak']);
            $this->expectException(\LogicException::class);
            LogSistem::query()->find($dua->id)->delete();
        }
    }

    public function test_halaman_hanya_admin_dengan_cari_filter_dan_csv(): void
    {
        $admin = $this->akun(Peran::Admin);
        $staf = $this->akun(Peran::Staf);
        $this->actingAs($staf)->get(route('admin.log-sistem'))->assertForbidden();

        $this->actingAs($admin);
        LogSistem::catat('ujian', 'ubah', 'Jadwal Sempro G1A021009 dipindah');
        LogSistem::catat('akun', 'buat', 'Akun baru dibuat');

        $this->get(route('admin.log-sistem'))->assertOk()->assertSee('Jadwal Sempro G1A021009');
        Livewire::test(Halaman::class)->set('q', 'G1A021009')->assertSee('dipindah')->assertDontSee('Akun baru dibuat')
            ->set('q', '')->set('modul', 'akun')->assertSee('Akun baru dibuat')->assertDontSee('dipindah')
            ->call('cekKeutuhan')->assertSee('Log utuh');
        $csv = $this->get(route('admin.log-sistem.csv', ['modul' => 'ujian']))->assertOk()->streamedContent();
        $this->assertStringContainsString('G1A021009', $csv);
        $this->assertStringNotContainsString('Akun baru dibuat', $csv);
    }
}
