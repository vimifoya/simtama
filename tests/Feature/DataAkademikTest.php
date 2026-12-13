<?php

namespace Tests\Feature;

use App\Enums\Peran;
use App\Livewire\Akademik\Pengesahan;
use App\Livewire\Mahasiswa\DataAkademik as Halaman;
use App\Models\DataAkademik;
use App\Models\KomprePendaftaran;
use App\Models\Mahasiswa;
use App\Models\Periode;
use App\Models\RiwayatTransisi;
use App\Services\LayananAkademik;
use App\Services\LayananKompre;
use App\Support\Tugas;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;
use Tests\Feature\Concerns\AlurSkripsi;
use Tests\TestCase;

/** Data akademik mahasiswa reguler: diisi mahasiswa + transkrip, disahkan PA (cadangan setelah batas), dipakai syarat ujian. */
class DataAkademikTest extends TestCase
{
    use AlurSkripsi, RefreshDatabase;

    protected function setUp(): void
    {
        $this->siapkan();
        config(['simtama.akademik_wajib_sah' => true]);
    }

    private function mhs(): Mahasiswa
    {
        return Mahasiswa::query()->create(['user_id' => $this->akun(Peran::Mahasiswa)->id, 'nim' => 'G1A022301', 'nama' => 'Mhs Akademik', 'angkatan' => 2022, 'status' => 'aktif', 'dosen_pa_id' => $this->pu->id]);
    }

    private function kirim(Mahasiswa $m, int $sks, string $ipk, string $de = '0'): void
    {
        Livewire::actingAs($m->user)->test(Halaman::class)->call('buka')
            ->set('sks_lulus', $sks)->set('ipk', $ipk)->set('ada_de', $de)
            ->set('transkrip', UploadedFile::fake()->create('transkrip.pdf', 100, 'application/pdf'))
            ->call('kirim')->assertHasNoErrors();
    }

    public function test_isi_sahkan_betulkan_dan_cadangan(): void
    {
        $m = $this->mhs();
        $kompre = app(LayananKompre::class);
        $this->assertContains('Isi data akademik (SKS, IPK, transkrip) dan tunggu pengesahan Dosen PA.', $kompre->hambatan($m, null));

        $this->kirim($m, 122, '3,41');
        $d = DataAkademik::query()->latest('id')->first();
        $this->assertSame('menunggu', $d->status);
        $this->assertNotNull($d->transkrip_id);
        $this->assertSame(['Data akademik sedang menunggu pengesahan Dosen PA.'], app(LayananAkademik::class)->hambatan($m));
        $this->assertSame(1, Tugas::perMenu($this->pu->user)['/data-akademik/pengesahan'] ?? 0);
        $this->assertArrayNotHasKey('/data-akademik/pengesahan', Tugas::perMenu($this->staf));

        // Staf belum boleh sebelum batas PA.
        Livewire::actingAs($this->staf)->test(Pengesahan::class)->call('sahkan', $d->id)->assertForbidden();

        // PA membetulkan angka lalu mengesahkan.
        Livewire::actingAs($this->pu->user)->test(Pengesahan::class)->call('betulkan', $d->id)->set('sks_lulus', 120)->call('simpanBetulkan')->assertHasNoErrors();
        $d->refresh();
        $this->assertSame('sah', $d->status);
        $this->assertSame('pa', $d->peran_pengesah);
        $this->assertSame(122, $d->isian_awal['sks_lulus']);
        $this->assertSame(120, $m->fresh()->sks_lulus);
        $this->assertSame([], app(LayananAkademik::class)->hambatan($m->fresh()));

        // Kiriman berikutnya: PA tidak merespons → staf boleh setelah batas hari kerja dosen.
        $this->kirim($m, 132, '3,45', '1');
        $d2 = DataAkademik::query()->latest('id')->first();
        $this->travel(10)->days();
        $this->assertSame(1, app(LayananAkademik::class)->ingatkanLewatBatas());
        $this->assertSame(1, Tugas::perMenu($this->staf)['/data-akademik/pengesahan'] ?? 0);
        Livewire::actingAs($this->staf)->test(Pengesahan::class)->call('sahkan', $d2->id)->assertHasNoErrors();
        $this->assertSame('staf', $d2->fresh()->peran_pengesah);
        $this->assertContains('Masih ada nilai D/E di transkrip.', app(LayananAkademik::class)->hambatan($m->fresh()));

        // Ditolak dengan catatan.
        $this->kirim($m, 133, '3,46');
        $d3 = DataAkademik::query()->latest('id')->first();
        Livewire::actingAs($this->pu->user)->test(Pengesahan::class)->call('tolak', $d3->id)->set('catatan', 'Transkrip buram')->call('kirimTolak')->assertHasNoErrors();
        $this->assertSame('ditolak', $d3->fresh()->status);
        Livewire::actingAs($m->user)->test(Halaman::class)->assertSee('Transkrip buram');
    }

