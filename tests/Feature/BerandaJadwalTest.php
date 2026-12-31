<?php

namespace Tests\Feature;

use App\Enums\JenisUjian;
use App\Services\LayananUjian;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\AlurSkripsi;
use Tests\TestCase;

/** Beranda publik menampilkan seminar/sidang yang sudah dijadwalkan. */
class BerandaJadwalTest extends TestCase
{
    use AlurSkripsi, RefreshDatabase;

    public function test_jadwal_ujian_terdekat_tampil_di_beranda(): void
    {
        $this->get('/')->assertOk()->assertSee('Belum ada jadwal');

        $l = app(LayananUjian::class);
        $p = $this->keBulan(0);
        $u = $l->daftar($this->s->fresh(), JenisUjian::Sempro, $p, $this->berkas(JenisUjian::Sempro));
        foreach ($u->berkas as $b) {
            $l->periksaBerkas($b, 'valid', null, $this->staf);
        }
        $l->selesaiVerifikasi($u->fresh(), $this->staf);
        $l->tetapkanPenguji($u->fresh(), $this->ketua, $this->anggota, $this->koord);
        $this->travelTo($p->tutup->addDays(5)->setTime(8, 0));
        $l->jadwalkan($u->fresh(), now()->addDays(7)->next('Wednesday')->setTime(9, 0), 'Ruang A', null, true);

        $this->get('/')->assertOk()
            ->assertDontSee('Belum ada jadwal')
            ->assertSee('Seminar Proposal')
            ->assertSee($this->s->judul)
            ->assertSee('Ruang A');

        // Lewat harinya → tidak lagi tampil.
        $this->travel(30)->days();
        $this->get('/')->assertSee('Belum ada jadwal');
    }

    public function test_angka_lulus_langsung_bertambah(): void
    {
        $this->get('/')->assertOk()->assertViewHas('angka', fn ($a) => $a['lulus'] === 0);
        $this->s->update(['tahap' => 'lulus', 'tgl_lulus' => today()->toDateString()]);
        $this->get('/')->assertViewHas('angka', fn ($a) => $a['lulus'] === 1);
    }
}
