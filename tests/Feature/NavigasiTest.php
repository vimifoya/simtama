<?php

namespace Tests\Feature;

use App\Enums\StatusUjian;
use App\Models\Panduan;
use App\Models\Ujian;
use App\Support\Navigasi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\Feature\Concerns\AlurSkripsi;
use Tests\TestCase;

/** Tombol Kembali ke halaman induk + jejak halaman (breadcrumb) di layout aplikasi. */
class NavigasiTest extends TestCase
{
    use AlurSkripsi, RefreshDatabase;

    private function kembaliKe(string $url): string
    {
        return 'href="'.$url.'" wire:navigate data-kembali';
    }

    public function test_halaman_menu_tanpa_kembali_dan_berjejak_grup(): void
    {
        $mhs = $this->s->mahasiswa->user;
        $this->actingAs($mhs)->get(route('mahasiswa.bimbingan'))->assertOk()
            ->assertDontSee('data-kembali', false)->assertSee('Jejak halaman', false)->assertSee('Pengajuan judul &amp; bimbingan', false);
        $this->get(route('dashboard'))->assertOk()->assertDontSee('data-kembali', false)->assertDontSee('Jejak halaman', false);
    }

    public function test_halaman_turunan_kembali_ke_induk(): void
    {
        $mhs = $this->s->mahasiswa->user;
        $p = Panduan::query()->firstOrFail();
        $this->actingAs($mhs)->get(route('panduan.show', $p))->assertOk()->assertSee($this->kembaliKe(route('panduan.index')), false)->assertSee('Kembali ke Pusat panduan');
        $this->get(route('notifikasi.index'))->assertOk()->assertSee($this->kembaliKe(route('dashboard')), false);
        $this->get(route('profile.edit'))->assertOk()->assertSee($this->kembaliKe(route('dashboard')), false);
        $this->get(route('dosen.profil', $this->pu))->assertOk()->assertSee($this->kembaliKe(route('mahasiswa.dosen')), false);

        $this->actingAs($this->staf)->get(route('dosen.profil', $this->pu))->assertOk()->assertSee($this->kembaliKe(route('dosen.direktori')), false)
            ->assertSee('data-tur="menu:dosen.direktori" class="navlink navlink-on"', false);
        $this->get(route('master.dosen.jadwal', $this->pu))->assertOk()->assertSee($this->kembaliKe(route('master.dosen')), false)->assertSee('Data master');

        $u = Ujian::query()->create(['skripsi_id' => $this->s->id, 'jenis' => 'sempro', 'jalur' => $this->s->jalur, 'periode_id' => $this->keBulan(1)->id,
            'percobaan_ke' => 1, 'status' => StatusUjian::Dijadwalkan, 'judul' => $this->s->judul, 'sks_saat_daftar' => 140]);
        $this->get(route('kelola.ujian.hari', $u))->assertOk()->assertSee($this->kembaliKe(route('kelola.ujian', ['periode' => $u->periode_id])), false)->assertSee('Kembali ke Seminar &amp; sidang', false);
    }

    public function test_peta_induk_menunjuk_route_yang_ada(): void
    {
        foreach (Navigasi::induk() as $anak => $induk) {
            $this->assertTrue(Route::has($anak), $anak);
            if (is_string($induk)) {
                $this->assertTrue(Route::has($induk), $induk);
            }
        }
        $foto = Route::getRoutes()->getByName('akun.foto');
        $foto->bind(request()->create('/akun/'.$this->staf->id.'/foto'));
        $this->assertSame(route('profile.edit'), Navigasi::untuk($this->staf, $foto, 'Foto')['kembali']['url']);
    }
}
