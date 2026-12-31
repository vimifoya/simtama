<?php

namespace Tests\Feature;

use App\Enums\Peran;
use App\Livewire\Pengaturan\Penyimpanan;
use App\Models\AkunDrive;
use App\Models\Setting;
use App\Models\User;
use App\Services\PenyimpananBerkas;
use App\Support\KlienGoogle;
use App\Support\KredensialPenyimpanan;
use App\Support\Pengaturan;
use Database\Seeders\PeranIzinSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class KredensialPenyimpananTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PeranIzinSeeder::class);
        config(['filesystems.disks.s3.bucket' => null, 'filesystems.disks.s3.key' => null]);
    }

    protected function admin(): User
    {
        return tap(User::factory()->create())->syncRoles([Peran::Admin->value]);
    }

    public function test_admin_mengisi_kredensial_tersimpan_terenkripsi_dan_diterapkan(): void
    {
        $this->actingAs($this->admin());

        Livewire::test(Penyimpanan::class)
            ->call('bukaKredensial', 's3')
            ->set('isian.region', 'auto')
            ->set('isian.bucket', 'simtama')
            ->set('isian.key', 'AKID')
            ->set('isian.secret', 'RAHASIA')
            ->call('simpanKredensial')
            ->assertHasNoErrors()
            ->assertSet('ubah', null)
            ->assertDontSee('RAHASIA');

        $mentah = Setting::find('penyimpanan.kredensial.s3')->value;
        $this->assertStringNotContainsString('RAHASIA', $mentah);
        $this->assertSame('RAHASIA', json_decode(Crypt::decryptString($mentah), true)['secret']);

        app()->forgetScopedInstances();
        app(PenyimpananBerkas::class);
        $this->assertSame('simtama', config('filesystems.disks.s3.bucket'));
        $this->assertFalse(app(PenyimpananBerkas::class)->sudahDiuji('s3'));
    }

    public function test_rahasia_kosong_mempertahankan_nilai_lama_dan_validasi(): void
    {
        $this->actingAs($this->admin());
        $k = app(KredensialPenyimpanan::class);
        $k->simpan('s3', ['region' => 'auto', 'bucket' => 'b1', 'key' => 'AK', 'secret' => 'SK-LAMA']);

        Livewire::test(Penyimpanan::class)
            ->call('bukaKredensial', 's3')
            ->assertSet('isian.bucket', 'b1')
            ->assertNotSet('isian.secret', 'SK-LAMA')
            ->set('isian.bucket', 'b2')
            ->call('simpanKredensial')
            ->assertHasNoErrors()
            ->call('bukaKredensial', 's3')
            ->set('isian.bucket', '')
            ->call('simpanKredensial')
            ->assertHasErrors('isian.bucket');

        $isi = app(KredensialPenyimpanan::class)->ambil('s3');
        $this->assertSame(['b2', 'SK-LAMA'], [$isi['bucket'], $isi['secret']]);
    }

    public function test_drive_wajib_akun_lolos_uji_sebelum_dipakai(): void
    {
        $this->actingAs($this->admin());
        KlienGoogle::simpan('1-abc.apps.googleusercontent.com', 'rahasia');
        AkunDrive::create(['email' => 'prodi@gmail.com', 'refresh_token' => 'rt', 'folder_id' => 'F1', 'kuota_batas' => 100 * 1048576]);
        Storage::fake('gdrive_1');

        Livewire::test(Penyimpanan::class)
            ->set('diskAktif', 'gdrive')
            ->call('simpan')
            ->assertHasErrors('diskAktif');

        Livewire::test(Penyimpanan::class)
            ->call('uji', 'gdrive')
            ->assertSet('hasilUji.gdrive.ok', true)
            ->set('diskAktif', 'gdrive')
            ->call('simpan')
            ->assertHasNoErrors();
        $this->assertSame('gdrive', app(Pengaturan::class)->get('penyimpanan.disk_aktif'));
    }

    public function test_app_key_berganti_kredensial_diabaikan_dengan_peringatan(): void
    {
        app(Pengaturan::class)->set(['penyimpanan.kredensial.s3' => 'bukan-sandi-valid']);
        $k = app(KredensialPenyimpanan::class);

        $this->assertSame([], $k->ambil('s3'));
        $this->assertStringContainsString('APP_KEY', $k->galat('s3'));
    }

    public function test_hapus_kredensial_kembali_ke_env(): void
    {
        config(['filesystems.disks.s3.bucket' => 'DARI-ENV']);
        $k = app(KredensialPenyimpanan::class);
        $k->simpan('s3', ['region' => 'auto', 'bucket' => 'DARI-SISTEM', 'key' => 'K', 'secret' => 'S']);
        $this->assertSame('DARI-SISTEM', config('filesystems.disks.s3.bucket'));

        $k->hapus('s3');
        $this->assertSame('DARI-ENV', config('filesystems.disks.s3.bucket'));
        $this->assertNull(Setting::find('penyimpanan.kredensial.s3')?->value);
    }
}
