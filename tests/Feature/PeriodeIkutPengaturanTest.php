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
}
