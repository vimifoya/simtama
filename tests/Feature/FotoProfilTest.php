<?php

namespace Tests\Feature;

use App\Enums\Peran;
use App\Models\Berkas;
use App\Models\Dosen;
use App\Models\Mahasiswa;
use App\Models\User;
use App\Services\AktivasiAkun;
use App\Services\FotoProfil;
use Database\Seeders\PeranIzinSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

/** Foto profil: wajib mahasiswa, opsional peran lain, selalu dikompres server. */
class FotoProfilTest extends TestCase
{
    use RefreshDatabase;

    public static function dataUrl(int $w = 1600, int $h = 1200, string $jenis = 'png'): string
    {
        $im = imagecreatetruecolor($w, $h);
        for ($i = 0; $i < 400; $i++) { // isi acak agar ukurannya realistis
            imagefilledellipse($im, random_int(0, $w), random_int(0, $h), random_int(20, 300), random_int(20, 300), random_int(0, 0xFFFFFF));
        }
        ob_start();
        $jenis === 'png' ? imagepng($im) : imagejpeg($im, null, 100);

        return 'data:image/'.$jenis.';base64,'.base64_encode((string) ob_get_clean());
    }

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake(config('simtama.disk_default'));
        config(['simtama.foto_wajib_mahasiswa' => true]);
        $this->seed(PeranIzinSeeder::class);
    }

    private function mahasiswa(): User
    {
        $u = User::factory()->create(['must_change_password' => false]);
        $u->assignRole(Peran::Mahasiswa->value);
        Mahasiswa::create(['nim' => 'G1A024009', 'nama' => $u->name, 'angkatan' => 2024, 'status' => 'aktif', 'user_id' => $u->id]);

        return $u;
    }

    public function test_foto_dikompres_menjadi_jpeg_persegi_kecil(): void
    {
        $masuk = self::dataUrl();
        $jpeg = app(FotoProfil::class)->olah($masuk);
        [$w, $h, $tipe] = getimagesizefromstring($jpeg);
        $this->assertSame([600, 600, IMAGETYPE_JPEG], [$w, $h, $tipe]);
        $this->assertLessThan(strlen($masuk), strlen($jpeg));
        $this->assertLessThan(120 * 1024, strlen($jpeg));
    }

    public function test_bukan_gambar_ditolak(): void
    {
        $this->expectException(ValidationException::class);
        app(FotoProfil::class)->olah('data:image/png;base64,'.base64_encode('<?php echo 1;'));
    }

    public function test_mahasiswa_tanpa_foto_diarahkan_ke_profil_dosen_tidak(): void
    {
        $m = $this->mahasiswa();
        $this->actingAs($m)->get(route('dashboard'))->assertRedirect(route('profile.edit'));
        $this->actingAs($m)->get(route('profile.edit'))->assertOk()->assertSee('Unggah foto profil dulu');

        $d = User::factory()->create(['must_change_password' => false]);
        $d->assignRole(Peran::Staf->value);
        $this->actingAs($d)->get(route('dashboard'))->assertOk();
    }

    public function test_unggah_ganti_tampil_dan_hapus(): void
    {
        $m = $this->mahasiswa();
        $this->actingAs($m)->post(route('profile.foto'), ['foto' => self::dataUrl()])->assertRedirect(route('profile.edit'));
        $m->refresh();
        $lama = $m->foto;
        $this->assertNotNull($lama);
        $this->assertSame('image/jpeg', $lama->mime);
        $this->actingAs($m)->get(route('dashboard'))->assertOk();
        $this->actingAs($m)->get(route('foto.show', $lama->uuid))->assertOk()->assertHeader('Content-Type', 'image/jpeg');

        // Ganti: berkas lama dibuang.
        $this->actingAs($m)->post(route('profile.foto'), ['foto' => self::dataUrl(800, 800, 'jpeg')]);
        $this->assertNotSame($lama->id, $m->refresh()->foto_id);
        $this->assertNull(Berkas::withTrashed()->find($lama->id));
        Storage::disk($lama->disk)->assertMissing($lama->path);
        $this->actingAs($m)->get(route('foto.show', $lama->uuid))->assertNotFound();

        // Mahasiswa tidak boleh menghapus; peran lain boleh.
        $this->actingAs($m)->delete(route('profile.foto.hapus'))->assertForbidden();
        $s = User::factory()->create(['must_change_password' => false]);
        $s->assignRole(Peran::Staf->value);
        $this->actingAs($s)->post(route('profile.foto'), ['foto' => self::dataUrl(300, 500)]);
        $this->assertNotNull($s->refresh()->foto_id);
        $this->actingAs($s)->delete(route('profile.foto.hapus'))->assertRedirect(route('profile.edit'));
        $this->assertNull($s->refresh()->foto_id);
    }

    public function test_aktivasi_wajib_foto_dan_foto_rusak_tidak_menghabiskan_aktivasi(): void
    {
        Mahasiswa::create(['nim' => 'G1A024010', 'nama' => 'Dewi', 'angkatan' => 2024, 'status' => 'aktif', 'tgl_lahir' => '2006-02-03']);
        $a = app(AktivasiAkun::class);
        $a->mulai();
        $this->get(route('aktivasi', $a->kode()))->assertOk()->assertSee('Foto profil');
        $pa = Dosen::query()->create(['nama' => 'Dosen PA', 'homebase' => true]);
        $isi = ['nim' => 'G1A024010', 'nama' => 'Dewi', 'email' => 'dewi@mhs.test', 'dosen_pa_id' => $pa->id, 'bukti' => '2006-02-03', 'password' => 'rahasia123', 'password_confirmation' => 'rahasia123'];

        $this->post(route('aktivasi.store'), $isi)->assertSessionHasErrors('foto');
        $this->post(route('aktivasi.store'), $isi + ['foto' => 'data:image/png;base64,AAAA'])->assertSessionHasErrors('foto');
        $this->assertNull(Mahasiswa::where('nim', 'G1A024010')->first()->user_id);

        $this->post(route('aktivasi.store'), $isi + ['foto' => self::dataUrl()])->assertRedirect(route('login'));
        $this->assertNotNull(Mahasiswa::where('nim', 'G1A024010')->first()->user->foto_id);
    }

    public function test_staf_mengganti_foto_akun_lain_dan_tampil_di_data_master(): void
    {
        $m = $this->mahasiswa();
        $staf = User::factory()->create(['must_change_password' => false]);
        $staf->assignRole(Peran::Staf->value);
        $admin = User::factory()->create(['must_change_password' => false]);
        $admin->assignRole(Peran::Admin->value);

        $this->actingAs($staf)->get(route('akun.foto', $m))->assertOk()->assertSee($m->name);
        $this->actingAs($staf)->post(route('akun.foto.simpan', $m), ['foto' => self::dataUrl(500, 500)])->assertRedirect(route('akun.foto', $m));
        $m->refresh();
        $this->assertNotNull($m->foto_id);
        $this->assertSame($staf->id, $m->foto->diunggah_oleh);
        $this->assertDatabaseHas('log_sistem', ['aksi' => 'ganti_foto', 'user_id' => $staf->id]);
        $this->actingAs($m)->get(route('akun.foto', $staf))->assertForbidden();

        $this->actingAs($staf)->get(route('master.mahasiswa'))->assertOk()->assertSee(route('foto.show', $m->foto->uuid), false)->assertSee(route('akun.foto', $m), false);

        // Staf tidak bisa mengubah foto admin; admin bisa.
        $this->actingAs($staf)->get(route('akun.foto', $admin))->assertForbidden();
        $this->actingAs($admin)->post(route('akun.foto.simpan', $admin), ['foto' => self::dataUrl(300, 300)])->assertRedirect();

        $this->actingAs($staf)->delete(route('akun.foto.hapus', $m))->assertRedirect();
        $this->assertNull($m->refresh()->foto_id);
    }
}
