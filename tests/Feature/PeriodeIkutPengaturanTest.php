<?php

namespace Tests\Feature;

use App\Enums\Peran;
use App\Enums\StatusUjian;
use App\Livewire\Staf\BukaDarurat;
use App\Models\Periode;
use App\Models\Ujian;
use App\Models\User;
use App\Support\Pengaturan;
use App\Support\PeriodePendaftaran;
use Database\Seeders\PeranIzinSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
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

    public function test_kompre_berjalan_dipersingkat_langsung_tertutup(): void
    {
        $this->travelTo('2026-12-11 09:00');
        app(Pengaturan::class)->set(['periode.kompre.hari_akhir_bulan' => 15]);
        $p = Periode::kompreDibuka();
        $this->assertNotNull($p);

        app(Pengaturan::class)->set(['periode.kompre.hari_akhir_bulan' => 3]);

        // Kompre dipersingkat: tanggal buka bergeser ke depan, jadi langsung tertutup; pendaftar lama tetap diproses.
        $baru = Periode::untuk('kompre', 2026, 12);
        $this->assertSame($p->id, $baru->id);
        $this->assertTrue($baru->buka->gt(today()));
        $this->assertNull(Periode::kompreDibuka());
        $this->assertTrue($baru->masihDiproses());
        $this->assertStringStartsWith('Dibuka', app(PeriodePendaftaran::class)->ringkasan()['kompre']['status']);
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

    public function test_periode_berjalan_dipersingkat_langsung_tutup_tetapi_pendaftar_lama_diproses(): void
    {
        // 15 hari kerja → masih dibuka 11 Des; diubah ke 5 hari → tutup 8 Des (sudah lewat).
        $this->travelTo('2026-12-01 09:00');
        app(Pengaturan::class)->set(['periode.ujian.hari_awal_bulan' => 15]);
        $awal = Periode::untuk('ujian', 2026, 12);
        $this->travelTo('2026-12-11 09:00');
        $this->assertNotNull(Periode::ujianDibuka());

        app(Pengaturan::class)->set(['periode.ujian.hari_awal_bulan' => 5]);

        $this->assertNull(Periode::ujianDibuka());
        $p = Periode::untuk('ujian', 2026, 12);
        $this->assertTrue($p->tutup->lt(today()));
        $this->assertSame($awal->tutup->toDateString(), $p->batas_proses->toDateString());
        $this->assertTrue($p->masihDiproses());
        $this->assertSame('Ditutup', app(PeriodePendaftaran::class)->ringkasan()['ujian']['status']);

        // Pendaftar yang sedang memperbaiki berkas tetap memakai periodenya.
        $u = new Ujian(['status' => StatusUjian::Perbaikan]);
        $u->setRelation('periode', $p);
        $this->assertSame($p->id, Periode::untukPendaftar('ujian', $u)?->id);
        $this->travelTo($awal->tutup->addDay()->setTime(9, 0));
        $this->assertNull(Periode::untukPendaftar('ujian', $u));
    }

    public function test_buka_darurat_oleh_staf(): void
    {
        $this->seed(PeranIzinSeeder::class);
        $this->travelTo('2026-12-11 09:00');
        $this->assertNull(Periode::ujianDibuka());
        $staf = User::factory()->create();
        $staf->assignRole(Peran::Staf->value);
        $this->actingAs($staf);

        $c = Livewire::test(BukaDarurat::class, ['jenis' => 'ujian'])->call('bukaForm')
            ->set('alasan', '')->call('simpan')->assertHasErrors('alasan')
            ->set('sampai', '2027-02-01')->set('alasan', 'Wisuda dimajukan oleh universitas')->call('simpan')->assertHasErrors('sampai')
            ->set('sampai', '2026-12-15')->call('simpan')->assertHasNoErrors()->assertSee('Dibuka darurat sampai');
        $p = Periode::ujianDibuka();
        $this->assertNotNull($p);
        $this->assertSame($staf->id, $p->darurat_oleh);
        $this->assertStringStartsWith('Dibuka darurat', app(PeriodePendaftaran::class)->ringkasan()['ujian']['status']);

        $this->travelTo('2026-12-16 09:00');
        $this->assertNull(Periode::ujianDibuka());
        $this->travelTo('2026-12-11 09:00');
        $c->call('tutupDarurat');
        $this->assertNull(Periode::ujianDibuka());

        $dosen = User::factory()->create();
        $dosen->assignRole(Peran::Dosen->value);
        $this->actingAs($dosen);
        Livewire::test(BukaDarurat::class, ['jenis' => 'ujian'])->assertForbidden();
    }
}
