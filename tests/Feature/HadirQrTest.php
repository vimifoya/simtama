<?php

namespace Tests\Feature;

use App\Enums\JenisUjian;
use App\Enums\Peran;
use App\Livewire\Mahasiswa\Hadir;
use App\Livewire\Staf\HariH;
use App\Models\Mahasiswa;
use App\Models\Ujian;
use App\Services\HadirQr;
use App\Services\LayananUjian;
use App\Support\Pengaturan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Feature\Concerns\AlurSkripsi;
use Tests\TestCase;

/** Absen audiens lewat QR: nonaktif default, dinyalakan staf per seminar di hari-H, kode berganti, kedaluwarsa. */
class HadirQrTest extends TestCase
{
    use AlurSkripsi, RefreshDatabase;

    protected function terjadwal(): Ujian
    {
        $l = app(LayananUjian::class);
        $p = $this->keBulan(0);
        $u = $l->daftar($this->s->fresh(), JenisUjian::Sempro, $p, $this->berkas(JenisUjian::Sempro));
        foreach ($u->berkas as $b) {
            $l->periksaBerkas($b, 'valid', null, $this->staf);
        }
        $l->selesaiVerifikasi($u->fresh(), $this->staf);
        $l->tetapkanPenguji($u->fresh(), $this->ketua, $this->anggota, $this->koord);
        $this->travelTo($p->tutup->addDays(5)->setTime(8, 0));
        $hari = now()->addDays(7)->next('Wednesday')->setTime(9, 0);
        $l->jadwalkan($u->fresh(), $hari, 'Ruang A', null, true);
        $this->travelTo($hari->setTime(9, 10));

        return $u->fresh();
    }

    public function test_absen_qr(): void
    {
        $u = $this->terjadwal();
        $qr = app(HadirQr::class);

        // Nonaktif default.
        $this->assertNotEmpty($qr->hambatan($u));
        Livewire::actingAs($this->staf)->test(HariH::class, ['ujian' => $u])->assertDontSee('Absen QR (opsional)');
        app(Pengaturan::class)->set(['ujian.qr_audiens' => true]);
        $this->assertSame([], $qr->hambatan($u));

        Livewire::actingAs($this->staf)->test(HariH::class, ['ujian' => $u])->assertSee('Absen QR (opsional)')->call('aturQr', true)->assertSee('lewat QR');
        $u->refresh();
        $this->assertTrue($u->qr_aktif);
        $kode = $qr->kode($u);

        $audiens = $this->akun(Peran::Mahasiswa);
        $m = Mahasiswa::query()->create(['user_id' => $audiens->id, 'nim' => 'G1A023001', 'nama' => 'Audiens Satu', 'angkatan' => 2023, 'status' => 'aktif']);

        // Kode sah → "Saya hadir" → tercatat dengan metode qr.
        $this->actingAs($audiens)->get(route('hadir', ['ujian' => $u->kode, 'kode' => $kode]))->assertOk()->assertSee('Saya hadir');
        Livewire::actingAs($audiens)->test(Hadir::class, ['ujian' => $u->kode, 'kode' => $kode])->call('hadir')->assertHasNoErrors()->assertSee('sudah tercatat');
        $this->assertSame('qr', $u->audiens()->where('mahasiswa_id', $m->id)->value('metode'));

        // Kode lama kedaluwarsa setelah lewat toleransi.
        $this->travel(($qr::SLOT_TOLERANSI + 1) * $qr->detik() + 1)->seconds();
        $this->assertFalse($qr->sah($u, $kode));
        $lain = $this->akun(Peran::Mahasiswa);
        Mahasiswa::query()->create(['user_id' => $lain->id, 'nim' => 'G1A023002', 'nama' => 'Audiens Dua', 'angkatan' => 2023, 'status' => 'aktif']);
        Livewire::actingAs($lain)->test(Hadir::class, ['ujian' => $u->kode, 'kode' => $kode])->assertSee('kedaluwarsa')->call('hadir')->assertHasErrors('hadir');

        // Dimatikan & dinyalakan lagi → rahasia baru, kode lama tidak berlaku.
        $kodeKini = $qr->kode($u->fresh());
        $qr->atur($u->fresh(), false);
        $qr->atur($u->fresh(), true);
        $this->assertFalse($qr->sah($u->fresh(), $kodeKini));

        // Penyaji tidak bisa absen sebagai audiens.
        Livewire::actingAs($this->s->mahasiswa->user)->test(Hadir::class, ['ujian' => $u->kode, 'kode' => $qr->kode($u->fresh())])->call('hadir')->assertHasErrors('nim');
        $this->assertSame(1, $u->audiens()->count());
    }

    public function test_qr_hanya_hari_h(): void
    {
        $u = $this->terjadwal();
        app(Pengaturan::class)->set(['ujian.qr_audiens' => true]);
        $this->travel(-1)->days();
        $this->assertContains('QR hanya bisa dinyalakan pada hari pelaksanaan.', app(HadirQr::class)->hambatan($u->fresh()));
    }
}
