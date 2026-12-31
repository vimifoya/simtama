<?php

namespace Tests\Feature;

use App\Enums\JenisUjian;
use App\Enums\Peran;
use App\Enums\TahapSkripsi;
use App\Livewire\Pengaturan\Alur;
use App\Models\Faq;
use App\Models\KomprePendaftaran;
use App\Models\PermohonanAcc;
use App\Models\User;
use App\Services\LayananBimbingan;
use App\Services\LayananJudul;
use App\Services\LayananUjian;
use App\Support\Pengaturan;
use App\Support\PetaAlur;
use App\Support\RantaiPersetujuan;
use App\Support\SyaratAlur;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Feature\Concerns\AlurSkripsi;
use Tests\TestCase;

/** Alur skripsi yang diatur admin: tabel syarat per tahap/jalur dan rantai persetujuan. */
class AlurKustomTest extends TestCase
{
    use AlurSkripsi, RefreshDatabase;

    protected function setUp(): void
    {
        $this->siapkan();
        $this->s = $this->skripsi('G1A022401');
        $this->admin = $this->akun(Peran::Admin);
    }

    protected User $admin;

    protected function belumKompre(): void
    {
        KomprePendaftaran::query()->where('mahasiswa_id', $this->s->mahasiswa_id)->delete();
    }

    public function test_bawaan_sama_dengan_aturan_sebelumnya(): void
    {
        $this->assertSame(['sidang'], SyaratAlur::tahapKompre());
        $this->assertSame(132, SyaratAlur::nilai('sks', 'sempro'));
        $this->assertSame(10, SyaratAlur::nilai('log', 'semhas'));
        $this->assertSame(3, SyaratAlur::nilai('jeda', 'sidang', ['publikasi', 'umum']));
        $this->assertSame(0, SyaratAlur::nilai('jeda', 'sidang'));
        $this->assertSame('PU, PP & Koordinator Skripsi', RantaiPersetujuan::teks('acc_proposal'));
        // Simpan tanpa mengubah apa pun tidak menyimpan apa pun.
        foreach (array_keys(SyaratAlur::KELOMPOK) as $k) {
            Livewire::actingAs($this->admin)->test(Alur::class)->call('pilihKelompok', $k)->call('simpanSyarat')->assertHasNoErrors();
        }
        $this->assertSame([], pengaturan('alur.syarat'));
        $this->assertSame(['sks' => 132], ['sks' => pengaturan('sempro.sks_min')]);
    }

    public function test_kompre_jadi_syarat_sempro_dan_teks_ikut(): void
    {
        $l = app(LayananUjian::class);
        $m = $this->s->mahasiswa;
        $this->belumKompre();
        $p = $this->keBulan(0);
        $this->assertSame([], $l->hambatan($m->fresh(), JenisUjian::Sempro, $p));

        Livewire::actingAs($this->admin)->test(Alur::class)->set('isi.sempro.kompre', true)->set('isi.sempro.sks', '')->call('simpanSyarat')->assertHasNoErrors();
        $this->assertStringContainsString('Kompre', implode(' ', $l->hambatan($m->fresh(), JenisUjian::Sempro, $p)));
        $this->assertSame(0, pengaturan('sempro.sks_min'));
        $this->assertSame('Kompre wajib lulus sebelum mendaftar Sempro', Faq::isiAngka('[[alur.kompre]]'));
        $this->assertStringNotContainsString('SKS', Faq::isiAngka('[[alur.syarat.sempro]]'));
        $kunci = array_column(PetaAlur::tahap(), 'kunci');
        $this->assertSame(array_search('sempro', $kunci) - 1, array_search('kompre', $kunci));
        // Judul tetap bebas.
        $this->assertNotContains('Belum lulus Ujian Komprehensif.', app(LayananJudul::class)->hambatan($m->fresh()));

        // Kembali ke bawaan.
        Livewire::actingAs($this->admin)->test(Alur::class)->call('kembalikanSyarat');
        $this->assertSame([], $l->hambatan($m->fresh(), JenisUjian::Sempro, $p));
    }