    public function test_wajib_diperbarui_setelah_ujian_dan_transisi_dikecualikan(): void
    {
        $m = $this->mhs();
        $this->kirim($m, 125, '3,10');
        app(LayananAkademik::class)->sahkan(DataAkademik::query()->first(), $this->pu->user);

        $this->travel(5)->days();
        KomprePendaftaran::query()->create(['mahasiswa_id' => $m->id, 'periode_id' => Periode::untuk('kompre', 2026, 6)->id, 'kbk' => 'Rekayasa Perangkat Lunak', 'tema' => 'x', 'status' => 'lulus', 'jadwal' => now()]);
        $this->travel(1)->days();
        $this->assertSame(['Perbarui data akademik setelah Ujian Komprehensif dan tunggu pengesahan Dosen PA.'], app(LayananAkademik::class)->hambatan($m->fresh()));

        RiwayatTransisi::query()->create(['mahasiswa_id' => $m->id, 'status' => 'sah']);
        $this->assertFalse(app(LayananAkademik::class)->berlaku($m->fresh()));
        $this->assertSame([], app(LayananAkademik::class)->hambatan($m->fresh()));
    }

    public function test_transisi_boleh_memperbarui_tanpa_diblokir(): void
    {
        $m = $this->mhs();
        $m->update(['sks_lulus' => 110, 'ipk' => 3.0]);
        $r = RiwayatTransisi::query()->create(['mahasiswa_id' => $m->id, 'status' => 'draf']);
        $ak = app(LayananAkademik::class);

        // Riwayat belum sah: halaman belum dibuka.
        $this->assertFalse($ak->bisaPerbarui($m->fresh()));
        $this->actingAs($m->user)->get(route('mahasiswa.akademik'))->assertNotFound();

        $r->update(['status' => 'sah']);
        $m = $m->fresh();
        $this->assertTrue($ak->bisaPerbarui($m));
        $this->get(route('mahasiswa.akademik'))->assertOk()->assertSee('110')->assertSee('Perbarui data');
        $this->get(route('mahasiswa.kompre'))->assertOk()->assertSee('Perbarui data akademik');

        // Menunggu pengesahan tidak memblokir Kompre/ujian.
        $this->kirim($m, 130, '3,25');
        $this->assertSame('menunggu', DataAkademik::query()->latest('id')->value('status'));
        $this->assertSame([], $ak->hambatan($m->fresh()));
        $this->assertContains('SKS lulus 110, minimal '.pengaturan('kompre.sks_min').' SKS.', app(LayananKompre::class)->hambatan($m->fresh(), null));

        // Disahkan PA: angka baru menggantikan angka riwayat.
        $ak->sahkan(DataAkademik::query()->latest('id')->first(), $this->pu->user);
        $m = $m->fresh();
        $this->assertSame(130, (int) $m->sks_lulus);
        $this->assertNotContains('SKS lulus 110, minimal '.pengaturan('kompre.sks_min').' SKS.', app(LayananKompre::class)->hambatan($m, null));
    }
}
