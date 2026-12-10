<?php

namespace Tests\Feature;

use App\Enums\Peran;
use App\Livewire\Pengaturan\Penyimpanan;
use App\Models\Setting;
use App\Models\User;
use App\Services\PenyimpananBerkas;
use App\Support\KredensialPenyimpanan;
use App\Support\Pengaturan;
use Database\Seeders\PeranIzinSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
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
        config([
            'filesystems.disks.gdrive.serviceAccountJson' => null,
            'filesystems.disks.gdrive.refreshToken' => null,
            'filesystems.disks.gdrive.sharedDriveId' => null,
        ]);
    }

    protected function admin(): User
    {
        return tap(User::factory()->create())->syncRoles([Peran::Admin->value]);
    }

    protected function jsonSa(): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('kunci.json', json_encode([
            'type' => 'service_account',
            'client_email' => 'simtama@proyek.iam.gserviceaccount.com',
            'private_key' => "-----BEGIN PRIVATE KEY-----\nRAHASIA\n-----END PRIVATE KEY-----\n",
        ]));
    }

    public function test_admin_mengisi_kredensial_drive_tersimpan_terenkripsi_dan_diterapkan(): void
    {
        $this->actingAs($this->admin());

        Livewire::test(Penyimpanan::class)
            ->call('bukaKredensial', 'gdrive')
            ->assertSet('isian.folder', 'SIMTAMA')
            ->set('berkasSa', $this->jsonSa())
            ->set('isian.sharedDriveId', '0AbCdEf123')
            ->call('simpanKredensial')
            ->assertHasNoErrors()
            ->assertSet('ubah', null)
            ->assertSee('simtama@proyek.iam.gserviceaccount.com')
            ->assertDontSee('RAHASIA');

        $mentah = Setting::find('penyimpanan.kredensial.gdrive')->value;
        $this->assertStringNotContainsString('RAHASIA', $mentah);
        $this->assertStringNotContainsString('0AbCdEf123', $mentah);
        $this->assertSame('0AbCdEf123', json_decode(Crypt::decryptString($mentah), true)['sharedDriveId']);

        // Request baru: config filesystems ditimpa dari pengaturan.
        app()->forgetScopedInstances();
        $s = app(PenyimpananBerkas::class);
        $this->assertTrue($s->diskSiap('gdrive'));
        $this->assertSame('0AbCdEf123', config('filesystems.disks.gdrive.sharedDriveId'));
        $this->assertSame('service_account', config('filesystems.disks.gdrive.serviceAccountJson.type'));
        $this->assertFalse($s->sudahDiuji('gdrive'));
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
            ->assertHasNoErrors();

        $isi = app(KredensialPenyimpanan::class)->ambil('s3');
        $this->assertSame(['b2', 'SK-LAMA'], [$isi['bucket'], $isi['secret']]);

        Livewire::test(Penyimpanan::class)
            ->call('bukaKredensial', 'gdrive')
            ->set('berkasSa', UploadedFile::fake()->createWithContent('x.json', '{"type":"user"}'))
            ->call('simpanKredensial')
            ->assertHasErrors('berkasSa')
            ->set('berkasSa', $this->jsonSa())
            ->call('simpanKredensial')
            ->assertHasErrors('isian.sharedDriveId');
    }

    public function test_disk_baru_wajib_lolos_uji_sebelum_dipakai(): void
    {
        $this->actingAs($this->admin());
        app(KredensialPenyimpanan::class)->simpan('gdrive', ['serviceAccountJson' => ['type' => 'service_account'], 'sharedDriveId' => 'X1']);
        app()->forgetScopedInstances();

        Livewire::test(Penyimpanan::class)
            ->set('diskAktif', 'gdrive')
            ->call('simpan')
            ->assertHasErrors('diskAktif');

        Storage::fake('gdrive');
        Livewire::test(Penyimpanan::class)
            ->call('uji', 'gdrive')
            ->assertSet('hasilUji.gdrive.ok', true)
            ->set('diskAktif', 'gdrive')
            ->call('simpan')
            ->assertHasNoErrors();
        $this->assertSame('gdrive', app(Pengaturan::class)->get('penyimpanan.disk_aktif'));

        // Disk aktif tidak bisa dihapus kredensialnya.
        Livewire::test(Penyimpanan::class)->call('hapusKredensial', 'gdrive')->assertHasErrors('diskAktif');
    }

    public function test_app_key_berganti_kredensial_diabaikan_dengan_peringatan(): void
    {
        app(Pengaturan::class)->set(['penyimpanan.kredensial.gdrive' => 'bukan-sandi-valid']);
        $k = app(KredensialPenyimpanan::class);

        $this->assertSame([], $k->ambil('gdrive'));
        $this->assertStringContainsString('APP_KEY', $k->galat('gdrive'));
        $this->assertFalse(app(PenyimpananBerkas::class)->diskSiap('gdrive'));
    }

    public function test_hapus_kredensial_kembali_ke_env(): void
    {
        config(['filesystems.disks.gdrive.sharedDriveId' => 'DARI-ENV']);
        $k = app(KredensialPenyimpanan::class);
        $k->simpan('gdrive', ['serviceAccountJson' => ['type' => 'service_account'], 'sharedDriveId' => 'DARI-SISTEM']);
        $this->assertSame('DARI-SISTEM', config('filesystems.disks.gdrive.sharedDriveId'));

        $k->hapus('gdrive');
        $this->assertSame('DARI-ENV', config('filesystems.disks.gdrive.sharedDriveId'));
        $this->assertNull(Setting::find('penyimpanan.kredensial.gdrive')?->value);
    }
}
