<?php

namespace Tests\Feature;

use App\Enums\JenisUjian;
use App\Enums\Peran;
use App\Livewire\Staf\KalenderPendaftaran;
use App\Models\Faq;
use App\Models\Periode;
use App\Services\LayananPeriode;
use App\Services\LayananUjian;
use App\Support\Pengaturan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Feature\Concerns\AlurSkripsi;
use Tests\TestCase;

/** Kalender pendaftaran yang diisi admin/staf (tanpa pola hari kerja otomatis). */
class KalenderPendaftaranTest extends TestCase
{
    use AlurSkripsi, RefreshDatabase;

    protected function setUp(): void
    {
        $this->siapkan();
        $this->travelTo('2027-03-10 09:00');
        $this->s = $this->skripsi('G1A022301');
        $this->s->mahasiswa->kompre()->delete();
        Periode::query()->delete();
        config(['simtama.periode_otomatis' => false]);
    }

    protected function buat(array $d): Periode
    {
        return app(LayananPeriode::class)->simpan($d + ['jenis' => 'ujian']);
    }

    public function test_bulan_kosong_berarti_tutup_lalu_staf_mengisi_lewat_kalender(): void
    {
        $this->assertNull(Periode::ujianDibuka(JenisUjian::Sempro));
        $this->assertSame(0, Periode::query()->count());
        $this->assertSame('belum dijadwalkan prodi', Faq::isiAngka('[[jadwal.sempro]]'));

        $lw = Livewire::actingAs($this->staf)->test(KalenderPendaftaran::class)
            ->call('tambah', '2027-03-08', '2027-03-19')->assertSet('buka', '2027-03-08')
            ->call('simpan')->assertHasErrors('pilih')
            ->set('pilih', ['sempro', 'kompre'])->call('simpan')->assertHasNoErrors();
        $this->assertSame(2, Periode::query()->count());
        $this->assertNotNull(Periode::ujianDibuka(JenisUjian::Sempro));
        $this->assertNull(Periode::ujianDibuka(JenisUjian::Sidang));
        $this->assertNotNull(Periode::dibukaUntuk('kompre'));
        $this->assertSame('sedang dibuka sampai 19 Maret 2027', Faq::isiAngka('[[jadwal.sempro]]'));

        // Jenis yang sama tidak boleh bertabrakan; jenis lain boleh di tanggal yang sama.
        $lw->call('tambah', '2027-03-15', '2027-03-20')->set('pilih', ['sempro'])->call('simpan')->assertHasErrors('buka')
            ->set('pilih', ['sidang'])->call('simpan')->assertHasNoErrors();
        // Beberapa periode sebulan dan lintas bulan.
        $lw->call('tambah', '2027-03-29', '2027-04-06')->set('pilih', ['sempro'])->call('simpan')->assertHasNoErrors();
        $this->assertSame(2, Periode::query()->where('jenis', 'ujian')->get()->filter->melayani(JenisUjian::Sempro)->count());
    }

    public function test_pindah_hapus_dan_persingkat(): void
    {
        $p = $this->buat(['buka' => '2027-03-08', 'tutup' => '2027-03-19']);
        $lw = Livewire::actingAs($this->staf)->test(KalenderPendaftaran::class);
        $lw->call('pindah', $p->id, '2027-03-09');
        $this->assertSame(['2027-03-09', '2027-03-20'], [$p->fresh()->buka->toDateString(), $p->fresh()->tutup->toDateString()]);

        app(LayananUjian::class)->daftar($this->s, JenisUjian::Sempro, $p->fresh(), $this->berkas(JenisUjian::Sempro));
        $lw->call('ubah', $p->id)->call('hapus')->assertHasErrors('buka');
        $this->assertModelExists($p);
        // Dipersingkat: pendaftar lama tetap diproses sampai tanggal semula.
        $lw->call('ubah', $p->id)->set('tutup', '2027-03-10')->call('simpan')->assertHasNoErrors();
        $this->assertSame('2027-03-20', $p->fresh()->batasProses()->toDateString());

        $kosong = $this->buat(['buka' => '2027-05-03', 'tutup' => '2027-05-07']);
        $lw->call('ubah', $kosong->id)->call('hapus')->assertHasNoErrors();
        $this->assertModelMissing($kosong);
    }

    public function test_salin_isi_otomatis_dan_pengingat_staf(): void
    {
        $l = app(LayananPeriode::class);
        $this->assertGreaterThan(0, $l->ingatkan());
        $this->assertSame(0, $l->ingatkan());
        $this->assertSame(1, $this->staf->notifications()->count());

        $this->buat(['buka' => '2027-03-08', 'tutup' => '2027-03-12', 'untuk' => ['sidang']]);
        $lw = Livewire::actingAs($this->staf)->test(KalenderPendaftaran::class)->set('bulan', '2027-04')->call('salin');
        $salin = Periode::query()->where('bulan', 4)->sole();
        $this->assertSame(['sidang'], $salin->untuk);
        $this->assertSame('2027-04-08', $salin->buka->toDateString());

        // Bulan yang sudah terisi tidak ditimpa.
        $lw->call('bukaIsi')->set('jumlahBulan', 3)->set('pola.ujian.hari', 7)->call('jalankanIsi')->assertHasNoErrors();
        $this->assertSame([3, 4, 5, 6], Periode::query()->where('jenis', 'ujian')->orderBy('buka')->pluck('bulan')->all());
        $this->assertSame([4, 5, 6], Periode::query()->where('jenis', 'kompre')->orderBy('buka')->pluck('bulan')->all());
        $this->assertSame('2027-04-08', $salin->fresh()->buka->toDateString());
    }

    public function test_izin_dan_judul_selalu_buka(): void
    {
        $this->actingAs($this->s->mahasiswa->user)->get(route('kelola.kalender'))->assertForbidden();
        $this->actingAs($this->staf)->get(route('kelola.kalender'))->assertOk()->assertSee('Kalender pendaftaran');

        // Koordinator Skripsi hanya mengatur periode judul.
        $koord = $this->akun(Peran::Dosen, Peran::KoordinatorSkripsi);
        config(['simtama.periode_judul' => true]);
        app(Pengaturan::class)->set(['periode.judul.aktif' => true]);
        $lw = Livewire::actingAs($koord)->test(KalenderPendaftaran::class)->call('tambah', '2027-03-15', '2027-03-16');
        $lw->set('pilih', ['sidang'])->call('simpan')->assertForbidden();
        $this->assertNull(Periode::dibukaUntuk('judul'));
        Livewire::actingAs($koord)->test(KalenderPendaftaran::class)->call('ubahJudulBerperiode');
        $this->assertFalse((bool) pengaturan('periode.judul.aktif'));
    }
}
