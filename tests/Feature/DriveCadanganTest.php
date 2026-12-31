<?php

namespace Tests\Feature;

use App\Enums\Izin;
use App\Enums\Peran;
use App\Listeners\CatatLogSistem;
use App\Livewire\Admin\Kesehatan;
use App\Livewire\Pengaturan\Aturan;
use App\Livewire\Pengaturan\Penyimpanan;
use App\Models\AkunDrive;
use App\Models\Cadangan;
use App\Models\Mahasiswa;
use App\Models\User;
use App\Services\CadanganDatabase;
use App\Services\LayananDrive;
use App\Services\PenyimpananBerkas;
use App\Support\KlienGoogle;
use App\Support\Pengaturan;
use App\Support\Tugas;
use Database\Seeders\PeranIzinSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as GoogleUser;
use Livewire\Livewire;
use Mockery;
use Tests\TestCase;
use ZipArchive;

class DriveCadanganTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PeranIzinSeeder::class);
        $this->admin = tap(User::factory()->create())->syncRoles([Peran::Admin->value]);
        KlienGoogle::simpan('1-abc.apps.googleusercontent.com', 'rahasia');
        @mkdir(storage_path('app/cadangan'), 0775, true);
        array_map('unlink', glob(storage_path('app/cadangan/*.zip')) ?: []);
    }

    protected function akun(string $email, int $batasMb, float $pakaiMb, int $urutan): AkunDrive
    {
        $a = AkunDrive::create([
            'email' => $email, 'refresh_token' => 'rt-'.$email, 'folder_id' => 'F-'.$email, 'urutan' => $urutan,
            'kuota_batas' => $batasMb * 1048576, 'kuota_pakai' => (int) ($pakaiMb * 1048576), 'diuji_at' => now(),
        ]);
        Storage::fake($a->disk());

        return $a;
    }

    public function test_unggahan_bergiliran_dan_jatuh_ke_server_saat_semua_penuh(): void
    {
        Storage::fake('berkas_lokal');
        $a1 = $this->akun('satu@gmail.com', 10, 8.9, 1);
        $a2 = $this->akun('dua@gmail.com', 10, 0, 2);
        app(Pengaturan::class)->set(['penyimpanan.disk_aktif' => 'gdrive', 'drive.ambang' => 90]);
        $s = app(PenyimpananBerkas::class);

        $u = User::factory()->create();
        $m = Mahasiswa::create(['nim' => 'G1A022001', 'nama' => 'Andi', 'angkatan' => 2022, 'status' => 'aktif', 'user_id' => $u->id]);

        // Akun 1 belum penuh untuk berkas kecil.
        $b1 = $s->simpan(UploadedFile::fake()->create('a.pdf', 50), 'ujian', $m);
        $this->assertSame($a1->disk(), $b1->disk);
        $this->assertStringStartsWith('berkas/2022/G1A022001/ujian/', $b1->path);
        Storage::disk($a1->disk())->assertExists($b1->path);
        $this->assertGreaterThan(8.9 * 1048576, $a1->fresh()->kuota_pakai);

        // Berkas yang membuat akun 1 melewati 90% → akun 2.
        $b2 = $s->simpan(UploadedFile::fake()->create('b.pdf', 300), 'ujian', $m);
        $this->assertSame($a2->disk(), $b2->disk);

        // Akun 2 dikeluarkan dari giliran, akun 1 penuh → disimpan di server + admin dikabari.
        $a2->update(['giliran' => false]);
        $a1->update(['kuota_pakai' => 9.5 * 1048576]);
        $b3 = $s->simpan(UploadedFile::fake()->create('c.pdf', 10), 'ujian', $m);
        $this->assertSame('berkas_lokal', $b3->disk);
        $this->assertTrue($this->admin->notifications()->where('data->judul', 'Unggahan disimpan di server')->exists());

        // Berkas lama tetap dibaca dari akun asalnya.
        $this->assertTrue($b1->fresh()->storage()->exists($b1->path));

        // Hapus berkas mengurangi pemakaian akun.
        $sebelum = $a2->fresh()->kuota_pakai;
        $s->hapus($b2);
        $this->assertLessThan($sebelum, $a2->fresh()->kuota_pakai);
    }

    public function test_akun_bermasalah_dilewati_dan_tidak_bisa_diputus_bila_ada_berkas(): void
    {
        $a1 = $this->akun('satu@gmail.com', 15000, 1, 1);
        $a2 = $this->akun('dua@gmail.com', 15000, 1, 2);
        $a1->update(['galat' => 'Izin dicabut']);
        $this->assertSame($a2->id, app(LayananDrive::class)->akunUnggah()->id);

        app(Pengaturan::class)->set(['penyimpanan.disk_aktif' => 'gdrive']);
        app(PenyimpananBerkas::class)->simpan(UploadedFile::fake()->create('a.pdf', 5), 'uji');

        $this->actingAs($this->admin);
        Livewire::test(Penyimpanan::class)
            ->assertSee('dua@gmail.com')->assertSee('Sedang dipakai')->assertSee('Bermasalah')
            ->call('putuskan', $a2->id)
            ->assertSet('hasilUji.akun'.$a2->id.'.ok', false)
            ->call('geser', $a2->id, -1)
            ->call('giliran', $a1->id);
        $this->assertTrue(AkunDrive::whereKey($a2->id)->exists());
        $this->assertSame(1, $a2->fresh()->urutan);
        $this->assertFalse($a1->fresh()->giliran);
    }

    public function test_menghubungkan_akun_google_lewat_oauth(): void
    {
        $this->actingAs($this->admin);
        $this->get(route('pengaturan.penyimpanan'))->assertOk()->assertSee('Hubungkan akun Google');

        $g = (new GoogleUser)->map(['id' => 'sub', 'email' => 'Prodi.Inf@Gmail.com', 'name' => 'Prodi']);
        $g->setRefreshToken('rt-baru')->setApprovedScopes(['openid', 'https://www.googleapis.com/auth/drive.file']);
        $driver = Mockery::mock();
        $driver->shouldReceive('redirectUrl')->andReturnSelf();
        $driver->shouldReceive('user')->once()->andReturn($g);
        Socialite::shouldReceive('driver')->with('google')->once()->andReturn($driver);

        Storage::fake('gdrive_1');
        $this->partialMock(LayananDrive::class, function ($m) {
            $m->shouldReceive('siapkanFolder')->once()->andReturnUsing(function (AkunDrive $a) {
                $a->update(['folder_id' => 'FOLDER']);

                return 'FOLDER';
            });
            $m->shouldReceive('cekKuota')->once()->andReturnUsing(function (AkunDrive $a) {
                $a->update(['kuota_batas' => 15 * 1073741824, 'kuota_pakai' => 1048576, 'kuota_dicek_at' => now()]);

                return $a;
            });
        });

        $this->get(route('drive.callback'))->assertRedirect(route('pengaturan.penyimpanan'));
        $a = AkunDrive::sole();
        $this->assertSame('prodi.inf@gmail.com', $a->email);
        $this->assertSame('rt-baru', $a->refresh_token);
        $this->assertStringNotContainsString('rt-baru', (string) \DB::table('akun_drive')->value('refresh_token'));
        $this->assertNotNull($a->diuji_at);
        $this->assertTrue(app(PenyimpananBerkas::class)->diskSiap('gdrive'));
    }

    public function test_izin_drive_tidak_dicentang_ditolak(): void
    {
        $this->actingAs($this->admin);
        $g = (new GoogleUser)->map(['id' => 'sub', 'email' => 'x@gmail.com']);
        $g->setRefreshToken('rt')->setApprovedScopes(['openid', 'email']);
        $driver = Mockery::mock();
        $driver->shouldReceive('redirectUrl')->andReturnSelf();
        $driver->shouldReceive('user')->andReturn($g);
        Socialite::shouldReceive('driver')->andReturn($driver);

        $this->get(route('drive.callback'))->assertSessionHas('status', fn ($s) => str_contains($s, 'tidak dicentang'));
        $this->assertSame(0, AkunDrive::count());
    }

    public function test_cadangan_database_bersandi_disalin_ke_drive_dan_dipangkas(): void
    {
        $a = $this->akun('satu@gmail.com', 15000, 1, 1);
        app(Pengaturan::class)->set(['cadangan.simpan' => 2]);
        CadanganDatabase::aturSandi('sandi-rahasia-1');
        $layanan = app(CadanganDatabase::class);

        $c = $layanan->buat(false, $this->admin);
        $this->assertSame('ok', $c->status, (string) $c->pesan);
        $this->assertTrue($c->bersandi);
        $this->assertSame($a->disk(), $c->disk);
        Storage::disk($a->disk())->assertExists('backup/'.$c->nama);

        $zip = new ZipArchive;
        $this->assertTrue($zip->open(storage_path('app/'.$c->lokal)));
        $nama = $zip->getNameIndex(0);
        $this->assertFalse($zip->getFromIndex(0)); // tanpa sandi tidak terbaca
        $zip->setPassword('sandi-rahasia-1');
        $sql = $zip->getFromName($nama);
        $zip->close();
        $this->assertStringContainsString('CREATE TABLE', $sql);
        $this->assertStringContainsString('INSERT INTO "users"', $sql);
        $this->assertStringNotContainsString('INSERT INTO "sessions"', $sql);

        // Unduh oleh admin.
        $this->actingAs($this->admin)->get(route('pengaturan.cadangan.unduh', $c))->assertOk()->assertDownload($c->nama);

        // Hanya 2 terakhir yang disimpan.
        $this->travel(1)->seconds();
        $layanan->buat(true);
        $this->travel(1)->seconds();
        $layanan->buat(true);
        $this->assertSame(2, Cadangan::where('status', 'ok')->count());
        $this->assertFalse(Cadangan::whereKey($c->id)->exists());
        $this->assertFileDoesNotExist(storage_path('app/'.$c->lokal));
        Storage::disk($a->disk())->assertMissing('backup/'.$c->nama);

        // Otomatis dimatikan admin → tidak dibuat.
        app(Pengaturan::class)->set(['cadangan.aktif' => false]);
        $this->assertNull($layanan->otomatis());
    }

    public function test_tombol_cadangkan_dan_sandi_di_halaman(): void
    {
        $this->actingAs($this->admin);
        Livewire::test(Penyimpanan::class)
            ->assertSee('belum diisi')
            ->set('sandiCadangan', 'pendek')->call('simpanSandi')->assertHasErrors('sandiCadangan')
            ->set('sandiCadangan', 'sandi-panjang-sekali')->call('simpanSandi')->assertHasNoErrors()
            ->call('cadangkan')
            ->assertSee('server saja');
        $this->assertSame('sandi-panjang-sekali', CadanganDatabase::sandi());
        $this->assertSame(1, Cadangan::where('status', 'ok')->count());
    }

    public function test_kartu_pengaturan_tertanam_memakai_izin_halamannya(): void
    {
        $staf = User::factory()->create();
        $staf->givePermissionTo(Izin::KelolaUjian->value);
        $this->actingAs($staf);
        Livewire::test(Aturan::class, ['halaman' => 'seminar'])->assertOk();
        Livewire::test(Aturan::class, ['halaman' => 'akun'])->assertForbidden();
        Livewire::test(Aturan::class, ['halaman' => 'penyimpanan'])->assertForbidden();
    }

    public function test_halaman_kesehatan_sistem(): void
    {
        $dosen = User::factory()->create();
        $this->actingAs($dosen)->get(route('admin.kesehatan'))->assertForbidden();

        \DB::table('failed_jobs')->insert([
            'uuid' => 'uuid-1', 'connection' => 'database', 'queue' => 'default',
            'payload' => json_encode(['displayName' => 'Illuminate\\Notifications\\SendQueuedNotifications']),
            'exception' => "Swift transport gagal\n#0 trace", 'failed_at' => now(),
        ]);
        $this->assertGreaterThan(0, Tugas::masalahSistem());

        $this->actingAs($this->admin)->get(route('admin.kesehatan'))->assertOk()
            ->assertSee('Tugas terjadwal')->assertSee('Belum pernah')
            ->assertSee('Kirim notifikasi/email')->assertSee('Swift transport gagal')
            ->assertSee('Kesehatan sistem');

        Livewire::test(Kesehatan::class)
            ->call('cekKeutuhan')->assertSee('catatan utuh')
            ->call('buang', 'uuid-1');
        $this->assertSame(0, \DB::table('failed_jobs')->count());

        Cache::forever(CatatLogSistem::CRON_TERAKHIR, now()->toIso8601String());
        Livewire::test(Kesehatan::class)->assertSee('Berjalan normal');
    }
}
