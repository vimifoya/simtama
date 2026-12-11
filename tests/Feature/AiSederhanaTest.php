<?php

namespace Tests\Feature;

use App\Enums\JenisUjian;
use App\Enums\Peran;
use App\Enums\TahapSkripsi;
use App\Livewire\Koordinator\Penguji;
use App\Livewire\Mahasiswa\Skripsi as MhsSkripsi;
use App\Livewire\Staf\ArsipJudul;
use App\Models\ArsipJudul as Arsip;
use App\Models\Mahasiswa;
use App\Services\KemiripanJudul;
use App\Services\LayananUjian;
use App\Services\RekomendasiDosen;
use App\Support\Pengaturan;
use App\Support\TeksIndonesia;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;
use Tests\Feature\Concerns\AlurSkripsi;
use Tests\TestCase;

/** Fitur pintar lokal: kata dasar, kemiripan + arsip judul lama, saran pembimbing & penguji, pencarian arsip. */
class AiSederhanaTest extends TestCase
{
    use AlurSkripsi, RefreshDatabase;

    public function test_kata_dasar_dan_token_tersimpan(): void
    {
        $this->assertSame(['klasifikasi', 'citra', 'jaring', 'saraf'], TeksIndonesia::token('Pengklasifikasian Citra Menggunakan Jaringan Saraf'));
        $this->s->update(['judul' => 'Pengklasifikasian Daun Padi']);
        $this->assertSame('klasifikasi daun padi', $this->s->fresh()->token);
    }

    public function test_kemiripan_memakai_kata_dasar_dan_arsip_lama(): void
    {
        $this->actingAs($this->staf);
        $csv = UploadedFile::fake()->createWithContent('lama.csv', "judul;nama;npm;tahun\nPengklasifikasian Penyakit Daun Padi dengan Jaringan Saraf Tiruan;budi santoso;g1a015001;2019\n;tanpa judul;;\n");
        Livewire::test(ArsipJudul::class)->set('csv', $csv)->call('impor')
            ->assertSet('hasilImpor.dibuat', 1)->assertSee('Budi Santoso');
        $this->assertSame('G1A015001', Arsip::query()->first()->npm);

        $hasil = app(KemiripanJudul::class)->cari('Klasifikasi Penyakit pada Daun Padi Memakai Jaringan Saraf Tiruan');
        $this->assertSame('Arsip judul lama', $hasil->first()['status']);
        $this->assertTrue($hasil->first()['merah']);

        // Ambang diatur admin.
        app(Pengaturan::class)->set(['kemiripan.ambang' => 95]);
        $this->assertTrue(app(KemiripanJudul::class)->cari('Klasifikasi Penyakit Daun Padi Berbasis Android')->isEmpty());
    }

    public function test_saran_pembimbing_dan_penguji(): void
    {
        // Banyak mahasiswa aktif agar kuota dosen masih ada.
        foreach (range(1, 8) as $i) {
            $mh = Mahasiswa::query()->create(['user_id' => $this->akun(Peran::Mahasiswa)->id, 'nim' => 'G1A0229'.str_pad((string) $i, 2, '0', STR_PAD_LEFT), 'nama' => 'Lain '.$i, 'angkatan' => 2022, 'status' => 'aktif']);
            $mh->pengajuanJudul()->create(['judul' => 'Topik '.$i, 'ringkasan' => 'x', 'kbk' => 'Rekayasa Perangkat Lunak', 'jalur' => 'reguler', 'status' => 'diajukan']);
        }
        // PU pernah membimbing judul serupa & KBK sama.
        $this->s->update(['judul' => 'Deteksi Penyakit Tanaman Kopi dengan Convolutional Neural Network']);
        $this->pu->update(['kbk' => 'Komputasi Cerdas dan Data Science']);
        $saran = app(RekomendasiDosen::class)->pembimbing('Deteksi Penyakit Daun Kopi Memakai Convolutional Neural Network', 'Komputasi Cerdas dan Data Science', 'pu');
        $this->assertSame($this->pu->id, $saran->first()['dosen']->id);
        $this->assertContains('KBK sama', $saran->first()['alasan']);

        // Mahasiswa: saran muncul dan bisa dipakai.
        $baru = $this->skripsi('G1A022150');
        $m = $baru->mahasiswa;
        $baru->delete();
        Livewire::actingAs($m->user)->test(MhsSkripsi::class)->set('form', true)->set('kbk', 'Komputasi Cerdas dan Data Science')
            ->set('judul', 'Deteksi Penyakit Daun Kopi Memakai Convolutional Neural Network')
            ->assertSee('Saran yang cocok')->call('pakaiSaran', 'usul_pu_id', $this->pu->id)->assertSet('usul_pu_id', $this->pu->id);

        // Penguji: bukan PU/PP, memenuhi syarat.
        $this->ketua->update(['kbk' => 'Rekayasa Perangkat Lunak']);
        $l = app(LayananUjian::class);
        $u = $l->daftar($this->s->fresh(), JenisUjian::Sempro, $this->keBulan(0), $this->berkas(JenisUjian::Sempro), []);
        foreach ($u->berkas as $b) {
            $l->periksaBerkas($b, 'valid', null, $this->staf);
        }
        $l->selesaiVerifikasi($u->fresh(), $this->staf);
        $saranUji = app(RekomendasiDosen::class)->penguji($u->fresh(), 'ketua');
        $this->assertNotContains($this->pu->id, $saranUji->pluck('dosen.id')->all());
        $this->assertNotContains($this->pp->id, $saranUji->pluck('dosen.id')->all());
        $this->assertSame($this->ketua->id, $saranUji->first()['dosen']->id);
        Livewire::actingAs($this->koord)->test(Penguji::class)->call('pilih', $u->id)->assertSee('Saran yang cocok')
            ->call('pakaiSaran', 'ketuaId', $this->ketua->id)->assertSet('ketuaId', $this->ketua->id);
    }

    public function test_pencarian_arsip_paham_kata_dasar(): void
    {
        $this->s->update(['judul' => 'Klasifikasi Sentimen Ulasan Aplikasi', 'tahap' => TahapSkripsi::Lulus, 'tgl_lulus' => '2025-03-01']);
        $this->get(route('arsip', ['q' => 'pengklasifikasian sentimen']))->assertOk()->assertSee('Klasifikasi Sentimen Ulasan Aplikasi');
        $this->get(route('arsip', ['q' => 'pengklasifikasian gambar']))->assertOk()->assertDontSee('Klasifikasi Sentimen Ulasan Aplikasi');
    }
}
