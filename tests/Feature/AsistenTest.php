<?php

namespace Tests\Feature;

use App\Enums\JenisUjian;
use App\Enums\TahapSkripsi;
use App\Livewire\Asisten;
use App\Livewire\Kelola\FaqIndex;
use App\Models\Faq;
use App\Models\TanyaTakTerjawab;
use App\Models\TawaranJudul;
use App\Services\AsistenSimtama;
use App\Services\LayananKontakDosen;
use App\Services\LayananUjian;
use App\Support\Pengaturan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Feature\Concerns\AlurSkripsi;
use Tests\TestCase;

/** Asisten SIMTAMA: FAQ, status pribadi, navigasi, pertanyaan tak terjawab, dan halaman staf. */
class AsistenTest extends TestCase
{
    use AlurSkripsi, RefreshDatabase;

    public function test_faq_awal_dan_jawaban_umum(): void
    {
        $this->assertGreaterThan(15, Faq::query()->count());
        $a = app(AsistenSimtama::class);
        $j = $a->jawab('apa saja syarat buat ikut kompre?');
        $this->assertSame('faq', $j['jenis']);
        $this->assertStringContainsString('120 SKS', $j['teks']);
        $this->assertSame('faq', $a->jawab('berapa nilai toefl untuk sidang')['jenis']);
        $this->assertStringContainsString('430', $a->jawab('berapa nilai toefl untuk sidang')['teks']);
        $this->assertSame(1, Faq::query()->where('pertanyaan', 'like', 'Apa syarat ikut Ujian%')->value('dipakai'));
    }

    public function test_status_pribadi_mahasiswa(): void
    {
        $u = $this->s->mahasiswa->user;
        $a = app(AsistenSimtama::class);

        $j = $a->jawab('aku kurang apa untuk daftar sempro?', $u);
        $this->assertSame('status', $j['jenis']);
        $this->assertStringContainsString('Seminar Proposal', $j['teks']);
        $this->assertMatchesRegularExpression('/[✓✗]/u', $j['teks']);

        $this->assertStringContainsString('Judul G1A022101', $a->jawab('tahap skripsi saya', $u)['teks']);
        $this->assertStringContainsString($this->pu->nama_lengkap, $a->jawab('jadwal pembimbing saya', $u)['teks']);
        $this->assertStringContainsString('tidak sedang dalam masa revisi', $a->jawab('batas revisi saya kapan', $u)['teks']);
        $this->assertStringContainsString('Sempro/Semhas/Sidang', $a->jawab('kapan periode pendaftaran berikutnya?', $u)['teks']);

        // Navigasi.
        $nav = $a->jawab('di mana unggah LoA?', $u);
        $this->assertSame(route('mahasiswa.artikel'), $nav['tautan'][0][1]);

        // Revisi berjalan.
        $this->jalani(JenisUjian::Sempro, 0, 80);
        $this->assertSame(TahapSkripsi::Penelitian, $this->s->fresh()->tahap);
    }

    public function test_tak_terjawab_dicatat_dan_dijadikan_faq(): void
    {
        $a = app(AsistenSimtama::class);
        $j = $a->jawab('berapa harga parkir motor di kampus');
        $this->assertSame('tidak', $j['jenis']);
        $a->jawab('Berapa harga parkir motor di kampus?');
        $t = TanyaTakTerjawab::query()->sole();
        $this->assertSame(2, $t->jumlah);

        Livewire::actingAs($this->staf)->test(FaqIndex::class)->set('tab', 'tanya')->assertSee('harga parkir')
            ->call('jadikanFaq', $t->id)->assertSet('f.pertanyaan', 'Berapa harga parkir motor di kampus?')
            ->set('f.jawaban', 'Parkir motor gratis untuk mahasiswa.')->set('f.variasi', "biaya parkir\nparkir bayar tidak")->call('simpan')->assertHasNoErrors();
        $this->assertSame(0, TanyaTakTerjawab::query()->count());
        $this->assertStringContainsString('gratis', $a->jawab('parkir motor bayar berapa?')['teks']);

        // Komponen tombol mengambang: tamu & mahasiswa.
        Livewire::test(Asisten::class)->set('buka', true)->call('kirim', 'Apa syarat Sempro?')->assertSee('132 SKS');
        Livewire::actingAs($this->s->mahasiswa->user)->test(Asisten::class)->set('buka', true)->set('tanya', 'tahap skripsi saya')->call('kirim')->assertSee('Tahap sekarang');
        $this->app['auth']->forgetGuards();
        $this->get(route('beranda'))->assertOk()->assertSee('Tanya SIMTAMA');
        $this->actingAs($this->staf)->get(route('kelola.faq'))->assertOk();
        $this->actingAs($this->s->mahasiswa->user)->get(route('kelola.faq'))->assertForbidden();
    }

