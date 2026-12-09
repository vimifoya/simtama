<?php

namespace Tests\Feature;

use App\Models\Pengumuman;
use App\Models\Unduhan;
use App\Services\PenyimpananBerkas;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BerandaPublikTest extends TestCase
{
    use RefreshDatabase;

    public function test_beranda_publik_tampil_tanpa_login(): void
    {
        $this->get('/')->assertOk()->assertSee('Sistem Informasi Tugas Akhir Mahasiswa')->assertSee('Masuk')->assertSee('Alur skripsi');
    }

    public function test_hanya_pengumuman_terbit_dan_belum_kedaluwarsa_yang_tampil(): void
    {
        Pengumuman::create(['judul' => 'Tampil', 'slug' => 'tampil', 'isi' => 'x', 'status' => 'terbit', 'terbit_pada' => now()->subHour()]);
        Pengumuman::create(['judul' => 'Masih draf', 'slug' => 'draf', 'isi' => 'x', 'status' => 'draf']);
        Pengumuman::create(['judul' => 'Sudah lewat', 'slug' => 'lewat', 'isi' => 'x', 'status' => 'terbit', 'tampil_sampai' => today()->subDay()]);
        Pengumuman::create(['judul' => 'Terjadwal besok', 'slug' => 'besok', 'isi' => 'x', 'status' => 'terbit', 'terbit_pada' => now()->addDay()]);

        $this->get('/')->assertSee('Tampil')->assertDontSee('Masih draf')->assertDontSee('Sudah lewat')->assertDontSee('Terjadwal besok');
        $this->get('/pengumuman/tampil')->assertOk();
        $this->get('/pengumuman/draf')->assertNotFound();
    }

    public function test_tombol_unduh_panduan_memakai_berkas_utama(): void
    {
        Storage::fake('berkas_lokal');
        $berkas = app(PenyimpananBerkas::class)->simpan(UploadedFile::fake()->create('panduan.pdf', 50, 'application/pdf'), 'publik');
        $u = Unduhan::create(['judul' => 'Panduan Skripsi 2026', 'berkas_id' => $berkas->id]);
        $u->jadikanUtama();

        $this->get('/')->assertSee('Unduh Panduan Skripsi 2026');
        $this->get('/unduh/panduan')->assertOk()->assertDownload('panduan.pdf');
        $this->assertSame(1, $u->fresh()->jumlah_unduh);
    }

    public function test_hanya_satu_berkas_utama(): void
    {
        Storage::fake('berkas_lokal');
        $s = app(PenyimpananBerkas::class);
        $a = Unduhan::create(['judul' => 'A', 'berkas_id' => $s->simpan(UploadedFile::fake()->create('a.pdf'), 'x')->id]);
        $b = Unduhan::create(['judul' => 'B', 'berkas_id' => $s->simpan(UploadedFile::fake()->create('b.pdf'), 'x')->id]);

        $a->jadikanUtama();
        $b->jadikanUtama();

        $this->assertFalse($a->fresh()->utama);
        $this->assertTrue($b->fresh()->utama);
    }

    public function test_unduhan_tersembunyi_tidak_bisa_diunduh_publik(): void
    {
        Storage::fake('berkas_lokal');
        $berkas = app(PenyimpananBerkas::class)->simpan(UploadedFile::fake()->create('rahasia.pdf'), 'x');
        $u = Unduhan::create(['judul' => 'Rahasia', 'berkas_id' => $berkas->id, 'publik' => false]);

        $this->get("/unduh/{$u->id}")->assertNotFound();
    }
}
