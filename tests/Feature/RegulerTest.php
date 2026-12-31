<?php

namespace Tests\Feature;

use App\Enums\JenisUjian;
use App\Enums\StatusUjian;
use App\Enums\TahapSkripsi;
use App\Livewire\KoordinatorProdi\RekomendasiSidang;
use App\Livewire\Mahasiswa\Ujian as MhsUjian;
use App\Livewire\Pengaturan\Syarat;
use App\Livewire\Staf\Kelulusan;
use App\Models\Mahasiswa;
use App\Models\Persyaratan;
use App\Services\BebanBimbingan;
use App\Services\LayananBimbingan;
use App\Services\LayananKelulusan;
use App\Services\LayananUjian;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\Feature\Concerns\AlurSkripsi;
use Tests\TestCase;

/** Fase 4: jalur reguler Sempro → rekomendasi → Semhas → rekomendasi (+Koordinator Prodi) → Sidang → administrasi akhir → lulus. */
class RegulerTest extends TestCase
{
    use AlurSkripsi, RefreshDatabase;

    public function test_alur_reguler_sampai_lulus(): void
    {
        $l = app(LayananUjian::class);
        $sempro = $this->jalani(JenisUjian::Sempro, 0, 80);
        $this->assertSame(TahapSkripsi::Penelitian, $this->s->fresh()->tahap);

        // Semhas: perlu rekomendasi PU & PP (tanpa Koordinator).
        $p = $this->keBulan(5);
        $m = $this->s->mahasiswa->fresh();
        $this->assertContains('Belum terpenuhi: Rekomendasi PU & PP.', $l->hambatan($m, JenisUjian::Semhas, $p));
        $this->assertSame('rekomendasi_semhas', app(LayananBimbingan::class)->jenisAcc($this->s->fresh()));
        $rek = $this->rekomendasi('hasil');
        $this->assertSame('disetujui', $rek->status);
        $this->assertSame(2, $rek->persetujuan()->count());
        $this->assertSame([], $l->hambatan($m, JenisUjian::Semhas, $p));

        $semhas = $this->jalani(JenisUjian::Semhas, 5, 85);
        $this->assertEquals(85, (float) $semhas->nilai); // bobot Lamp. 26 (95) dinormalisasi
        $this->assertSame(TahapSkripsi::Sidang, $this->s->fresh()->tahap);
        $this->actingAs($m->user)->get(route('verifikasi', $semhas->kode))->assertSee('Berita Acara Seminar Hasil');

        // Sidang: rekomendasi PU, PP, lalu Koordinator Program Studi.
        $rek = $this->rekomendasi('pra_sidang');
        $this->assertSame('menunggu', $rek->status);
        $kp = $rek->persetujuan()->where('peran', 'kaprodi')->first();
        $this->assertTrue($this->kaprodi->notifications()->exists());
        $this->actingAs($this->koord);
        $this->get(route('kaprodi.sidang'))->assertForbidden();
        $this->actingAs($this->kaprodi);
        Livewire::test(RekomendasiSidang::class)->assertSee($this->s->judul)->call('putuskan', $kp->id, true)->assertHasNoErrors();
        $this->assertSame('disetujui', $rek->fresh()->status);
        $this->get(route('acc.pdf', $rek))->assertOk();

        // TOEFL di bawah minimum ditolak saat daftar.
        $p = $this->keBulan(7);
        try {
            $l->daftar($this->s->fresh(), JenisUjian::Sidang, $p, $this->berkas(JenisUjian::Sidang), ['skor_toefl' => 400, 'persen_turnitin' => 12]);
            $this->fail('TOEFL < 430 seharusnya ditolak');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('toefl', $e->errors());
        }
        $sidang = $this->jalani(JenisUjian::Sidang, 7, 90, ['skor_toefl' => 450, 'persen_turnitin' => 12.5]);
        $this->assertSame(450, $sidang->skor_toefl);
        $s = $this->s->fresh();
        $this->assertSame(TahapSkripsi::RevisiAkhir, $s->tahap);

        // Administrasi akhir oleh mahasiswa.
        $this->actingAs($m->user);
        $lc = Livewire::test(MhsUjian::class)->assertSee('Administrasi akhir')->set('formAkhir', true);
        foreach (app(LayananKelulusan::class)->syarat($s) as $syarat) {
            $lc->set("akhir.{$syarat->id}", UploadedFile::fake()->create('a.'.$syarat->ekstensi()[0], 20));
        }
        $lc->call('kirimAkhir')->assertHasNoErrors();
        $this->assertSame('diajukan', $s->fresh()->akhir_status);

        // Staf memeriksa lalu mengesahkan kelulusan.
        $this->actingAs($this->staf);
        $k = Livewire::test(Kelulusan::class)->assertSee($m->nama)->call('pilih', $s->id)->call('validSisa')->call('selesai')->assertHasNoErrors();
        $this->assertSame('valid', $s->fresh()->akhir_status);
        $k->set('tanggal', today()->toDateString())->call('sahkan')->assertHasNoErrors();

        $s->refresh();
        $r = app(LayananKelulusan::class)->rincian($s);
        $bulan = $r['bulan'];
        $this->assertTrue($bulan > 6 && $bulan <= 12, "durasi {$bulan} bulan");
        // 80×20% + 85×20% + 90×30% + 74×30% = 82,2
        $this->assertEquals(82.2, $s->nilai_akhir);
        $this->assertSame('A', $s->nilai_huruf);
        $this->assertSame(TahapSkripsi::Lulus, $s->tahap);
        $this->assertSame('lulus', $m->fresh()->status);
        $this->assertSame(0, app(BebanBimbingan::class)->jumlah($this->pu));

        $this->actingAs($m->user)->get(route('kelulusan.pdf', $s))->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->actingAs($this->skripsi('G1A022999')->mahasiswa->user)->get(route('kelulusan.pdf', $s))->assertForbidden();
        $this->get(route('verifikasi', $s->kode_lulus))->assertOk()->assertSee('Lembar nilai akhir skripsi')->assertSee('82,20');
        $this->assertSame($sempro->id, $l->lulus($s, JenisUjian::Sempro)->id);
    }

