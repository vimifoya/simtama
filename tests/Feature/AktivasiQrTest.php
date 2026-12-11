<?php

namespace Tests\Feature;

use App\Enums\Peran;
use App\Livewire\Master\MahasiswaIndex;
use App\Livewire\Staf\Aktivasi;
use App\Models\Mahasiswa;
use App\Models\User;
use App\Services\AktivasiAkun;
use App\Support\Pengaturan;
use Database\Seeders\PeranIzinSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

/** Aktivasi akun mahasiswa mandiri lewat QR di layar prodi. */
class AktivasiQrTest extends TestCase
{
    use RefreshDatabase;

    protected User $staf;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake(config('simtama.disk_default'));
        $this->seed(PeranIzinSeeder::class);
        $this->staf = User::factory()->create();
        $this->staf->assignRole(Peran::Staf->value);

        // Impor tanpa membuat akun, dengan data verifikasi.
        $csv = "nim;nama;angkatan;status;tgl_lahir;nik\nG1A024001;Ani;2024;aktif;17/05/2006;1771 0123 4567 8901\nG1A024002;Budi;2024;aktif;;\nG1A024003;Cici;2024;cuti;2006-01-01;\n";
        Livewire::actingAs($this->staf)->test(MahasiswaIndex::class)->set('akunSaatImpor', false)
            ->set('csv', UploadedFile::fake()->createWithContent('m.csv', $csv))->call('impor')->assertSet('hasilImpor.dibuat', 3);
    }

    private function kirim(array $data)
    {
        return $this->post(route('aktivasi.store'), $data + ['password' => 'rahasia123', 'password_confirmation' => 'rahasia123', 'foto' => FotoProfilTest::dataUrl()]);
    }

    public function test_impor_menyimpan_data_verifikasi_tanpa_akun(): void
    {
        $ani = Mahasiswa::where('nim', 'G1A024001')->first();
        $this->assertNull($ani->user_id);
        $this->assertSame('2006-05-17', $ani->tgl_lahir->toDateString());
        $this->assertSame('8901', $ani->nik4);
    }

    public function test_alur_aktivasi_lewat_qr(): void
    {
        $this->actingAs($this->staf)->get(route('kelola.aktivasi'))->assertOk()->assertSee('Sesi aktivasi belum dimulai');
        Livewire::actingAs($this->staf)->test(Aktivasi::class)->call('mulai')->assertSee('Sesi berjalan');
        $a = app(AktivasiAkun::class);
        $kode = $a->kode();
        Auth::logout();

        // QR palsu ditolak dan formulir tidak bisa dikirim tanpa memindai.
        $this->get(route('aktivasi', 'palsu'))->assertOk()->assertSee('kedaluwarsa');
        $this->kirim(['nim' => 'G1A024001', 'bukti' => '2006-05-17'])->assertSessionHasErrors('nim');

        $this->get(route('aktivasi', $kode))->assertOk()->assertSee('Tanggal lahir');
        $this->kirim(['nim' => 'G1A024001', 'bukti' => '2006-05-18'])->assertSessionHasErrors('bukti');
        $this->kirim(['nim' => 'G1A024003', 'bukti' => '2006-01-01'])->assertSessionHasErrors('nim'); // cuti
        $this->kirim(['nim' => 'G1A024002', 'bukti' => '2006-01-01'])->assertSessionHasErrors('bukti'); // tanpa data
        $this->kirim(['nim' => 'g1a024001', 'bukti' => '2006-05-17'])->assertRedirect(route('login'));

        $u = Mahasiswa::where('nim', 'G1A024001')->first()->user;
        $this->assertNotNull($u);
        $this->assertTrue(Hash::check('rahasia123', $u->password));
        $this->assertFalse($u->must_change_password);
        $this->assertNotNull($u->diaktifkan_at);
        $this->assertTrue($u->hasRole('mahasiswa'));
        $this->assertNotNull($u->foto_id); // foto wajib ikut tersimpan saat aktivasi

        // Satu kali saja.
        $this->get(route('aktivasi', $a->kode()));
        $this->kirim(['nim' => 'G1A024001', 'bukti' => '2006-05-17'])->assertSessionHasErrors('nim');

        // Kode lama kedaluwarsa setelah beberapa slot; sesi diakhiri membuat QR tidak berlaku.
        $this->travel(5)->minutes();
        $this->flushSession();
        $this->get(route('aktivasi', $kode))->assertSee('kedaluwarsa');
        $a->akhiri();
        $this->assertFalse($a->sah($a->kode()));
    }

    public function test_verifikasi_nik_dan_batas_percobaan(): void
    {
        app(Pengaturan::class)->set(['aktivasi.verifikasi' => 'nik4']);
        $a = app(AktivasiAkun::class);
        $a->mulai();
        $this->get(route('aktivasi', $a->kode()))->assertSee('4 digit terakhir NIK');
        for ($i = 0; $i < 5; $i++) {
            $this->kirim(['nim' => 'G1A024001', 'bukti' => '0000'])->assertSessionHasErrors('bukti');
        }
        $this->kirim(['nim' => 'G1A024001', 'bukti' => '8901'])->assertSessionHasErrors('nim'); // terkunci sementara
        $this->travel(16)->minutes();
        $a->mulai();
        $this->get(route('aktivasi', $a->kode()));
        $this->kirim(['nim' => 'G1A024001', 'bukti' => '8901'])->assertRedirect(route('login'));
    }
}
