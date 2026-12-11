<?php

namespace Tests\Feature;

use App\Enums\JenisUjian;
use App\Enums\TahapSkripsi;
use App\Livewire\Asisten;
use App\Livewire\Kelola\FaqIndex;
use App\Models\Faq;
use App\Models\TanyaTakTerjawab;
use App\Services\AsistenSimtama;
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
        $this->assertSame('navigasi', $nav['jenis']);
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
}