    public function test_aturan_khusus_publikasi_dan_transisi_tidak_memengaruhi_umum(): void
    {
        Livewire::actingAs($this->admin)->test(Alur::class)->call('pilihKelompok', 'publikasi')
            ->set('isi.sempro.log', '4')->set('isi.sidang.toefl', '')->set('isi.sidang.jeda', '9')->call('simpanSyarat')->assertHasErrors('isi.sidang.batas')
            ->set('isi.sidang.jeda', '2')->call('simpanSyarat')->assertHasNoErrors();
        $this->assertSame(4, SyaratAlur::nilai('log', 'sempro', ['publikasi', 'umum']));
        $this->assertSame(10, SyaratAlur::nilai('log', 'sempro'));
        $this->assertSame(0, SyaratAlur::nilai('toefl', 'sidang', ['publikasi', 'umum']));
        $this->assertSame(430, SyaratAlur::nilai('toefl', 'sidang'));
        $pub = $this->skripsi('G1A022402', 'publikasi');
        $this->assertSame(4, app(LayananBimbingan::class)->minLog($pub, 'acc_proposal'));
        $this->assertSame(10, app(LayananBimbingan::class)->minLog($this->s, 'acc_proposal'));
        // Perubahan umum tetap diwarisi kelompok yang tidak mengubahnya.
        app(Pengaturan::class)->set(['sempro.sks_min' => 125]);
        $this->assertSame(125, SyaratAlur::nilai('sks', 'sempro', ['transisi', 'umum']));
    }

    public function test_pendaftar_lama_tidak_terkena_aturan_baru(): void
    {
        $l = app(LayananUjian::class);
        $this->belumKompre();
        $p = $this->keBulan(0);
        $u = $l->daftar($this->s, JenisUjian::Sempro, $p, $this->berkas(JenisUjian::Sempro));
        app(Pengaturan::class)->set(['alur.syarat' => ['umum' => ['sempro' => ['kompre' => true, 'ipk' => 4]]]]);
        foreach ($u->berkas as $b) {
            $l->periksaBerkas($b, 'valid', null, $this->staf);
        }
        $l->selesaiVerifikasi($u->fresh(), $this->staf);
        $this->assertNotSame('diajukan', $u->fresh()->status->value);
        $this->assertTrue($u->fresh()->status->berjalan());
    }

    public function test_rantai_persetujuan_diubah_untuk_permohonan_baru(): void
    {
        $b = app(LayananBimbingan::class);
        $lama = $b->buatPermohonan($this->s, 'ganti_judul', null, 'x', ['judul' => 'Baru', 'log' => 'baru']);
        $this->assertSame(3, $lama->persetujuan()->count());
        Livewire::actingAs($this->admin)->test(Alur::class, ['tab' => 'persetujuan'])->set('tab', 'persetujuan')
            ->set('rantai.pindah_jalur', ['pu' => false, 'pp' => false, 'koord' => false, 'kaprodi' => false])->call('simpanRantai')->assertHasErrors('rantai.pindah_jalur')
            ->set('rantai.pindah_jalur.kaprodi', true)->set('rantai.rekomendasi_semhas.pp', false)->call('simpanRantai')->assertHasNoErrors();
        $this->assertSame(['kaprodi'], RantaiPersetujuan::peran('pindah_jalur'));
        $this->assertSame(['pu'], RantaiPersetujuan::peran('rekomendasi_semhas'));
        $this->assertSame(3, $lama->persetujuan()->count());

        // Rekomendasi Semhas cukup PU: sekali setuju langsung selesai.
        $this->s->update(['tahap' => TahapSkripsi::Penelitian]);
        $p = $b->buatPermohonan($this->s->fresh(), 'rekomendasi_semhas', null, null);
        $this->assertSame(['pu'], $p->persetujuan()->pluck('peran')->all());
        $b->putuskanAcc($p->persetujuan()->first(), $this->pu->user, true, null);
        $this->assertSame('disetujui', PermohonanAcc::query()->find($p->id)->status);
    }

    public function test_halaman_hanya_admin(): void
    {
        $this->actingAs($this->staf)->get(route('pengaturan.alur'))->assertForbidden();
        $this->actingAs($this->admin)->get(route('pengaturan.alur'))->assertOk()->assertSee('Syarat tiap tahap');
        $this->get(route('pengaturan.alur', ['tab' => 'persetujuan']))->assertOk()->assertSee('Rekomendasi Sidang');
        $this->get(route('laporan.csv', 'kompre-sidang'))->assertOk();
    }
}
