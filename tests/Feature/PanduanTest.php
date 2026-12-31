<?php

namespace Tests\Feature;

use App\Enums\Peran;
use App\Livewire\Asisten;
use App\Livewire\Kelola\PanduanIndex;
use App\Livewire\Panduan\Pusat;
use App\Models\Mahasiswa;
use App\Models\Panduan;
use App\Services\AsistenSimtama;
use App\Services\LangkahBerikutnya;
use App\Support\Pengaturan;
use App\Support\Tur;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;
use Tests\Feature\Concerns\AlurSkripsi;
use Tests\TestCase;

/** Panduan penggunaan: tur, tombol ?, peta alur, langkah berikutnya, Pusat Panduan, asisten pemandu. */
class PanduanTest extends TestCase
{
    use AlurSkripsi, RefreshDatabase;

    public function test_tur_pengenalan_otomatis_sekali_dan_json(): void
    {
        $mhs = $this->s->mahasiswa->user;
        $this->actingAs($mhs)->get('/dashboard')->assertOk()->assertSee('data-kunci="awal.mahasiswa"', false)
            ->assertSee('data-tur="langkah"', false)->assertSee('data-tur="bantuan"', false);
        $this->getJson('/tur/awal.mahasiswa')->assertOk()->assertJsonPath('langkah.0.judul', 'Selamat datang di SIMTAMA');
        $this->getJson('/tur/tidak.ada')->assertNotFound();
        $this->postJson('/tur/awal.mahasiswa/selesai')->assertOk();
        $this->assertSame(['awal.mahasiswa'], $mhs->fresh()->tur_selesai);
        $this->get('/dashboard')->assertSee('data-kunci=""', false);
        // Setiap tur menunjuk ke kunci yang terdaftar.
        foreach (Panduan::query()->whereNotNull('tur')->pluck('tur') as $t) {
            $this->assertTrue(Tur::ada($t), $t);
        }
    }

    public function test_tombol_bantuan_peta_alur_dan_pusat(): void
    {
        $mhs = $this->s->mahasiswa->user;
        $this->actingAs($mhs)->get(route('mahasiswa.bimbingan'))->assertOk()->assertSee('Mencatat bimbingan dan meminta ACC')->assertSee('Tunjukkan di layar');
        $this->get(route('panduan.alur'))->assertOk()->assertSee('Kamu di sini')->assertSee('Seminar Proposal');
        Livewire::actingAs($mhs)->test(Pusat::class)->assertSee('Mendaftar Ujian Komprehensif')->assertDontSee('Memutuskan pengajuan judul')
            ->set('cari', 'revisi')->assertSee('Mengunggah revisi setelah seminar')->assertDontSee('Mendaftar Ujian Komprehensif');
        $p = Panduan::query()->where('slug', 'mendaftar-sempro-semhas-atau-sidang')->firstOrFail();
        $this->get(route('panduan.show', $p))->assertOk()->assertSee('Naskah sudah saya serahkan');
        $this->get(route('panduan.pdf', $p))->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->get(route('panduan.pdf-peran'))->assertOk();
        // Panduan peran lain tidak terbuka.
        $koord = Panduan::query()->where('slug', 'memutuskan-pengajuan-judul')->firstOrFail();
        $this->get(route('panduan.show', $koord))->assertNotFound();
    }

    public function test_langkah_berikutnya_mengikuti_data(): void
    {
        $l = app(LangkahBerikutnya::class);
        // ACC proposal sudah lengkap: langkah berikutnya Seminar Proposal.
        $this->assertSame('sempro', $l->posisi($this->s->mahasiswa));
        $this->assertStringContainsString('Seminar Proposal', $l->untuk($this->s->mahasiswa)['judul']);

        $u = $this->akun(Peran::Mahasiswa);
        $baru = Mahasiswa::query()->create(['user_id' => $u->id, 'nim' => 'G1A022199', 'nama' => 'Baru', 'angkatan' => 2022, 'sks_lulus' => 90, 'status' => 'aktif']);
        $r = $l->untuk($baru);
        // Bawaan: judul tidak menunggu Kompre.
        $this->assertSame('judul', $r['posisi']);
        $this->assertSame('aksi', $r['status']);
        $this->actingAs($u)->get('/dashboard')->assertSee('Langkah berikutnya');

        // Kompre dijadikan syarat judul oleh admin: langkahnya terkunci di Kompre.
        app(Pengaturan::class)->set(['alur.syarat' => ['umum' => ['judul' => ['kompre' => true]]]]);
        $r = $l->untuk($baru->fresh());
        $this->assertSame('kompre', $r['posisi']);
        $this->assertSame('terkunci', $r['status']);
        $this->assertTrue(collect($r['kendala'])->contains(fn ($k) => str_contains($k, 'SKS lulus 90')));
        $this->get('/dashboard')->assertSee('SKS lulus 90');
    }

