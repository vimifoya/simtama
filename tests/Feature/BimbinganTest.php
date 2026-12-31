<?php

namespace Tests\Feature;

use App\Enums\Peran;
use App\Livewire\Dosen\Persetujuan as DosenPersetujuan;
use App\Livewire\Koordinator\Acc as KoordAcc;
use App\Livewire\Mahasiswa\Bimbingan as MhsBimbingan;
use App\Livewire\Pengaturan\BatasUnggah;
use App\Models\BimbinganLog;
use App\Models\Dosen;
use App\Models\Mahasiswa;
use App\Models\PermohonanAcc;
use App\Models\Skripsi;
use App\Models\User;
use App\Support\BatasUnggah as Batas;
use Database\Seeders\PeranIzinSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;
use Tests\TestCase;

class BimbinganTest extends TestCase
{
    use RefreshDatabase;

    protected Skripsi $s;

    protected Dosen $pu;

    protected Dosen $pp;

    protected User $koord;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PeranIzinSeeder::class);
        $this->koord = $this->akun(Peran::Dosen, Peran::KoordinatorSkripsi);
        $this->pu = $this->dosen();
        $this->pp = $this->dosen();
        $u = $this->akun(Peran::Mahasiswa);
        $m = Mahasiswa::query()->create(['user_id' => $u->id, 'nim' => 'G1A022001', 'nama' => 'Ani', 'angkatan' => 2022, 'sks_lulus' => 130, 'status' => 'aktif']);
        $this->s = Skripsi::query()->create(['mahasiswa_id' => $m->id, 'judul' => 'Judul uji', 'kbk' => 'Rekayasa Perangkat Lunak', 'jalur' => 'reguler', 'tahap' => 'proposal']);
        $this->s->pembimbing()->create(['dosen_id' => $this->pu->id, 'peran' => 'pu']);
        $this->s->pembimbing()->create(['dosen_id' => $this->pp->id, 'peran' => 'pp']);
    }

    protected function akun(Peran ...$peran): User
    {
        return tap(User::factory()->create())->syncRoles(array_map(fn ($p) => $p->value, $peran));
    }

    protected function dosen(): Dosen
    {
        $u = $this->akun(Peran::Dosen);

        return Dosen::query()->create(['user_id' => $u->id, 'nama' => 'D'.$u->id, 'nip' => 'N'.$u->id, 'homebase' => true, 'jabatan' => 'lektor']);
    }

    protected function logDisetujui(int $n): void
    {
        for ($i = 0; $i < $n; $i++) {
            $this->s->log()->create(['fase' => 'proposal', 'dosen_id' => $i % 2 ? $this->pp->id : $this->pu->id, 'tanggal' => today(), 'topik' => "T$i", 'status' => 'disetujui']);
        }
    }

    public function test_mahasiswa_mencatat_log_dan_pembimbing_menyetujui(): void
    {
        $mhs = $this->s->mahasiswa->user;
        $this->actingAs($mhs);
        Livewire::test(MhsBimbingan::class)->call('baru')->set('dosenId', $this->pu->id)->set('topik', 'Bab 1')->call('simpan')->assertHasNoErrors();

        $lain = $this->dosen();
        Livewire::test(MhsBimbingan::class)->call('baru')->set('dosenId', $lain->id)->set('topik', 'X')->call('simpan')->assertHasErrors('dosenId');
        Livewire::test(MhsBimbingan::class)->call('baru')->set('dosenId', $this->pu->id)->set('topik', 'X')->set('tanggal', today()->addDay()->toDateString())->call('simpan')->assertHasErrors('tanggal');

        $log = BimbinganLog::query()->firstOrFail();
        $this->assertSame('menunggu', $log->status);
        $this->assertSame(1, $this->pu->user->notifications()->count());

        // PP tidak boleh memutuskan log PU
        $this->actingAs($this->pp->user);
        Livewire::test(DosenPersetujuan::class)->call('putuskanLog', $log->id, true)->assertForbidden();

        $this->actingAs($this->pu->user);
        Livewire::test(DosenPersetujuan::class)->set("tanggapan.{$log->id}", 'Bagus')->call('putuskanLog', $log->id, true);
        $this->assertSame('disetujui', $log->fresh()->status);
        $this->assertSame('Bagus', $log->fresh()->tanggapan);
    }

    public function test_acc_proposal_berjenjang_dan_pdf_ber_qr(): void
    {
        $mhs = $this->s->mahasiswa->user;
        $this->actingAs($mhs);
        $this->logDisetujui(9);
        Livewire::test(MhsBimbingan::class)->set('naskah', UploadedFile::fake()->create('p.pdf', 50, 'application/pdf'))->call('ajukanAcc')->assertHasErrors('acc');

        $this->logDisetujui(1);
        Livewire::test(MhsBimbingan::class)->set('naskah', UploadedFile::fake()->create('p.pdf', 50, 'application/pdf'))->call('ajukanAcc')->assertHasNoErrors();
        $p = PermohonanAcc::query()->firstOrFail();
        $this->assertSame(3, $p->persetujuan()->count());

        $koordRow = $p->persetujuan()->where('peran', 'koord')->first();
        $this->actingAs($this->koord);
        Livewire::test(KoordAcc::class)->call('putuskan', $koordRow->id, true)->assertStatus(422); // PU/PP belum

        foreach ([$this->pu, $this->pp] as $d) {
            $this->actingAs($d->user);
            $ps = $p->persetujuan()->where('dosen_id', $d->id)->first();
            Livewire::test(DosenPersetujuan::class)->call('putuskanAcc', $ps->id, true);
        }
        $this->assertSame(1, $this->koord->notifications()->where('data', 'like', '%ACC proposal menunggu%')->count());

        $this->actingAs($this->koord);
        Livewire::test(KoordAcc::class)->assertSee('Judul uji')->call('putuskan', $koordRow->id, true);
        $this->assertSame('disetujui', $p->fresh()->status);

        $this->actingAs($mhs)->get(route('acc.pdf', $p))->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->actingAs($this->akun(Peran::Mahasiswa))->get(route('acc.pdf', $p))->assertForbidden();
        $this->get(route('verifikasi', $p))->assertOk()->assertSee('Dokumen sah');

        // Sudah di-ACC: tidak bisa mengajukan lagi
        $this->actingAs($mhs);
        Livewire::test(MhsBimbingan::class)->set('naskah', UploadedFile::fake()->create('p.pdf', 50, 'application/pdf'))->call('ajukanAcc')->assertHasErrors('acc');
    }

    public function test_pembimbing_mengembalikan_acc_wajib_catatan(): void
    {
        $this->logDisetujui(10);
        $this->actingAs($this->s->mahasiswa->user);
        Livewire::test(MhsBimbingan::class)->set('naskah', UploadedFile::fake()->create('p.pdf', 50, 'application/pdf'))->call('ajukanAcc');
        $p = PermohonanAcc::query()->firstOrFail();
        $ps = $p->persetujuan()->where('peran', 'pp')->first();

        $this->actingAs($this->pp->user);
        Livewire::test(DosenPersetujuan::class)->set('accId', $ps->id)->call('putuskanAcc', $ps->id, false)->assertHasErrors('catatan')
            ->set('accId', $ps->id)->set('catatan', 'Perbaiki Bab 3')->call('putuskanAcc', $ps->id, false)->assertHasNoErrors();
        $this->assertSame('ditolak', $p->fresh()->status);

        // boleh mengajukan ulang
        $this->actingAs($this->s->mahasiswa->user);
        Livewire::test(MhsBimbingan::class)->set('naskah', UploadedFile::fake()->create('p.pdf', 50, 'application/pdf'))->call('ajukanAcc')->assertHasNoErrors();
        $this->assertSame(2, PermohonanAcc::count());
    }

    public function test_halaman_bimbingan_dan_hak_akses(): void
    {
        $this->actingAs($this->s->mahasiswa->user)->get('/mahasiswa/bimbingan')->assertOk();
        $this->actingAs($this->pu->user)->get('/dosen/persetujuan')->assertOk();
        $this->actingAs($this->pu->user)->get('/dosen/persetujuan?skripsi='.$this->s->id)->assertOk()->assertSee('Riwayat bimbingan');
        $this->actingAs($this->dosen()->user)->get('/dosen/persetujuan?skripsi='.$this->s->id)->assertForbidden();
        $this->actingAs($this->koord)->get('/koordinator/acc')->assertOk();
        $this->actingAs($this->pu->user)->get('/koordinator/acc')->assertForbidden();
        $this->actingAs($this->pu->user)->get('/dosen/bimbingan')->assertOk()->assertSee('0/10');
    }

    public function test_batas_ukuran_per_jenis_unggahan(): void
    {
        $this->actingAs($this->pu->user);
        Livewire::test(BatasUnggah::class)->set('mb.log_bimbingan', 2)->call('simpan')->assertForbidden();

        $this->actingAs($this->akun(Peran::Staf));
        Livewire::test(BatasUnggah::class)->set('mb.log_bimbingan', 0)->call('simpan')->assertHasErrors('mb.log_bimbingan');
        Livewire::test(BatasUnggah::class)->set('mb.log_bimbingan', 2)->set('mb.naskah_acc', '')->call('simpan')->assertHasNoErrors()->assertSee('Tersimpan')
            ->assertDispatched('toast', pesan: 'Batas ukuran unggahan disimpan.');
        $this->assertSame(2, Batas::mb('log_bimbingan'));
        $this->assertSame(20, Batas::mb('naskah_acc')); // kosong = ikut batas umum
        $this->actingAs($this->akun(Peran::Staf))->get('/pengaturan/syarat')->assertOk()->assertSee('Batas ukuran unggahan');

        $this->actingAs($this->s->mahasiswa->user);
        $besar = fn () => UploadedFile::fake()->create('b.pdf', 3 * 1024, 'application/pdf');
        Livewire::test(MhsBimbingan::class)->call('baru')->set('dosenId', $this->pu->id)->set('topik', 'Bab 1')->set('berkas', $besar())->call('simpan')->assertHasErrors('berkas');
        Livewire::test(MhsBimbingan::class)->call('baru')->assertSee('maks 2 MB');

        $this->logDisetujui(10);
        Livewire::test(MhsBimbingan::class)->set('naskah', $besar())->call('ajukanAcc')->assertHasNoErrors();
    }
}
