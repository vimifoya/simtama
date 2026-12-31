<?php

namespace Tests\Feature;

use App\Enums\Peran;
use App\Livewire\Admin\LaporanMasalah as AdminLaporan;
use App\Livewire\LaporanMasalah\Index as Laporanku;
use App\Models\LaporanMasalah;
use App\Models\User;
use App\Services\AsistenSimtama;
use App\Services\LayananLaporanMasalah;
use App\Support\Pengaturan;
use App\Support\Tugas;
use Database\Seeders\PeranIzinSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;
use Tests\TestCase;

class LaporanMasalahTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected User $mhs;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PeranIzinSeeder::class);
        $this->admin = tap(User::factory()->create())->syncRoles([Peran::Admin->value]);
        $this->mhs = tap(User::factory()->create())->syncRoles([Peran::Mahasiswa->value]);
    }

    public function test_pengguna_melapor_admin_menanggapi_dan_pelapor_konfirmasi(): void
    {
        $this->actingAs($this->mhs);
        Livewire::test(Laporanku::class, ['dari' => url('/mahasiswa/bimbingan')])
            ->assertSet('baru', true)->assertSee('Masalah berkas, nilai, jadwal, atau data?')
            ->set('jenis', 'Tidak bisa dipakai')
            ->set('isi', 'Tombol simpan di halaman bimbingan tidak bereaksi.')
            ->set('perangkat', ['layar' => '390×844', 'pwa' => 'ya'])
            ->set('unggahan', [UploadedFile::fake()->image('layar.png', 400, 300)])
            ->assertCount('tangkapan', 1)
            ->call('kirim')->assertHasNoErrors();

        $l = LaporanMasalah::query()->firstOrFail();
        $this->assertSame('LM-0001', $l->nomor);
        $this->assertSame('baru', $l->status);
        $this->assertSame(url('/mahasiswa/bimbingan'), $l->data['halaman']);
        $this->assertSame('ya', $l->data['pwa']);
        $this->assertCount(1, $l->lampiran);
        $this->assertTrue($this->mhs->notifications()->exists());
        $this->assertTrue($this->admin->notifications()->where('data->judul', 'Laporan masalah #LM-0001')->exists());

        // Tangkapan layar: pelapor & admin saja (staf tidak).
        $berkas = $l->berkasLampiran()->first();
        $staf = tap(User::factory()->create())->syncRoles([Peran::Staf->value]);
        $this->assertTrue($berkas->bolehDilihat($this->mhs));
        $this->assertTrue($berkas->bolehDilihat($this->admin));
        $this->assertFalse($berkas->bolehDilihat($staf));

        // Admin: lencana, dilihat, minta info.
        $this->actingAs($this->admin);
        $this->assertSame(1, LayananLaporanMasalah::jumlahPerluAdmin());
        $this->get(route('admin.laporan-masalah'))->assertOk();
        $lc = Livewire::test(AdminLaporan::class)->call('bukaLaporan', $l->id)->assertSee('390×844');
        $this->assertSame('dilihat', $l->fresh()->status);
        $lc->set('statusBaru', 'menunggu_info')->set('tanggapan', '')->call('kirim')->assertHasErrors('tanggapan');
        $lc->set('tanggapan', 'Browser apa yang dipakai?')->call('kirim')->assertHasNoErrors();
        $this->assertSame('menunggu_info', $l->fresh()->status);
        $this->assertSame(0, LayananLaporanMasalah::jumlahPerluAdmin());

        // Pelapor menjawab → kembali diproses, lencana admin muncul lagi.
        $this->actingAs($this->mhs);
        $this->assertContains(['alert', 'Laporan masalah menunggu jawaban Anda', 1, route('laporan.masalah')], Tugas::untuk($this->mhs));
        Livewire::test(Laporanku::class, ['buka' => $l->id])->assertSee('Browser apa yang dipakai?')
            ->set('balasan', 'Chrome di HP')->call('balas')->assertHasNoErrors();
        $this->assertSame('diproses', $l->fresh()->status);
        $this->assertSame(1, LayananLaporanMasalah::jumlahPerluAdmin());

        // Admin selesai → pelapor "Belum" (wajib catatan) lalu "Ya".
        $this->actingAs($this->admin);
        Livewire::test(AdminLaporan::class, ['buka' => $l->id])->set('statusBaru', 'selesai')->set('tanggapan', 'Sudah diperbaiki.')->call('kirim');
        $this->assertSame('selesai', $l->fresh()->status);
        $this->assertTrue($this->mhs->notifications()->where('data->judul', 'Laporan #LM-0001 selesai')->exists());
        $this->actingAs($this->mhs);
        $lm = Livewire::test(Laporanku::class, ['buka' => $l->id])->assertSee('Sudah beres?');
        $lm->set('belum', true)->call('konfirmasi', false)->assertHasErrors('catatan');
        $lm->set('catatan', 'Masih muncul error di laptop')->call('konfirmasi', false)->assertHasNoErrors();
        $this->assertSame('diproses', $l->fresh()->status);
        app(LayananLaporanMasalah::class)->tanggapi($l->fresh(), $this->admin, 'Sudah dicek lagi.', 'selesai');
        Livewire::test(Laporanku::class, ['buka' => $l->id])->call('konfirmasi', true);
        $this->assertSame('ditutup', $l->fresh()->status);
    }

    public function test_batas_harian_gabung_tutup_otomatis_dan_galat_otomatis(): void
    {
        $layanan = app(LayananLaporanMasalah::class);
        app(Pengaturan::class)->set(['masalah.per_hari' => 2]);
        $a = $layanan->kirim($this->mhs, ['jenis' => 'Lambat', 'isi' => 'Halaman jadwal lambat sekali dibuka.']);
        $b = $layanan->kirim($this->mhs, ['jenis' => 'Lambat', 'isi' => 'Masih lambat dibuka hari ini.']);
        $this->actingAs($this->mhs);
        Livewire::test(Laporanku::class)->set('baru', true)->set('isi', 'Laporan ketiga hari ini.')->call('kirim')->assertHasErrors('isi');

        // Gabung: status anak mengikuti induk, pelapornya ikut dikabari saat induk ditanggapi.
        $lain = tap(User::factory()->create())->syncRoles([Peran::Dosen->value]);
        $c = $layanan->kirim($lain, ['jenis' => 'Lambat', 'isi' => 'Papan jadwal lambat sekali.']);
        $this->actingAs($this->admin);
        Livewire::test(AdminLaporan::class, ['buka' => $c->id])->set('gabungKe', $a->nomor)->call('gabung')->assertHasNoErrors();
        $this->assertSame($a->id, $c->fresh()->induk_id);
        $layanan->tanggapi($a->fresh(), $this->admin, 'Sedang dicek.', 'diproses');
        $this->assertSame('diproses', $c->fresh()->status);
        $this->assertTrue($lain->notifications()->where('data->judul', 'Laporan #'.$c->nomor.': Diproses')->exists());

        // Tutup otomatis setelah N hari tanpa jawaban pelapor.
        $layanan->tanggapi($b->fresh(), $this->admin, 'Mohon kirim tangkapan layar.', 'menunggu_info');
        $this->travel(8)->days();
        $this->assertSame(1, $layanan->tutupOtomatis());
        $this->assertSame('ditutup', $b->fresh()->status);

        // Galat server tercatat otomatis, dikelompokkan per jenis + tempat.
        $this->actingAs($this->mhs);
        try {
            throw new \RuntimeException('Kolom tidak ditemukan');
        } catch (\RuntimeException $e) {
            LayananLaporanMasalah::catatGalat($e);
            LayananLaporanMasalah::catatGalat($e);
        }
        $ot = LaporanMasalah::query()->where('otomatis', true)->firstOrFail();
        $this->assertSame(2, $ot->jumlah);
        $this->assertSame([$this->mhs->id], $ot->akun_terdampak);
        $this->assertStringStartsWith('OT-', $ot->nomor);
        $this->assertNotNull(cache('galat.akun.'.$this->mhs->id));
        $this->actingAs($this->admin);
        Livewire::test(AdminLaporan::class)->set('tab', 'otomatis')->assertSee('Kolom tidak ditemukan');

        // Asisten menawarkan tombol laporan untuk kalimat soal error.
        $j = app(AsistenSimtama::class)->jawab('kok halamannya error terus pas simpan', $this->admin, false);
        $this->assertContains(route('laporan.masalah', ['baru' => 1]), array_column($j['tautan'], 1));

        // Hanya admin yang menangani.
        $this->actingAs($lain);
        $this->get(route('admin.laporan-masalah'))->assertForbidden();
        $this->get(route('laporan.masalah'))->assertOk();
    }
}