    public function test_asisten_cara_terkunci_dan_tunjukkan(): void
    {
        $a = app(AsistenSimtama::class);
        $mhs = $this->s->mahasiswa->user;
        $u = $this->akun(Peran::Mahasiswa);
        Mahasiswa::query()->create(['user_id' => $u->id, 'nim' => 'G1A022198', 'nama' => 'Baru', 'angkatan' => 2022, 'sks_lulus' => 90, 'status' => 'aktif']);

        $j = $a->jawab('kenapa tombol daftar kompre terkunci?', $u, false);
        $this->assertStringContainsString('belum bisa', $j['teks']);
        $this->assertStringContainsString('SKS lulus 90', $j['teks']);
        // Tanpa topik: ikut halaman yang sedang dibuka.
        $j = $a->jawab('kok aku gabisa klik tombolnya', $u, false, ['halaman' => 'mahasiswa.kompre']);
        $this->assertStringContainsString('Daftar Kompre', $j['teks']);

        $j = $a->jawab('tunjukin cara catat bimbingan dong', $mhs, false, ['halaman' => 'mahasiswa.bimbingan']);
        $this->assertSame('panduan', $j['jenis']);
        $this->assertSame('hal.mahasiswa.bimbingan', $j['tunjuk']['kunci']);
        $this->assertTrue($j['tunjuk']['sini']);

        $j = $a->jawab('bagaimana cara jadwalkan sidang', $this->staf, false);
        $this->assertStringContainsString('Memverifikasi berkas dan menjadwalkan seminar', $j['teks']);
        $this->assertNotNull($j['tunjuk']);

        $j = $a->jawab('tunjukkan halaman ini', $mhs, false, ['halaman' => 'mahasiswa.ujian']);
        $this->assertSame('hal.mahasiswa.ujian', $j['tunjuk']['kunci']);

        $this->assertContains('Kenapa tombolnya terkunci?', $a->saranAwal($mhs, 'mahasiswa.ujian'));
        Livewire::actingAs($mhs)->test(Asisten::class)->call('bukaPanel')->assertSet('buka', true)
            ->call('kirim', 'tunjukin cara catat bimbingan')->assertSee('Tunjukkan di layar')->assertSee('?tur=hal.mahasiswa.bimbingan', false);
    }

    public function test_staf_menulis_panduan_bergambar(): void
    {
        Livewire::actingAs($this->staf)->test(PanduanIndex::class)->call('baru')
            ->set('f.judul', 'Mencetak BA kosong')->set('f.isi', "1. Buka **Kelola seminar**.\n[gambar 1]\n2. Tekan Cetak BA.")
            ->set('f.peran', ['staf'])->set('f.halaman', ['kelola.ujian'])->set('f.tur', 'hal.kelola.ujian')
            ->set('gambarBaru', [UploadedFile::fake()->image('a.png', 300, 200)])
            ->call('simpan')->assertHasNoErrors();
        $p = Panduan::query()->where('judul', 'Mencetak BA kosong')->firstOrFail();
        $this->assertCount(1, $p->gambar);
        $html = (string) $p->isiHtml();
        $this->assertStringContainsString('<ol><li>Buka <strong>Kelola seminar</strong>.</li></ol><figure', $html);
        $this->actingAs($this->staf)->get(route('panduan.show', $p))->assertOk();
        $this->get(route('berkas.show', [$p->berkasGambar()->first(), 'tampil' => 1]))->assertOk();
        $this->get(route('panduan.pdf', $p))->assertOk();
    }
}
