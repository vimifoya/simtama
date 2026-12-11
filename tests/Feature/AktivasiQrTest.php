<?php

namespace Tests\Feature;

use App\Enums\Peran;
use App\Livewire\Master\MahasiswaIndex;
use App\Livewire\Staf\Aktivasi;
use App\Models\Dosen;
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

    protected Dosen $pa;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake(config('simtama.disk_default'));
        $this->seed(PeranIzinSeeder::class);
        $this->staf = User::factory()->create();
        $this->staf->assignRole(Peran::Staf->value);
        $this->pa = Dosen::query()->create(['nama' => 'Dosen PA', 'nip' => '1980', 'homebase' => true]);

        // Impor tanpa membuat akun, dengan data verifikasi.
        $csv = "nim;nama;angkatan;status;tgl_lahir;nik\nG1A024001;Ani;2024;aktif;17/05/2006;1771 0123 4567 8901\nG1A024002;Budi;2024;aktif;;\nG1A024003;Cici;2024;cuti;2006-01-01;\n";
        Livewire::actingAs($this->staf)->test(MahasiswaIndex::class)->set('akunSaatImpor', false)
            ->set('csv', UploadedFile::fake()->createWithContent('m.csv', $csv))->call('impor')->assertSet('hasilImpor.dibuat', 3);
    }

    private function kirim(array $data)
    {
        return $this->post(route('aktivasi.store'), $data + [
            'nama' => 'nama MAHASISWA', 'email' => strtolower($data['nim']).'@mhs.test', 'phone' => '0812 3456 7890',
            'dosen_pa_id' => $this->pa->id, 'password' => 'rahasia123', 'password_confirmation' => 'rahasia123', 'foto' => FotoProfilTest::dataUrl(400, 400),
        ]);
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
        $this->actingAs($this->staf)->get(route('kelola.aktivasi'))->assertOk()->assertSee('Sesi pendaftaran belum dimulai');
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
        $this->kirim(['nim' => 'g1a024001', 'bukti' => '2006-05-17'])->assertRedirect(route('login'));

        $u = Mahasiswa::where('nim', 'G1A024001')->first()->user;
        $this->assertNotNull($u);
        $this->assertTrue(Hash::check('rahasia123', $u->password));
        $this->assertFalse($u->must_change_password);
        $this->assertNotNull($u->diaktifkan_at);
        $this->assertTrue($u->hasRole('mahasiswa'));
        $this->assertSame('Nama Mahasiswa', $u->name);
        $this->assertSame($this->pa->id, $u->mahasiswa->dosen_pa_id);
        $this->assertNotNull($u->mahasiswa->daftar_mandiri_at);
        $this->assertNotNull($u->foto_id); // foto wajib ikut tersimpan saat aktivasi

        // Satu kali saja.
        $this->get(route('aktivasi', $a->kode()));
        $this->kirim(['nim' => 'G1A024001', 'bukti' => '2006-05-17'])->assertSessionHasErrors('nim');

        // QR lain yang sudah lewat ditolak walau HP ini pernah memindai QR yang sah.
        $lama = $a->kode($a->slot() - 2);
        $this->get(route('aktivasi', $lama))->assertSee('kedaluwarsa');

        // Kode lama kedaluwarsa setelah beberapa slot; sesi diakhiri membuat QR tidak berlaku.
        $this->travel(5)->minutes();
        $this->flushSession();
        $this->get(route('aktivasi', $kode))->assertSee('kedaluwarsa');
        $a->akhiri();
        $this->assertFalse($a->sah($a->kode()));
    }

    public function test_daftar_mandiri_npm_baru_dirapikan_dan_ditinjau_staf(): void
    {
        $a = app(AktivasiAkun::class);
        $a->mulai();
        $this->get(route('aktivasi', $a->kode()))->assertOk()->assertSee('Dosen PA');

        $this->kirim(['nim' => 'G1B024001', 'bukti' => '2006-01-01'])->assertSessionHasErrors('nim'); // bukan format prodi
        $this->post(route('aktivasi.store'), ['nim' => 'g1a 023.077', 'nama' => "  siti   NUR o'neil-aini ", 'email' => 'Siti@Mail.test',
            'phone' => '0812-3456-7890', 'dosen_pa_id' => $this->pa->id, 'bukti' => '2005-03-04',
            'password' => 'rahasia123', 'password_confirmation' => 'rahasia123', 'foto' => FotoProfilTest::dataUrl(400, 400)])->assertRedirect(route('login'));

        $m = Mahasiswa::where('nim', 'G1A023077')->first();
        $this->assertNotNull($m);
        $this->assertSame("Siti Nur O'Neil-Aini", $m->nama);
        $this->assertSame(2023, $m->angkatan);
        $this->assertSame('siti@mail.test', $m->email);
        $this->assertSame('081234567890', $m->phone);
        $this->assertSame('2005-03-04', $m->tgl_lahir->toDateString());
        $this->assertSame('aktif', $m->status);
        $this->assertNotNull($m->user->foto_id);

        // NPM tanpa data verifikasi di master: isian disimpan.
        $a->mulai();
        $this->get(route('aktivasi', $a->kode()));
        $this->kirim(['nim' => 'G1A024002', 'bukti' => '2006-01-01'])->assertRedirect(route('login'));
        $this->assertSame('2006-01-01', Mahasiswa::where('nim', 'G1A024002')->first()->tgl_lahir->toDateString());

        // Staf meninjau: palsu dinonaktifkan, sisanya sesuai.
        Auth::logout();
        Livewire::actingAs($this->staf)->test(Aktivasi::class)->assertSee('G1A023077')->assertSee('G1A024002')
            ->call('tolak', $m->id)->assertDontSee('G1A023077')
            ->call('tinjauSemua')->assertSee('Tidak ada yang perlu ditinjau');
        $this->assertFalse($m->user->fresh()->is_active);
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