    public function test_lewat_batas_waktu_mewajibkan_surat_keterangan(): void
    {
        $l = app(LayananUjian::class);
        $this->jalani(JenisUjian::Sempro, 0, 80);
        $normal = $l->syarat(JenisUjian::Semhas, $this->s->jalur, $this->s->fresh())->count();
        $this->keBulan(13);
        $info = $l->batasWaktu($this->s->fresh(), JenisUjian::Semhas);
        $this->assertTrue($info['lewat']);
        $lewat = $l->syarat(JenisUjian::Semhas, $this->s->jalur, $this->s->fresh());
        $this->assertSame($normal + 1, $lewat->count());
        $this->assertTrue($lewat->contains('kondisi', 'lewat_batas'));
    }

    public function test_semhas_tidak_untuk_publikasi_dan_batal_mengembalikan_tahap(): void
    {
        $pub = $this->skripsi('G1A022102', 'publikasi');
        $pub->update(['tahap' => 'artikel']);
        $p = $this->keBulan(1);
        $this->assertSame(['Seminar Hasil hanya untuk jalur reguler.'], app(LayananUjian::class)->hambatan($pub->mahasiswa, JenisUjian::Semhas, $p));
        $this->assertSame('acc_artikel', app(LayananBimbingan::class)->jenisAcc($pub->fresh()));

        $this->jalani(JenisUjian::Sempro, 0, 80);
        $this->rekomendasi('hasil');
        $p = $this->keBulan(3);
        $l = app(LayananUjian::class);
        $u = $l->daftar($this->s->fresh(), JenisUjian::Semhas, $p, $this->berkas(JenisUjian::Semhas));
        $this->assertSame(TahapSkripsi::Semhas, $this->s->fresh()->tahap);
        $l->batalkan($u);
        $this->assertSame(TahapSkripsi::Penelitian, $this->s->fresh()->tahap);
        $this->assertSame(StatusUjian::Dibatalkan, $u->fresh()->status);
    }

