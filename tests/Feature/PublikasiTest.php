<?php

namespace Tests\Feature;

use App\Enums\JenisUjian;
use App\Enums\TahapSkripsi;
use App\Livewire\Mahasiswa\Artikel as MhsArtikel;
use App\Models\Artikel;
use App\Services\LayananArtikel;
use App\Services\LayananBimbingan;
use App\Services\LayananKelulusan;
use App\Services\LayananUjian;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;
use Tests\Feature\Concerns\AlurSkripsi;
use Tests\TestCase;

/** Fase 5: jalur publikasi Sempro → persetujuan submit → artikel & LoA → rekomendasi → Sidang (+nilai publikasi) → lulus. */
class PublikasiTest extends TestCase
{
    use AlurSkripsi, RefreshDatabase;

    protected function setUp(): void
    {
        $this->siapkan();
        $this->s = $this->skripsi('G1A022201', 'publikasi');
    }

    public function test_alur_publikasi_sampai_lulus(): void
    {
        $l = app(LayananUjian::class);
        $b = app(LayananBimbingan::class);
        $this->jalani(JenisUjian::Sempro, 0, 80);
        $this->assertSame(TahapSkripsi::Artikel, $this->s->fresh()->tahap);
        $m = $this->s->mahasiswa;

        // Submit belum boleh sebelum disetujui PU & PP.
        $this->actingAs($m->user);
        Livewire::test(MhsArtikel::class)->assertSee('Ke Bimbingan')->assertDontSee('Catat pengiriman');
        $this->assertSame('acc_artikel', $b->jenisAcc($this->s->fresh()));
        $acc = $this->rekomendasi('artikel');
        $this->assertSame('disetujui', $acc->status);
        $this->assertSame(2, $acc->persetujuan()->count());

        // Catat pengiriman lalu perkembangan dari jurnal.
        $lc = Livewire::test(MhsArtikel::class)->call('baru')
            ->set('venue', 'Jurnal Rekursif')->set('jenis', 'jurnal')->set('peringkat', 'sinta2')
            ->set('naskah', UploadedFile::fake()->create('artikel.pdf', 50, 'application/pdf'))->call('simpan')->assertHasNoErrors();
        $a = Artikel::query()->sole();
        $this->assertSame('disubmit', $a->status);
        $this->assertSame(100, $a->skorPeringkat());
        $this->assertTrue($this->pu->user->notifications()->where('data->judul', 'Artikel disubmit')->exists());
        $this->assertNotEmpty(app(LayananArtikel::class)->hambatanSubmit($this->s->fresh()));

        $lc->call('pilih', $a->id)->set('status', 'revisi')->call('perbarui')->assertHasErrors('catatan')
            ->set('catatan', 'Perbaiki abstrak')->call('perbarui')->assertHasNoErrors();
        $lc->call('pilih', $a->id)->set('status', 'diterima')->call('perbarui')->assertHasErrors('berkas')
            ->set('berkas', UploadedFile::fake()->create('loa.pdf', 20, 'application/pdf'))->call('perbarui')->assertHasNoErrors();
        $a->refresh();
        $this->assertSame('diterima', $a->status);
        $this->assertNotNull($a->loa_id);
        $this->assertSame(3, $a->riwayat()->count());
        $this->assertSame(TahapSkripsi::Sidang, $this->s->fresh()->tahap);

        // Sidang: minimal 3 bulan sejak Sempro + rekomendasi PU, PP, Koordinator Prodi.
        $p = $this->keBulan(2);
        $m = $m->fresh();
        $this->assertContains('Belum terpenuhi: Minimal 3 bulan sejak Sempro.', $l->hambatan($m, JenisUjian::Sidang, $p));
        $this->assertSame('rekomendasi_sidang', $b->jenisAcc($this->s->fresh()));
        $rek = $this->rekomendasi('artikel');
        $b->putuskanAcc($rek->persetujuan()->where('peran', 'kaprodi')->first(), $this->kaprodi, true, null);
        $p = $this->keBulan(4);
        $this->assertSame([], $l->hambatan($m->fresh(), JenisUjian::Sidang, $p));
        $syarat = $l->syarat(JenisUjian::Sidang, $this->s->jalur, $this->s->fresh());
        $this->assertTrue($syarat->contains('nama', 'Korespondensi jurnal/prosiding'));
        $this->assertFalse($syarat->contains('kondisi', 'lewat_batas'));

        $sidang = $this->jalani(JenisUjian::Sidang, 4, 90, ['skor_toefl' => 480, 'persen_turnitin' => 9], 88);
        $this->assertEquals(90, (float) $sidang->nilai);
        $this->assertEquals(88, (float) $sidang->nilai_artikel);
        $s = $this->s->fresh();
        $this->assertSame(TahapSkripsi::RevisiAkhir, $s->tahap);

        // Kelulusan: 80×20% + 88×25% + 90×25% + 100×30% (≤ 6 bulan) = 90,5
        $k = app(LayananKelulusan::class);
        $k->ajukan($s, $k->syarat($s)->mapWithKeys(fn ($p) => [$p->id => UploadedFile::fake()->create('a.'.$p->ekstensi()[0], 10)])->all());
        foreach ($s->berkasAkhir()->with('skripsi')->get() as $ba) {
            $k->periksa($ba, 'valid', null, $this->staf);
        }
        $k->selesaiPeriksa($s->fresh());
        $k->sahkan($s->fresh(), $this->staf, today());
        $s->refresh();
        $this->assertSame(TahapSkripsi::Lulus, $s->tahap);
        $this->assertEquals(90.5, $s->nilai_akhir);
        $this->assertSame(['sempro', 'artikel', 'sidang', 'durasi'], array_column($s->rincian_nilai['komponen'], 'kode'));
        $this->assertStringContainsString('Jurnal Rekursif', $s->rincian_nilai['komponen'][1]['ket']);
        $this->actingAs($m->user)->get(route('kelulusan.pdf', $s))->assertOk();
    }

    public function test_sidang_publikasi_lewat_enam_bulan_butuh_surat_dan_reguler_tidak_bisa_buka_artikel(): void
    {
        $l = app(LayananUjian::class);
        $this->jalani(JenisUjian::Sempro, 0, 80);
        $this->keBulan(7);
        $info = $l->batasWaktu($this->s->fresh(), JenisUjian::Sidang);
        $this->assertSame('Sempro', $info['dari']);
        $this->assertTrue($info['lewat']);
        $this->assertTrue($l->syarat(JenisUjian::Sidang, $this->s->jalur, $this->s->fresh())->contains('kondisi', 'lewat_batas'));

        $reg = $this->skripsi('G1A022202');
        $this->actingAs($reg->mahasiswa->user)->get(route('mahasiswa.artikel'))->assertForbidden();
    }
}
