<?php

namespace Tests\Feature;

use App\Models\Periode;
use App\Support\Pengaturan;
use App\Support\PeriodePendaftaran;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Lama pendaftaran yang diubah admin berlaku untuk periode yang belum dibuka, bukan yang sudah berjalan. */
class PeriodeIkutPengaturanTest extends TestCase
{
    use RefreshDatabase;

    public function test_periode_belum_dibuka_mengikuti_pengaturan_baru(): void
    {
        // Jumat 11 Des 2026; Kompre 5 hari kerja terakhir → belum dibuka.
        $this->travelTo('2026-12-11 09:00');
        $awal = Periode::untuk('kompre', 2026, 12);
        $this->assertTrue(now()->lt($awal->buka));
        $this->assertNull(Periode::kompreDibuka());

        app(Pengaturan::class)->set(['periode.kompre.hari_akhir_bulan' => 15]);

        $baru = Periode::kompreDibuka();
        $this->assertNotNull($baru);
        $this->assertSame($awal->id, $baru->id);
        $this->assertTrue($baru->buka->lt($awal->buka));
        // Beranda memakai tanggal yang sama dengan pendaftaran.
        $this->assertTrue(app(PeriodePendaftaran::class)->ringkasan()['kompre']['mulai']->equalTo($baru->buka));
    }

    public function test_periode_yang_sudah_dibuka_tidak_bergeser(): void
    {
        $this->travelTo('2026-12-11 09:00');
        app(Pengaturan::class)->set(['periode.kompre.hari_akhir_bulan' => 15]);
        $p = Periode::kompreDibuka();
        $this->assertNotNull($p);

        app(Pengaturan::class)->set(['periode.kompre.hari_akhir_bulan' => 3]);

        $this->assertSame($p->buka->toDateString(), Periode::untuk('kompre', 2026, 12)->buka->toDateString());
        $this->assertNotNull(Periode::kompreDibuka());
    }

    public function test_periode_ujian_berjalan_diperpanjang_saat_lama_pendaftaran_ditambah(): void
    {
        // Periode Desember (5 hari kerja awal) sudah dibuat lalu ditutup; Jumat 11 Des admin ubah ke 15 hari.
        $this->travelTo('2026-12-01 09:00');
        $awal = Periode::untuk('ujian', 2026, 12);
        $this->travelTo('2026-12-11 09:00');
        $this->assertNull(Periode::ujianDibuka());

        app(Pengaturan::class)->set(['periode.ujian.hari_awal_bulan' => 15]);

        $p = Periode::ujianDibuka();
        $this->assertNotNull($p);
        $this->assertSame($awal->id, $p->id);
        $this->assertSame($awal->buka->toDateString(), $p->buka->toDateString());
        $this->assertTrue($p->tutup->gt($awal->tutup));
        $this->assertSame('Sedang dibuka', app(PeriodePendaftaran::class)->ringkasan()['ujian']['status']);
    }

    public function test_periode_yang_sudah_lewat_tidak_dibuka_kembali_bila_tutup_baru_sudah_lewat(): void
    {
        $this->travelTo('2026-12-01 09:00');
        $awal = Periode::untuk('ujian', 2026, 12);
        $this->travelTo('2026-12-28 09:00');

        app(Pengaturan::class)->set(['periode.ujian.hari_awal_bulan' => 10]);

        $this->assertNull(Periode::ujianDibuka());
        $this->assertSame($awal->tutup->toDateString(), Periode::untuk('ujian', 2026, 12)->tutup->toDateString());
    }
}