    public function test_penguji_semhas_mengikuti_sempro_dan_bisa_diganti(): void
    {
        $l = app(LayananUjian::class);
        $this->jalani(JenisUjian::Sempro, 0, 80);
        $this->rekomendasi('hasil');
        $p = $this->keBulan(5);
        $u = $l->daftar($this->s->fresh(), JenisUjian::Semhas, $p, $this->berkas(JenisUjian::Semhas));
        foreach ($u->berkas as $b) {
            $l->periksaBerkas($b, 'valid', null, $this->staf);
        }
        $l->selesaiVerifikasi($u->fresh(), $this->staf);

        $u = $u->fresh('dosen');
        $this->assertSame(StatusUjian::PengujiDitetapkan, $u->status);
        $this->assertSame($this->ketua->id, $u->dosen->firstWhere('peran', 'ketua')->dosen_id);
        $this->assertSame($this->anggota->id, $u->dosen->firstWhere('peran', 'anggota')->dosen_id);

        $baru = $this->dosen();
        $l->tetapkanPenguji($u, $this->ketua, $baru, $this->koord);
        $this->assertSame($baru->id, $u->fresh('dosen')->dosen->firstWhere('peran', 'anggota')->dosen_id);
    }

    public function test_laporan_ppl_kp_cukup_diunggah_sekali(): void
    {
        $l = app(LayananUjian::class);
        $sempro = $this->jalani(JenisUjian::Sempro, 0, 80);
        $this->rekomendasi('hasil');
        $p = $this->keBulan(5);

        $syarat = $l->syarat(JenisUjian::Semhas, $this->s->jalur, $this->s->fresh());
        $sekali = $syarat->filter(fn ($x) => filled($x->kunci));
        $this->assertCount(5, $sekali);
        $berkas = collect($this->berkas(JenisUjian::Semhas))->except($sekali->pluck('id'))->all();

        $m = $this->s->mahasiswa->fresh();
        $this->actingAs($m->user);
        Livewire::test(MhsUjian::class)->call('buka')->assertSee('Dari Sempro');

        $u = $l->daftar($this->s->fresh(), JenisUjian::Semhas, $p, $berkas);
        $lama = $sempro->berkas()->with('persyaratan')->get()->keyBy(fn ($b) => $b->persyaratan->kunci);
        foreach ($sekali as $x) {
            $row = $u->berkas()->where('persyaratan_id', $x->id)->first();
            $this->assertSame('valid', $row->status);
            $this->assertSame($lama[$x->kunci]->berkas_id, $row->berkas_id);
        }
        $this->assertSame(StatusUjian::Diajukan, $u->fresh()->status);

        // Penguji Semhas yang bukan penguji Sempro tetap bisa membuka berkas yang dipakai ulang.
        $baru = $this->dosen();
        $u->dosen()->where('peran', 'anggota')->update(['dosen_id' => $baru->id]);
        $this->actingAs($baru->user)->get(route('berkas.show', $lama[$sekali->first()->kunci]->berkas))->assertOk();
    }

    public function test_pengaturan_syarat_cukup_unggah_sekali(): void
    {
        $this->actingAs($this->staf);
        foreach (['sempro', 'semhas'] as $j) {
            Livewire::test(Syarat::class)->set('jenis', $j)->call('baru')
                ->set('nama', 'Sertifikat pelatihan')->set('tipe', 'pdf')->set('sekali', true)->call('simpan')->assertHasNoErrors();
        }
        $this->assertSame(['sertifikat-pelatihan'], Persyaratan::query()->where('nama', 'Sertifikat pelatihan')->pluck('kunci')->unique()->values()->all());

        $p = Persyaratan::query()->where('nama', 'Sertifikat pelatihan')->where('untuk', 'semhas')->first();
        Livewire::test(Syarat::class)->set('jenis', 'semhas')->call('ubah', $p->id)->assertSet('sekali', true)->set('sekali', false)->call('simpan');
        $this->assertNull($p->fresh()->kunci);
    }
}