    public function test_bahasa_santai_kontak_dan_angka(): void
    {
        $a = app(AsistenSimtama::class);
        $u = $this->s->mahasiswa->user;
        $this->pu->update(['nama' => 'Budi Santoso', 'kontak_wa' => true, 'wa' => '081234567890', 'kontak_email' => true, 'email' => 'budi@contoh.id']);
        $this->pp->update(['nama' => 'Rina Wati', 'kontak_wa' => false, 'kontak_email' => false]);
        $lain = $this->dosen();
        $lain->update(['nama' => 'Joko Susilo']);

        // Huruf berulang + kata pengisi + kontak dosen.
        $j = $a->jawab('minta nomooor doosen dong', $u);
        $this->assertSame('status', $j['jenis']);
        $this->assertStringContainsString('Budi Santoso', $j['teks']);
        $this->assertStringContainsString('belum mencantumkan kontak', $j['teks']);
        $this->assertStringStartsWith('https://wa.me/6281234567890', collect($j['tautan'])->firstWhere(0, 'WhatsApp Budi')[1]);
        $this->assertStringContainsString('Budi', $a->jawab('wa dospem gw brp kak', $u)['teks']);
        $this->assertStringNotContainsString('Rina', $a->jawab('kontak PU saya', $u)['teks']);
        $this->assertStringContainsString('hanya tampil untuk mahasiswa bimbingannya', $a->jawab('nomor hp pak joko', $u)['teks']);
        $this->assertStringContainsString('setelah masuk', $a->jawab('minta nomor dosen')['teks']);

        // Salah ketik.
        $this->assertSame('faq', $a->jawab('syarat smpro apa ajaa')['jenis']);
        $this->assertStringContainsString('132 SKS', $a->jawab('syarat smpro apa ajaa')['teks']);

        // Angka SKS dari kalimat, ambang dari pengaturan.
        $j = $a->jawab('sks ku 119, bisa ikut skripsi ga ya?');
        $this->assertStringStartsWith('Belum.', $j['teks']);
        $this->assertStringContainsString('kurang 1 SKS', $j['teks']);
        $this->assertStringStartsWith('Bisa', $a->jawab('aku udah 135 sks bisa sempro?')['teks']);
        $this->assertStringContainsString('kurang 3 SKS', $a->jawab('135 sks bisa daftar semhas?')['teks']);
        app(Pengaturan::class)->set(['kompre.sks_min' => 110]);
        $this->assertStringStartsWith('Bisa', $a->jawab('sks ku 119, bisa ikut skripsi ga ya?')['teks']);
        $this->assertStringContainsString('110 SKS', (new AsistenSimtama(app(LayananUjian::class), app(LayananKontakDosen::class)))->jawab('apa syarat kompre')['teks']);
    }

    public function test_obrolan_dan_ide_judul(): void
    {
        $a = app(AsistenSimtama::class);
        $this->assertStringContainsString('Universitas Bengkulu', $a->jawab('siapa yang bikin sistem ini?')['teks']);
        app(Pengaturan::class)->set(['aplikasi.kredit' => 'Dibuat oleh Agung.']);
        $this->assertSame('Dibuat oleh Agung.', $a->jawab('siapa pembuat simtama')['teks']);
        $this->assertSame('obrolan', $a->jawab('haiii min')['jenis']);
        $this->assertStringContainsString('Sama-sama', $a->jawab('makasih ya kak')['teks']);
        $this->assertStringContainsString('Asisten SIMTAMA', $a->jawab('kamu siapa?')['teks']);

        TawaranJudul::query()->create(['dosen_id' => $this->pu->id, 'judul' => 'Deteksi penyakit daun kopi dengan machine learning', 'deskripsi' => 'x', 'kbk' => 'Kecerdasan Buatan', 'jalur' => 'reguler', 'kuota' => 1, 'terbuka' => true]);
        TawaranJudul::query()->create(['dosen_id' => $this->pp->id, 'judul' => 'Aplikasi presensi berbasis lokasi', 'deskripsi' => 'x', 'kbk' => 'Rekayasa Perangkat Lunak', 'jalur' => 'reguler', 'kuota' => 1, 'terbuka' => true]);
        $j = $a->jawab('kasih aku judul skripsi', $this->s->mahasiswa->user);
        $this->assertStringContainsString('presensi', $j['teks']);
        $this->assertStringContainsString('Koordinator Skripsi', $j['teks']);
        $j = $a->jawab('rekomendasi judul tentang machine learning dong');
        $this->assertStringContainsString('kopi', $j['teks']);
        $this->assertStringNotContainsString('presensi', $j['teks']);
        $this->assertNotSame('status', $a->jawab('bagaimana cara ganti judul')['jenis']);

        // Zona tengah: dijawab dengan "Mungkin maksud Anda".
        $j = $a->jawab('turnitin');
        $this->assertContains($j['jenis'], ['faq']);
    }

    public function test_kontak_prodi_dan_tanpa_salah_sasaran(): void
    {
        $a = app(AsistenSimtama::class);
        $j = $a->jawab('ig informatika apa?');
        $this->assertStringNotContainsString('Pembimbing Utama', $j['teks']);
        $this->assertStringContainsString('Instagram prodi belum dicantumkan', $j['teks']);
        $this->assertStringNotContainsString('Pembimbing Utama', $a->jawab('website prodi apa')['teks']);
        $this->assertSame('tidak', $a->jawab('kapan?', null, false)['jenis']);
        $this->assertStringContainsString('Pembimbing Utama', $a->jawab('apa itu pu')['teks']);

        app(Pengaturan::class)->set(['prodi.instagram' => 'informatika.unib', 'prodi.website' => 'https://if.unib.ac.id', 'prodi.telepon' => '0812-3456-7890']);
        $j = $a->jawab('ig informatika apa?');
        $this->assertStringContainsString('@informatika.unib', $j['teks']);
        $this->assertSame('https://instagram.com/informatika.unib', collect($j['tautan'])->firstWhere(0, 'Instagram')[1]);
        $this->assertSame('https://wa.me/6281234567890', collect($j['tautan'])->firstWhere(0, 'WhatsApp prodi')[1]);
        $this->get(route('beranda'))->assertSee('@informatika.unib')->assertSee('if.unib.ac.id');
    }
}
