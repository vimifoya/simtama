<?php

namespace Tests\Feature;

use App\Models\Berkas;
use App\Models\HariLibur;
use App\Models\SkalaNilai;
use App\Services\PenyimpananBerkas;
use App\Support\KalenderKerja;
use App\Support\Pengaturan;
use App\Support\PeriodePendaftaran;
use Carbon\CarbonImmutable;
use Database\Seeders\PengaturanAwalSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PengaturanTest extends TestCase
{
    use RefreshDatabase;

    public function test_pengaturan_default_dan_simpan(): void
    {
        $p = app(Pengaturan::class);
        $this->assertSame([1, 2, 3, 4], $p->get('kalender.staf.hari_kerja'));
        $this->assertSame([1, 2, 3, 4, 5], $p->get('kalender.dosen.hari_kerja'));

        $p->set(['revisi.minor_hari' => 7]);
        $this->assertSame(7, app(Pengaturan::class)->get('revisi.minor_hari'));
    }

    public function test_dua_kalender_kerja_dan_hari_libur(): void
    {
        $k = app(KalenderKerja::class);
        $jumat = CarbonImmutable::parse('2026-12-11');
        $this->assertFalse($k->isHariKerja(KalenderKerja::STAF, $jumat));
        $this->assertTrue($k->isHariKerja(KalenderKerja::DOSEN, $jumat));

        HariLibur::create(['tanggal' => '2026-12-10', 'keterangan' => 'Libur']);
        $k = new KalenderKerja(app(Pengaturan::class));
        // Rabu 9 Des + 1 hari kerja staf: Kamis libur, Jumat-Minggu bukan hari kerja → Senin 14 Des.
        $this->assertSame('2026-12-14', $k->tambahHariKerja(KalenderKerja::STAF, CarbonImmutable::parse('2026-12-09'), 1)->toDateString());
        $this->assertSame('2026-12-11', $k->tambahHariKerja(KalenderKerja::DOSEN, CarbonImmutable::parse('2026-12-09'), 1)->toDateString());
    }

    public function test_periode_pendaftaran_awal_dan_akhir_bulan(): void
    {
        $p = app(PeriodePendaftaran::class);
        $ujian = $p->ujian(2026, 12);
        $this->assertSame('2026-12-01', $ujian['mulai']->toDateString());
        $this->assertSame('2026-12-08', $ujian['selesai']->toDateString()); // Sel–Kam, Sen–Sel
        $kompre = $p->kompre(2026, 12);
        $this->assertSame('2026-12-24', $kompre['mulai']->toDateString());
        $this->assertSame('2026-12-31', $kompre['selesai']->toDateString());
    }

    public function test_batas_revisi_mengikuti_pengaturan(): void
    {
        $dari = CarbonImmutable::parse('2026-12-09');
        $k = app(KalenderKerja::class);
        $this->assertSame('2027-01-08', $k->batasRevisi('minor', $dari)->toDateString());
        $this->assertNull($k->batasRevisi('ulang', $dari));

        app(Pengaturan::class)->set(['revisi.satuan' => 'kerja_dosen', 'revisi.minor_hari' => 5]);
        $this->assertSame('2026-12-16', app(KalenderKerja::class)->batasRevisi('minor', $dari)->toDateString());
    }

    public function test_konversi_nilai_huruf(): void
    {
        $this->seed(PengaturanAwalSeeder::class);
        $this->assertSame('A', SkalaNilai::konversi(80)->huruf);
        $this->assertSame('B+', SkalaNilai::konversi(79.99)->huruf);
        $this->assertSame('E', SkalaNilai::konversi(0)->huruf);
    }

    public function test_berkas_mencatat_disk_dan_tetap_terbaca_setelah_disk_aktif_diganti(): void
    {
        Storage::fake('berkas_lokal');
        Storage::fake('gdrive');
        config(['filesystems.disks.gdrive.sharedDriveId' => 'drive-id', 'filesystems.disks.gdrive.serviceAccountJson' => '/tmp/sa.json']);
        $s = app(PenyimpananBerkas::class);

        $lama = $s->simpan(UploadedFile::fake()->create('lama.pdf'), 'uji');
        $this->assertSame('berkas_lokal', $lama->disk);

        $this->assertTrue($s->diskSiap('gdrive'));
        app(Pengaturan::class)->set(['penyimpanan.disk_aktif' => 'gdrive']);
        $baru = app(PenyimpananBerkas::class)->simpan(UploadedFile::fake()->create('baru.pdf'), 'uji');

        $this->assertSame('gdrive', $baru->disk);
        Storage::disk('gdrive')->assertExists($baru->path);
        Storage::disk('berkas_lokal')->assertExists(Berkas::find($lama->id)->path);
    }

    public function test_disk_tanpa_kredensial_tidak_siap(): void
    {
        config(['filesystems.disks.gdrive.sharedDriveId' => null]);
        $this->assertFalse(app(PenyimpananBerkas::class)->diskSiap('gdrive'));
        $this->assertTrue(app(PenyimpananBerkas::class)->diskSiap('berkas_lokal'));
    }
}
