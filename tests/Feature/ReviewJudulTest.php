<?php

namespace Tests\Feature;

use App\Enums\Peran;
use App\Enums\StatusJudul;
use App\Enums\StatusKompre;
use App\Livewire\Dosen\ReviewJudul as DosenReview;
use App\Livewire\Koordinator\Judul as KoordJudul;
use App\Livewire\Mahasiswa\Skripsi as MhsSkripsi;
use App\Models\Dosen;
use App\Models\KomprePendaftaran;
use App\Models\Mahasiswa;
use App\Models\PengajuanJudul;
use App\Models\Periode;
use App\Models\ReviewJudul;
use App\Models\TawaranJudul;
use App\Models\User;
use App\Services\BebanBimbingan;
use App\Services\LayananJudul;
use App\Services\LayananReviewJudul;
use App\Support\Pengaturan;
use Database\Seeders\PeranIzinSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

/** Dosen reviewer (calon PU/PP): judul + draf proposal → reviewer → Koordinator Skripsi → mahasiswa. */
class ReviewJudulTest extends TestCase
{
    use RefreshDatabase;

    protected User $koord;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PeranIzinSeeder::class);
        $this->koord = $this->akun(Peran::KoordinatorSkripsi);
        // Berkas sementara Livewire bertanggal asli; jangan dibersihkan saat waktu dimajukan.
        config(['livewire.temporary_file_upload.cleanup' => false]);
        $this->travelTo(now()->next('Monday')->setTime(9, 0));
    }

    protected function akun(Peran ...$peran): User
    {
        return tap(User::factory()->create())->syncRoles(array_map(fn ($p) => $p->value, $peran));
    }

    protected function dosen(): Dosen
    {
        $u = $this->akun(Peran::Dosen);

        return Dosen::query()->create([
            'user_id' => $u->id, 'nama' => 'Dosen '.$u->id, 'nip' => 'N'.$u->id, 'homebase' => true,
            'jabatan' => 'lektor', 'pendidikan' => 's2', 'kbk' => 'Rekayasa Perangkat Lunak', 'aktif' => true,
        ])->refresh();
    }

    protected function pengajuan(array $attr = []): PengajuanJudul
    {
        $u = $this->akun(Peran::Mahasiswa);
        $m = Mahasiswa::query()->create([
            'user_id' => $u->id, 'nim' => 'G1A'.str_pad((string) $u->id, 6, '0', STR_PAD_LEFT), 'nama' => 'Mhs '.$u->id,
            'angkatan' => 2022, 'sks_lulus' => 125, 'ipk' => 3.2, 'status' => 'aktif',
        ]);
        KomprePendaftaran::query()->create([
            'mahasiswa_id' => $m->id, 'periode_id' => Periode::untuk('kompre', 2026, 1)->id, 'kbk' => 'Rekayasa Perangkat Lunak',
            'tema' => 'x', 'status' => StatusKompre::Lulus, 'nilai_akhir' => 80,
        ]);

        return app(LayananJudul::class)->ajukan($m, $attr + [
            'judul' => 'Sistem rekomendasi skripsi berbasis kemiripan teks', 'ringkasan' => str_repeat('Ringkasan penelitian. ', 3),
            'kbk' => 'Rekayasa Perangkat Lunak', 'jalur' => 'reguler',
        ]);
    }

    public function test_alur_review_revisi_kirim_ulang_lalu_disetujui(): void
    {
        $pu = $this->dosen();
        $pp = $this->dosen();
        $p = $this->pengajuan(['usul_pu_id' => $pu->id, 'usul_pp_id' => $pp->id]);

        $this->actingAs($this->koord);
        Livewire::test(KoordJudul::class)->call('pilih', $p->id)
            ->assertSet('reviewerPu', $pu->id)->assertSet('reviewerPp', $pp->id)
            ->call('kirimReviewer')->assertHasNoErrors();
        $p->refresh();
        $this->assertSame(StatusJudul::Direview, $p->status);
        $this->assertSame(2, $p->review()->count());
        $this->assertSame(1, (new BebanBimbingan(app(Pengaturan::class)))->dipesan($pu, 'pu'));
        $this->assertSame(1, $pu->user->notifications()->count());
        $this->assertSame(1, LayananReviewJudul::jumlahMenunggu($pu));

        // Mahasiswa tidak melihat hasil sebelum diteruskan.
        $this->actingAs($p->mahasiswa->user);
        Livewire::test(MhsSkripsi::class)->assertSee('sedang direview');

        $rPu = $p->review()->where('dosen_id', $pu->id)->first();
        $rPp = $p->review()->where('dosen_id', $pp->id)->first();
        $this->actingAs($pu->user);
        Livewire::test(DosenReview::class)->call('buka', $rPu->id)->set('keputusan', 'acc')->call('kirim')->assertHasNoErrors();
        $this->assertSame(StatusJudul::Direview, $p->fresh()->status);
        $this->actingAs($pp->user);
        Livewire::test(DosenReview::class)->call('buka', $rPp->id)->set('keputusan', 'revisi')->call('kirim')->assertHasErrors('catatan')
            ->set('catatan', 'Perjelas metode evaluasi.')
            ->set('berkas', UploadedFile::fake()->createWithContent('coretan.pdf', "%PDF-1.4\n%%EOF"))
            ->call('kirim')->assertHasNoErrors();
        $this->assertSame(StatusJudul::HasilReview, $p->fresh()->status);
        $this->assertTrue($this->koord->notifications()->where('data->judul', 'Hasil review judul masuk')->exists());

        // Mahasiswa masih melihat "direview" (bukan hasil).
        $this->actingAs($p->mahasiswa->user);
        Livewire::test(MhsSkripsi::class)->assertSee('sedang direview')->assertDontSee('Perjelas metode');

        $this->actingAs($this->koord);
        Livewire::test(KoordJudul::class)->call('pilih', $p->id)
            ->assertSet('catatan', 'Calon PP: Perjelas metode evaluasi.')
            ->call('putuskan', 'revisi')->assertHasNoErrors();
        $p->refresh();
        $this->assertSame(StatusJudul::Revisi, $p->status);
        $this->assertSame(1, $p->jumlah_revisi);

        $this->actingAs($p->mahasiswa->user);
        Livewire::test(MhsSkripsi::class)->assertSee('Perjelas metode')->assertSee('Berkas coretan reviewer');

        // Kiriman ulang → reviewer yang sama sebagai bawaan, putaran 2.
        app(LayananJudul::class)->ajukan($p->mahasiswa, ['judul' => $p->judul.' (revisi)'], $p);
        $this->actingAs($this->koord);
        Livewire::test(KoordJudul::class)->call('pilih', $p->id)
            ->assertSet('reviewerPu', $pu->id)->assertSet('reviewerPp', $pp->id)->call('kirimReviewer');
        $this->assertSame(2, (int) $p->review()->max('putaran'));
        foreach ($p->fresh()->reviewAktif as $r) {
            app(LayananReviewJudul::class)->putuskan($r, $r->dosen, 'acc');
        }
        $this->assertSame(StatusJudul::HasilReview, $p->fresh()->status);

        Livewire::test(KoordJudul::class)->call('pilih', $p->id)
            ->assertSet('pu', $pu->id)->assertSet('pp', $pp->id)->call('setujui')->assertHasNoErrors();
        $p->refresh();
        $this->assertSame(StatusJudul::Disetujui, $p->status);
        $this->assertSame($pu->id, $p->skripsi->pembimbingAktif()->where('peran', 'pu')->value('dosen_id'));
        $this->assertSame(0, (new BebanBimbingan(app(Pengaturan::class)))->dipesan($pu, 'pu'));
    }

    public function test_tidak_bersedia_lalu_ganti_reviewer_dan_kuota_dipesan(): void
    {
        app(Pengaturan::class)->set(['kuota.pu' => 1]);
        $a = $this->dosen();
        $b = $this->dosen();
        $p = $this->pengajuan();
        $review = app(LayananReviewJudul::class);
        $review->kirim($p, $a, null, $this->koord);

        // Kuota PU dosen A (1) dipesan → tidak bisa jadi calon PU pengajuan lain.
        $lain = $this->pengajuan();
        try {
            $review->kirim($lain, $a, null, $this->koord);
            $this->fail('Kuota yang dipesan seharusnya menolak.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('reviewer_pu', $e->errors());
            $this->assertStringContainsString('direview', $e->errors()['reviewer_pu'][0]);
        }

        $r = $p->reviewAktif()->first();
        $review->putuskan($r, $a, 'tidak_bersedia', 'Sedang tugas belajar.');
        $this->assertSame(StatusJudul::HasilReview, $p->fresh()->status);
        $this->assertSame(0, (new BebanBimbingan(app(Pengaturan::class)))->dipesan($a, 'pu'));

        $this->actingAs($this->koord);
        Livewire::test(KoordJudul::class)->call('pilih', $p->id)->set('gantiDosen.'.$r->id, $b->id)->call('ganti', $r->id)->assertHasNoErrors();
        $p->refresh();
        $this->assertSame(StatusJudul::Direview, $p->status);
        $this->assertSame([$b->id], $p->reviewAktif()->pluck('dosen_id')->all());
        $this->assertFalse($r->fresh()->aktif);
    }

    public function test_acc_otomatis_dan_penawar_tawaran_dianggap_acc(): void
    {
        app(Pengaturan::class)->set(['judul.reviewer.acc_otomatis' => true]);
        $pu = $this->dosen();
        $pp = $this->dosen();
        $t = TawaranJudul::query()->create(['dosen_id' => $pu->id, 'judul' => 'Tawaran sistem', 'deskripsi' => 'x', 'kbk' => 'Rekayasa Perangkat Lunak', 'jalur' => 'reguler', 'kuota' => 1, 'status' => 'tayang']);
        $p = $this->pengajuan(['tawaran_judul_id' => $t->id]);
        $this->assertSame(['pu' => $pu->id, 'pp' => null], app(LayananReviewJudul::class)->bawaan($p));

        app(LayananReviewJudul::class)->kirim($p, $pu, $pp, $this->koord);
        $rPu = $p->review()->where('dosen_id', $pu->id)->first();
        $this->assertSame('acc', $rPu->keputusan);
        $this->assertTrue($rPu->otomatis);
        $this->assertSame(0, $pu->user->notifications()->count());

        app(LayananReviewJudul::class)->putuskan($p->review()->where('dosen_id', $pp->id)->first(), $pp, 'acc');
        $p->refresh();
        $this->assertSame(StatusJudul::Disetujui, $p->status);
        $this->assertSame($pp->id, $p->skripsi->pembimbingAktif()->where('peran', 'pp')->value('dosen_id'));
    }

    public function test_pengingat_tenggat_dan_batas_revisi(): void
    {
        app(Pengaturan::class)->set(['judul.reviewer.tenggat_hari' => 1, 'judul.reviewer.maks_revisi' => 1]);
        $d = $this->dosen();
        $p = $this->pengajuan();
        app(LayananReviewJudul::class)->kirim($p, $d, null, $this->koord);
        $r = $p->reviewAktif()->first();
        $this->assertTrue($r->tenggat->isSameDay(now()->addDay()));

        $this->assertSame(1, app(LayananReviewJudul::class)->pengingat());
        $this->assertSame(0, app(LayananReviewJudul::class)->pengingat());
        $this->travel(2)->days();
        $this->assertSame(1, app(LayananReviewJudul::class)->pengingat());
        $this->assertTrue($r->fresh()->lewatTenggat());

        // Lewat tenggat: Koordinator boleh memutuskan sendiri; batas revisi 1 kali.
        $this->actingAs($this->koord);
        Livewire::test(KoordJudul::class)->call('pilih', $p->id)->assertViewHas('bolehPutus', true)
            ->set('catatan', 'Perbaiki latar belakang.')->call('putuskan', 'revisi')->assertHasNoErrors();
        $this->assertFalse($r->fresh()->aktif);
        app(LayananJudul::class)->ajukan($p->mahasiswa, [], $p->fresh());
        Livewire::test(KoordJudul::class)->call('pilih', $p->id)->set('catatan', 'Lagi.')->call('putuskan', 'revisi')->assertHasErrors('catatan');
    }

    public function test_draf_wajib_halaman_dan_akses_berkas(): void
    {
        config(['simtama.draf_proposal_wajib' => true]);
        $d = $this->dosen();
        $p = $this->pengajuan();
        $m = $p->mahasiswa;
        $p->delete();

        $this->actingAs($m->user);
        Livewire::test(MhsSkripsi::class)->call('buka')
            ->set('judul', 'Sistem informasi bimbingan skripsi')->set('ringkasan', str_repeat('Ringkasan penelitian. ', 3))
            ->set('kbk', 'Rekayasa Perangkat Lunak')
            ->call('kirim')->assertHasErrors('proposal')
            ->set('proposal', UploadedFile::fake()->createWithContent('draf.pdf', "%PDF-1.4\n%%EOF"))
            ->call('kirim')->assertHasNoErrors();
        $p = PengajuanJudul::query()->latest('id')->firstOrFail();
        $this->assertNotNull($p->proposal_id);

        app(LayananReviewJudul::class)->kirim($p, $d, null, $this->koord);
        $this->assertTrue($p->proposal->bolehDilihat($d->user));
        $this->assertFalse($p->proposal->bolehDilihat($this->dosen()->user));

        $this->actingAs($d->user)->get(route('dosen.review'))->assertOk()->assertSee($p->judul);
        $this->actingAs($this->koord)->get(route('koord.judul', ['status' => 'direview']))->assertOk()->assertSee($d->nama);
        $this->assertSame(1, ReviewJudul::query()->count());
    }
}
