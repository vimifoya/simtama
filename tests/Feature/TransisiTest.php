<?php

namespace Tests\Feature;

use App\Enums\JenisUjian;
use App\Enums\Peran;
use App\Enums\TahapSkripsi;
use App\Livewire\Staf\Transisi;
use App\Models\Dosen;
use App\Models\Mahasiswa;
use App\Models\Periode;
use App\Services\ImporMigrasi;
use App\Services\LaporanProdi;
use App\Services\LayananKompre;
use App\Services\LayananUjian;
use App\Support\Pengaturan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;
use Tests\Feature\Concerns\AlurSkripsi;
use Tests\TestCase;

/** Mahasiswa transisi: Kompre sebelum Sidang (bukan Sempro), penanda otomatis/manual, impor data migrasi, rekap. */
class TransisiTest extends TestCase
{
    use AlurSkripsi, RefreshDatabase;

    protected function kompreDihapus(): Mahasiswa
    {
        $m = $this->s->mahasiswa;
        $m->kompre()->delete();

        return $m->fresh();
    }

    protected function label(Mahasiswa $m, JenisUjian $j): array
    {
        return array_column(app(LayananUjian::class)->cek($m, $j), 0);
    }

    public function test_kompre_sebelum_sempro_kecuali_transisi(): void
    {
        $m = $this->kompreDihapus();
        $this->s->update(['tgl_mulai' => '2026-01-10']);
        $l = app(LayananUjian::class);

        // Bukan transisi: Kompre syarat Sempro.
        $this->assertFalse($this->s->fresh()->isTransisi());
        $this->assertContains('Belum terpenuhi: Lulus Ujian Komprehensif.', $l->hambatan($m, JenisUjian::Sempro, null));

        // Transisi otomatis dari tanggal batas: Kompre pindah ke Sidang.
        app(Pengaturan::class)->set(['kompre.transisi_sebelum' => '2026-06-01']);
        $m = $m->fresh();
        $this->assertTrue($m->skripsiAktif->isTransisi());
        $this->assertNotContains('Lulus Ujian Komprehensif', $this->label($m, JenisUjian::Sempro));
        $this->assertContains('Lulus Ujian Komprehensif (mahasiswa transisi)', $this->label($m, JenisUjian::Sidang));
        $this->assertContains('Belum terpenuhi: Lulus Ujian Komprehensif (mahasiswa transisi).', $l->hambatan($m, JenisUjian::Sidang, null));

        // Staf bisa menimpa: bukan transisi.
        Livewire::actingAs($this->staf)->test(Transisi::class)->assertSee($m->nim)->call('atur', $this->s->id, 'tidak');
        $this->assertFalse($this->s->fresh()->isTransisi());
        Livewire::actingAs($this->staf)->test(Transisi::class)->call('atur', $this->s->id, 'otomatis');
        $this->assertTrue($this->s->fresh()->isTransisi());

        // Rekap menampilkan transisi yang belum lulus Kompre; setelah dicatat lulus, hilang.
        $this->assertSame([$m->nim], app(LaporanProdi::class)->transisiBelumKompre()->map(fn ($s) => $s->mahasiswa->nim)->all());
        app(LayananKompre::class)->catatLama($m, Periode::untuk('kompre', 2025, 11), 'Rekayasa Perangkat Lunak', 78, $this->staf);
        $this->assertCount(0, app(LaporanProdi::class)->transisiBelumKompre());
        $this->assertNotContains('Belum terpenuhi: Lulus Ujian Komprehensif (mahasiswa transisi).', $l->hambatan($m->fresh(), JenisUjian::Sidang, null));

        $this->actingAs($m->user)->get(route('kelola.transisi'))->assertForbidden();
    }

    public function test_impor_data_migrasi(): void
    {
        $nip = fn (Dosen $d) => $d->nip;
        $mhs = fn (string $nim) => Mahasiswa::query()->create(['user_id' => $this->akun(Peran::Mahasiswa)->id, 'nim' => $nim, 'nama' => 'M '.$nim, 'angkatan' => 2020, 'sks_lulus' => 144, 'status' => 'aktif']);
        $mhs('G1A020001');
        $mhs('G1A020002');
        $csv = implode("\n", [
            str_replace(';', ';', ImporMigrasi::KOLOM),
            "G1A020001;Sistem Pakar Diagnosa Hama Kopi Berbasis Web;Rekayasa Perangkat Lunak;reguler;{$nip($this->pu)};{$nip($this->pp)};sidang;2025-02-03;2025-05-14;81,5;2026-03-11;84;6",
            "G1A020002;Deteksi Objek Kendaraan dengan YOLO Ringan;Rekayasa Perangkat Lunak;publikasi;{$nip($this->pu)};{$nip($this->pp)};artikel;;2026-08-12;80;;;",
            "G1A029999;Judul Mahasiswa Tidak Ada di Master;Rekayasa Perangkat Lunak;reguler;{$nip($this->pu)};{$nip($this->pp)};penelitian;;2026-01-05;80;;;",
            "G1A020001;Judul Kedua untuk Mahasiswa Sama;Rekayasa Perangkat Lunak;reguler;{$nip($this->pu)};{$nip($this->pp)};sidang;;2025-05-14;80;;;",
        ]);
        Livewire::actingAs($this->staf)->test(Transisi::class)
            ->set('csv', UploadedFile::fake()->createWithContent('migrasi.csv', $csv))->call('impor')
            ->assertSet('hasilImpor.dibuat', 2)->assertSee('NIM belum ada')->assertSee('sudah punya skripsi aktif');

        $m = Mahasiswa::query()->where('nim', 'G1A020001')->first();
        $s = $m->skripsiAktif;
        $this->assertTrue($s->data_migrasi);
        $this->assertTrue($s->isTransisi());
        $this->assertSame(TahapSkripsi::Sidang, $s->tahap);
        $l = app(LayananUjian::class);
        $this->assertEquals(81.5, (float) $l->lulus($s, JenisUjian::Sempro, true)->nilai);
        $this->assertTrue($l->lulus($s, JenisUjian::Semhas, true)->data_migrasi);
        $this->assertSame(6, $s->log()->where('fase', 'pra_sidang')->where('status', 'disetujui')->count());
        $this->assertSame($this->pu->id, $s->pu->dosen_id);
        $this->assertContains('Belum terpenuhi: Lulus Ujian Komprehensif (mahasiswa transisi).', $l->hambatan($m, JenisUjian::Sidang, null));

        $pub = Mahasiswa::query()->where('nim', 'G1A020002')->first()->skripsiAktif;
        $this->assertSame(TahapSkripsi::Artikel, $pub->tahap);
        $this->assertSame('2026-08-12', $pub->tgl_mulai->toDateString(), 'tgl_mulai default = tanggal Sempro');
    }
}
