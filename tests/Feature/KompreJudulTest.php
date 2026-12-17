<?php

namespace Tests\Feature;

use App\Enums\Peran;
use App\Enums\StatusJudul;
use App\Enums\StatusKompre;
use App\Livewire\Dosen\Kompre as DosenKompre;
use App\Livewire\Koordinator\Judul as KoordJudul;
use App\Livewire\Koordinator\Pembimbing as KoordPembimbing;
use App\Livewire\Mahasiswa\Kompre as MhsKompre;
use App\Livewire\Mahasiswa\Skripsi as MhsSkripsi;
use App\Livewire\Staf\Kompre as StafKompre;
use App\Models\Dosen;
use App\Models\KomprePendaftaran;
use App\Models\Mahasiswa;
use App\Models\PengajuanJudul;
use App\Models\Periode;
use App\Models\Skripsi;
use App\Models\User;
use App\Services\BebanBimbingan;
use App\Services\LayananJudul;
use App\Services\LayananKompre;
use App\Support\Pengaturan;
use Database\Seeders\PeranIzinSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class KompreJudulTest extends TestCase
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

    protected function dosen(array $attr = []): Dosen
    {
        $u = $this->akun(Peran::Dosen);

        return Dosen::query()->create($attr + [
            'user_id' => $u->id, 'nama' => 'Dosen '.$u->id, 'nip' => 'N'.$u->id, 'homebase' => true,
            'jabatan' => 'lektor', 'pendidikan' => 's2', 'kbk' => 'Rekayasa Perangkat Lunak', 'aktif' => true,
        ])->refresh();
    }

    protected function mahasiswa(array $attr = []): Mahasiswa
    {
        $u = $this->akun(Peran::Mahasiswa);

        return Mahasiswa::query()->create($attr + [
            'user_id' => $u->id, 'nim' => 'G1A'.str_pad((string) $u->id, 6, '0', STR_PAD_LEFT), 'nama' => 'Mhs '.$u->id,
            'angkatan' => 2022, 'sks_lulus' => 125, 'ipk' => 3.2, 'status' => 'aktif',
        ])->refresh();
    }

    /** Pindahkan "hari ini" ke dalam periode Kompre bulan ini. */
    protected function masukPeriodeKompre(): Periode
    {
        // Berkas sementara Livewire bertanggal asli; jangan dibersihkan saat waktu dimajukan.
        config(['livewire.temporary_file_upload.cleanup' => false]);
        $this->travelTo(now()->startOfMonth()->addDays(2));
        $p = Periode::untuk('kompre', now()->year, now()->month);
        $this->travelTo($p->buka->setTime(10, 0));

        return $p;
    }

    protected function lulusKompre(Mahasiswa $m): void
    {
        KomprePendaftaran::query()->create([
            'mahasiswa_id' => $m->id, 'periode_id' => Periode::untuk('kompre', 2026, 1)->id, 'kbk' => 'Rekayasa Perangkat Lunak',
            'tema' => 'x', 'status' => StatusKompre::Lulus, 'nilai_akhir' => 80,
        ]);
    }

    public function test_alur_kompre_lengkap_sampai_lulus(): void
    {
        $periode = $this->masukPeriodeKompre();
        $pa = $this->dosen();
        $m = $this->mahasiswa(['dosen_pa_id' => $pa->id]);
        $staf = $this->akun(Peran::Staf);
        $penguji = $this->dosen();

        $this->actingAs($m->user);
        Livewire::test(MhsKompre::class)->call('buka')
            ->set('kbk', 'Rekayasa Perangkat Lunak')->set('tema', 'Pengujian otomatis')->set('pernyataan', true)
            ->set('transkrip', UploadedFile::fake()->create('khs.pdf', 50, 'application/pdf'))
            ->call('kirim')->assertHasNoErrors();

        $k = KomprePendaftaran::query()->firstOrFail();
        $this->assertSame(StatusKompre::Diajukan, $k->status);
        $this->assertSame($periode->id, $k->periode_id);
        $this->assertNotNull($k->transkrip_id);
        $this->assertSame(1, $pa->user->notifications()->count());

        $this->actingAs($pa->user);
        Livewire::test(DosenKompre::class)->call('setujui', $k->id);
        $this->assertSame(StatusKompre::DisetujuiPa, $k->fresh()->status);

        $this->actingAs($staf);
        Livewire::test(StafKompre::class)->call('pilih', 'periksa', $k->id)->call('valid');
        $this->assertSame(StatusKompre::Peserta, $k->fresh()->status);

        Livewire::test(StafKompre::class)->call('pilih', 'atur', $k->id)
            ->set('pengujiId', $penguji->id)->set('jadwal', now()->addWeek()->format('Y-m-d\TH:i'))->set('ruang', 'Ruang Seminar Informatika')
            ->call('simpanAtur')->assertHasNoErrors();
        $this->assertSame($penguji->id, $k->fresh()->penguji_id);

        Livewire::test(StafKompre::class)->call('pilih', 'nilai', $k->id)->set('k1', 72)->set('k2', 70)->call('simpanNilai');
        $k->refresh();
        $this->assertSame(71.0, $k->nilai_akhir);
        $this->assertSame(StatusKompre::Lulus, $k->status);
        $this->assertTrue($m->lulusKompre());
    }

    public function test_nilai_di_bawah_70_tidak_lulus_dan_pa_bisa_mengembalikan(): void
    {
        $this->masukPeriodeKompre();
        $pa = $this->dosen();
        $m = $this->mahasiswa(['dosen_pa_id' => $pa->id]);
        $k = KomprePendaftaran::query()->create(['mahasiswa_id' => $m->id, 'periode_id' => Periode::kompreDibuka()->id, 'kbk' => 'Rekayasa Perangkat Lunak', 'tema' => 't', 'pa_id' => $pa->id, 'status' => StatusKompre::Diajukan]);

        $this->actingAs($pa->user);
        Livewire::test(DosenKompre::class)->set('kembalikanId', $k->id)->call('kembalikan')->assertHasErrors('catatan')
            ->set('catatan', 'KHS kurang')->call('kembalikan')->assertHasNoErrors();
        $this->assertSame(StatusKompre::Perbaikan, $k->fresh()->status);

        $k->update(['status' => StatusKompre::Peserta]);
        $this->actingAs($this->akun(Peran::Staf));
        Livewire::test(StafKompre::class)->call('pilih', 'nilai', $k->id)->set('k1', 60)->set('k2', 75)->call('simpanNilai');
        $this->assertSame(StatusKompre::TidakLulus, $k->fresh()->status);
    }

    public function test_tidak_bisa_daftar_kompre_bila_sks_kurang_atau_di_luar_periode(): void
    {
        $m = $this->mahasiswa(['sks_lulus' => 100]);
        $p = $this->masukPeriodeKompre();
        $this->assertContains('SKS lulus 100, minimal 120 SKS.', app(LayananKompre::class)->hambatan($m, $p));

        $m->update(['sks_lulus' => 130]);
        $this->travelTo($p->buka->subDays(3));
        $this->actingAs($m->user);
        Livewire::test(MhsKompre::class)->call('buka')->assertStatus(422);
    }

    public function test_syarat_pu_pp_sesuai_panduan(): void
    {
        $this->assertNull($this->dosen(['jabatan' => 'lektor'])->alasanTidakMemenuhi('pu'));
        $this->assertNull($this->dosen(['jabatan' => 'aa', 'pendidikan' => 's3'])->alasanTidakMemenuhi('pu'));
        $this->assertNotNull($this->dosen(['jabatan' => 'aa', 'pendidikan' => 's2'])->alasanTidakMemenuhi('pu'));
        $this->assertNull($this->dosen(['jabatan' => 'aa', 'pendidikan' => 's2'])->alasanTidakMemenuhi('pp'));
        $luar = $this->dosen(['homebase' => false, 'instansi' => 'SI', 'jabatan' => 'gb']);
        $this->assertNotNull($luar->alasanTidakMemenuhi('pu'));
        $this->assertNull($luar->alasanTidakMemenuhi('pp'));
        $this->assertNotNull($this->dosen(['jabatan' => null])->alasanTidakMemenuhi('pp'));
    }

    public function test_kuota_pu_pp_terpisah_dari_pengaturan(): void
    {
        $koord = $this->akun(Peran::Dosen, Peran::KoordinatorSkripsi);
        $a = $this->dosen();
        $b = $this->dosen();
        $c = $this->dosen();
        $luar = $this->dosen(['homebase' => false, 'instansi' => 'SI']);
        $layanan = app(LayananJudul::class);
        app(Pengaturan::class)->set(['kuota.pu' => 1, 'kuota.pp' => 2]);

        $pj = collect(range(1, 4))->map(function () {
            $m = $this->mahasiswa();
            $this->lulusKompre($m);

            return PengajuanJudul::query()->create(['mahasiswa_id' => $m->id, 'judul' => 'Judul penelitian', 'ringkasan' => 'r', 'kbk' => 'Rekayasa Perangkat Lunak', 'jalur' => 'reguler', 'status' => 'diajukan']);
        });
        $this->assertSame(1, app(BebanBimbingan::class)->kuota($a, 'pu'));
        $this->assertNull(app(BebanBimbingan::class)->kuota($luar, 'pu'));

        $layanan->setujui($pj[0], $a, $b, $koord);

        $beban = app(BebanBimbingan::class);
        $this->assertTrue($beban->penuh($a, 'pu'));
        $this->assertFalse($beban->penuh($a, 'pp'));
        $this->assertStringContainsString('Kuota PU penuh', $beban->alasanTidakBisa($a, 'pu'));
        $this->assertNull($beban->alasanTidakBisa($a, 'pp'));
        $this->assertSame('PU 1/1 · PP 0/2', $beban->teks($a));

        // Pengecualian per dosen: b tidak menerima PP baru; berlaku semua dosen: luar ikut dibatasi.
        app(Pengaturan::class)->set(['kuota.pengecualian' => [(string) $b->id => ['pu' => null, 'pp' => 0]], 'kuota.berlaku' => 'semua']);
        $beban = app(BebanBimbingan::class);
        $this->assertNotNull($beban->alasanTidakBisa($b, 'pp'));
        $this->assertSame(2, $beban->kuota($luar, 'pp'));

        // Mode persen: 4 mahasiswa aktif × 50% = 2 (dibulatkan ke bawah).
        app(Pengaturan::class)->set(['kuota.mode' => 'persen', 'kuota.pu' => 50, 'kuota.pp' => 60]);
        $beban = app(BebanBimbingan::class);
        $this->assertSame(2, $beban->kuotaUmum('pu'));
        $this->assertSame(2, $beban->kuotaUmum('pp'));

        app(Pengaturan::class)->set(['kuota.mode' => 'jumlah', 'kuota.pu' => 1]);
        $this->expectException(ValidationException::class);
        app(LayananJudul::class)->setujui($pj[2], $a, $c, $koord);
    }

    public function test_alur_pengajuan_judul_dan_penetapan_pembimbing(): void
    {
        $koord = $this->akun(Peran::Dosen, Peran::KoordinatorSkripsi);
        $pu = $this->dosen();
        $pp = $this->dosen(['jabatan' => 'aa']);
        $m = $this->mahasiswa();

        // belum lulus Kompre -> tidak bisa
        $this->actingAs($m->user);
        Livewire::test(MhsSkripsi::class)->call('buka')->assertStatus(422);

        $this->lulusKompre($m);
        Livewire::test(MhsSkripsi::class)->call('buka')
            ->set('judul', 'Sistem rekomendasi topik skripsi')->set('ringkasan', str_repeat('Latar belakang dan metode. ', 3))
            ->set('kbk', 'Rekayasa Perangkat Lunak')->set('usul_pu_id', $pp->id)
            ->call('kirim')->assertHasErrors('usul_pu_id'); // AA S2 tidak boleh jadi PU
        Livewire::test(MhsSkripsi::class)->call('buka')
            ->set('judul', 'Sistem rekomendasi topik skripsi')->set('ringkasan', str_repeat('Latar belakang dan metode. ', 3))
            ->set('kbk', 'Rekayasa Perangkat Lunak')->set('usul_pu_id', $pu->id)->set('usul_pp_id', $pp->id)
            ->call('kirim')->assertHasNoErrors();

        $p = PengajuanJudul::query()->firstOrFail();
        $this->assertSame(StatusJudul::Diajukan, $p->status);
        $this->assertSame(1, $koord->notifications()->count());

        // Revisi lalu kirim ulang
        $this->actingAs($koord);
        Livewire::test(KoordJudul::class)->call('pilih', $p->id)->call('putuskan', 'revisi')->assertHasErrors('catatan')
            ->set('catatan', 'Perjelas metode')->call('putuskan', 'revisi');
        $this->assertSame(StatusJudul::Revisi, $p->fresh()->status);

        $this->actingAs($m->user);
        Livewire::test(MhsSkripsi::class)->call('buka')->assertSet('judul', 'Sistem rekomendasi topik skripsi')
            ->set('judul', 'Sistem rekomendasi topik skripsi dengan BERT')->call('kirim')->assertHasNoErrors();
        $this->assertSame(1, PengajuanJudul::count());
        $this->assertSame(StatusJudul::Diajukan, $p->fresh()->status);

        $this->actingAs($koord);
        Livewire::test(KoordJudul::class)->call('pilih', $p->id)->assertSet('pu', $pu->id)->assertSet('pp', $pp->id)->call('setujui')->assertHasNoErrors();

        $s = Skripsi::query()->firstOrFail();
        $this->assertSame('Sistem rekomendasi topik skripsi dengan BERT', $s->judul);
        $this->assertSame($pu->id, $s->pu->dosen_id);
        $this->assertSame($pp->id, $s->pp->dosen_id);
        $this->assertSame(1, $pu->user->notifications()->count());

        // Ganti PP
        $baru = $this->dosen();
        Livewire::test(KoordPembimbing::class)->call('ganti', $s->id, 'pp')->set('dosenBaru', $baru->id)->set('alasan', 'Tugas belajar')->call('simpan')->assertHasNoErrors();
        $this->assertSame($baru->id, $s->fresh()->pp->dosen_id);
        $this->assertSame(3, $s->pembimbing()->count());

        // Sudah punya skripsi aktif -> tidak bisa mengajukan lagi
        $this->assertContains('Anda sudah punya judul skripsi aktif.', app(LayananJudul::class)->hambatan($m->fresh()));
    }

    public function test_hak_akses_halaman_fase_2(): void
    {
        $this->actingAs($this->akun(Peran::Mahasiswa))->get('/kelola/kompre')->assertForbidden();
        $this->actingAs($this->akun(Peran::Dosen))->get('/koordinator/judul')->assertForbidden();
        $this->actingAs($this->akun(Peran::Staf))->get('/kelola/kompre')->assertOk();
        $this->actingAs($this->akun(Peran::KoordinatorSkripsi))->get('/koordinator/judul')->assertOk();
        $this->actingAs($this->akun(Peran::KoordinatorSkripsi))->get('/koordinator/pembimbing')->assertOk();
        // halaman mahasiswa/dosen butuh data terkait
        $this->actingAs($this->akun(Peran::Staf))->get('/mahasiswa/kompre')->assertForbidden();
        $this->actingAs($this->mahasiswa()->user)->get('/mahasiswa/kompre')->assertOk();
        $this->actingAs($this->mahasiswa()->user)->get('/mahasiswa/skripsi')->assertOk();
        $this->actingAs($this->dosen()->user)->get('/dosen/kompre')->assertOk();
        $this->actingAs($this->dosen()->user)->get('/dosen/bimbingan')->assertOk();
        $u = $this->mahasiswa()->user;
        $this->actingAs($u)->get('/notifikasi')->assertOk();
        $this->actingAs($u)->get('/dashboard')->assertOk()->assertSee('Beban bimbingan dosen');
    }
}
