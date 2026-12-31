<?php

namespace Tests\Feature;

use App\Enums\JenisUjian;
use App\Enums\TahapSkripsi;
use App\Livewire\Laporan\Index as Laporan;
use App\Services\LaporanProdi;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Feature\Concerns\AlurSkripsi;
use Tests\TestCase;

/** Rekap & laporan prodi: ringkasan, perhatian, ujian per bulan, kelulusan, dosen, CSV, dan akses. */
class LaporanTest extends TestCase
{
    use AlurSkripsi, RefreshDatabase;

    public function test_rekap_dan_akses(): void
    {
        $this->s->update(['tgl_mulai' => today()]);
        $u = $this->jalani(JenisUjian::Sempro, 0, 80);
        $tahun = (int) $u->periode->tahun;
        $lulus = $this->skripsi('G1A022109');
        $lulus->update(['tahap' => TahapSkripsi::Lulus, 'tgl_lulus' => CarbonImmutable::create($tahun, 6, 2), 'nilai_akhir' => 84.5, 'nilai_huruf' => 'A', 'rincian_nilai' => ['bulan' => 7.5]]);
        $l = app(LaporanProdi::class);

        $r = $l->ringkasan($tahun);
        $this->assertSame(1, $r['berjalan']);
        $this->assertSame(1, $r['lulus']);
        $this->assertSame(7.5, $r['rata_bulan']);
        $this->assertSame(1, collect($r['per_tahap'])->firstWhere('tahap', TahapSkripsi::Penelitian)['reguler']);

        $bulan = collect($l->ujianPerBulan($tahun))->firstWhere('bulan', (int) $u->periode->bulan);
        $this->assertSame(['daftar' => 1, 'terlaksana' => 1, 'minor' => 1, 'major' => 0, 'ulang' => 0, 'batal' => 0], $bulan['jenis']['sempro']);

        $dosen = $l->dosen((int) $u->jadwal_mulai->year)->firstWhere('nama', $this->ketua->nama_lengkap);
        $this->assertSame(1, $dosen['ketua']);
        $this->assertSame(1, $l->dosen($tahun)->firstWhere('nama', $this->pu->nama_lengkap)['pu']);

        // 13 bulan setelah Sempro tanpa Semhas → lewat batas; tanpa bimbingan juga tercatat.
        $per = $l->perhatian(CarbonImmutable::parse($u->jadwal_mulai)->addMonths(13));
        $this->assertSame('lewat', $per->first()['tingkat']);
        $this->assertTrue($per->contains('tingkat', 'diam'));
        $this->assertTrue($l->perhatian(CarbonImmutable::parse($u->jadwal_mulai)->addMonths(2))->where('tingkat', '!=', 'diam')->isEmpty());

        // Akses: staf & koordinator boleh, mahasiswa tidak.
        $this->actingAs($this->s->mahasiswa->user)->get(route('laporan'))->assertForbidden();
        $this->actingAs($this->staf)->get(route('laporan', ['tahun' => $tahun]))->assertOk()->assertSee('Sebaran tahap');
        foreach (['ujian', 'kelulusan', 'dosen'] as $tab) {
            Livewire::actingAs($this->koord)->test(Laporan::class)->set('tahun', $tahun)->set('tab', $tab)->assertOk();
        }
        Livewire::actingAs($this->kaprodi)->test(Laporan::class)->set('tahun', $tahun)->set('tab', 'kelulusan')->assertSee('G1A022109')->assertSee('84,50');

        $csv = $this->actingAs($this->staf)->get(route('laporan.csv', ['jenis' => 'kelulusan', 'tahun' => $tahun]));
        $csv->assertOk()->assertDownload("laporan-kelulusan-{$tahun}.csv");
        $this->assertStringContainsString('G1A022109;"Mhs G1A022109";Reguler', $csv->streamedContent());
        $this->actingAs($this->staf)->get('/laporan/rahasia.csv')->assertNotFound();
    }
}
