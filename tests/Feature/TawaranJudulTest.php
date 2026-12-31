<?php

namespace Tests\Feature;

use App\Enums\Peran;
use App\Enums\StatusJudul;
use App\Livewire\Dosen\Tawaran;
use App\Livewire\Koordinator\AccTawaran;
use App\Livewire\Mahasiswa\Skripsi as SkripsiSaya;
use App\Livewire\Mahasiswa\TawaranJudul;
use App\Models\KomprePendaftaran;
use App\Models\Mahasiswa;
use App\Models\MinatTawaran;
use App\Models\Periode;
use App\Models\TawaranJudul as Model;
use App\Services\LayananTawaran;
use App\Support\Tugas;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Feature\Concerns\AlurSkripsi;
use Tests\TestCase;

/** Judul tawaran dosen: buat, lihat, minat tanpa syarat Kompre, pilih, penuh tetap tampil, ajukan judul terisi. */
class TawaranJudulTest extends TestCase
{
    use AlurSkripsi, RefreshDatabase;

    protected function setUp(): void
    {
        $this->siapkan();
    }

    private function mhs(string $nim, bool $kompre = true): Mahasiswa
    {
        $m = Mahasiswa::query()->create(['user_id' => $this->akun(Peran::Mahasiswa)->id, 'nim' => $nim, 'nama' => 'Mhs '.$nim, 'angkatan' => 2022, 'sks_lulus' => 130, 'status' => 'aktif']);
        if ($kompre) {
            KomprePendaftaran::query()->create(['mahasiswa_id' => $m->id, 'periode_id' => Periode::untuk('kompre', 2026, 6)->id, 'kbk' => 'Rekayasa Perangkat Lunak', 'tema' => 'x', 'status' => 'lulus']);
        }

        return $m;
    }

    private function tawaran(int $kuota = 1): Model
    {
        Livewire::actingAs($this->pu->user)->test(Tawaran::class)->call('baru')
            ->set('tawaran', ['judul' => 'Deteksi hoaks berbahasa Indonesia', 'deskripsi' => 'Membangun model klasifikasi hoaks dengan IndoBERT.', 'kbk' => 'Komputasi Cerdas dan Data Science', 'jalur' => 'reguler', 'syarat' => 'Python', 'kuota' => $kuota])
            ->call('simpan')->assertHasNoErrors();
        $t = Model::query()->latest('id')->first();
        $this->assertSame('menunggu', $t->status);
        Livewire::actingAs($this->koord)->test(AccTawaran::class)->call('acc', $t->id)->assertHasNoErrors();

        return $t->fresh();
    }

    public function test_alur_tawaran_sampai_pengajuan_judul(): void
    {
        $t = $this->tawaran(1);
        $a = $this->mhs('G1A022201');
        $b = $this->mhs('G1A022202');
        $belum = $this->mhs('G1A022203', false);

        // Belum lulus Kompre tetap bisa menyatakan minat.
        $this->assertSame([], app(LayananTawaran::class)->hambatanMinat($belum, $t));
        Livewire::actingAs($belum->user)->test(TawaranJudul::class)->assertSee('Deteksi hoaks')->assertDontSee('Belum lulus Ujian Komprehensif.')
            ->call('buka', $t->id)->set('alasanMinat', 'Saya tertarik meneliti klasifikasi hoaks berbahasa Indonesia.')->call('kirimMinat')->assertHasNoErrors();

        Livewire::actingAs($a->user)->test(TawaranJudul::class)->call('buka', $t->id)->set('alasanMinat', 'pendek')->call('kirimMinat')->assertHasErrors('alasanMinat')
            ->set('alasanMinat', 'Pernah membuat klasifikasi teks untuk tugas besar.')->call('kirimMinat')->assertHasNoErrors();
        Livewire::actingAs($b->user)->test(TawaranJudul::class)->call('buka', $t->id)->set('alasanMinat', 'Tertarik pada NLP dan sudah ikut kursus.')->call('kirimMinat')->assertHasNoErrors();
        $this->assertSame(1, Tugas::perMenu($this->pu->user)['/dosen/tawaran'] > 0 ? 1 : 0);

        // Dosen memilih A → kuota penuh, B otomatis tidak dipilih.
        $minatA = MinatTawaran::where('mahasiswa_id', $a->id)->first();
        Livewire::actingAs($this->pu->user)->test(Tawaran::class)->call('pilih', $minatA->id)->assertHasNoErrors();
        $this->assertSame('dipilih', $minatA->fresh()->status);
        $this->assertSame('ditolak', MinatTawaran::where('mahasiswa_id', $b->id)->value('status'));
        $this->assertTrue($t->fresh()->penuh());

        // Penuh tetap tampil, tombol nonaktif.
        $c = $this->mhs('G1A022204');
        Livewire::actingAs($c->user)->test(TawaranJudul::class)->assertSee('Deteksi hoaks')->assertSee('Kuota tawaran sudah penuh.');
        $this->get(route('beranda'))->assertOk()->assertSee('Deteksi hoaks')->assertSee('Penuh');

        // A mengajukan judul: formulir terisi, usulan PU = dosen penawar.
        Livewire::actingAs($a->user)->withQueryParams(['dariTawaran' => $t->id])->test(SkripsiSaya::class)
            ->assertSet('form', true)->assertSet('usul_pu_id', $this->pu->id)->assertSet('judul', 'Deteksi hoaks berbahasa Indonesia')
            ->set('ringkasan', str_repeat('Latar belakang dan tujuan penelitian. ', 2))->call('kirim')->assertHasNoErrors();
        $p = $a->pengajuanJudul()->first();
        $this->assertSame($t->id, $p->tawaran_judul_id);
        $this->assertSame(StatusJudul::Diajukan, $p->status);
        $this->assertNull(app(LayananTawaran::class)->terpilihBelumDiajukan($a->fresh()));
    }

    public function test_maks_tiga_minat_dan_terpilih_membatalkan_minat_lain(): void
    {
        $l = app(LayananTawaran::class);
        $ts = collect(range(1, 4))->map(fn () => $this->tawaran(2));
        $m = $this->mhs('G1A022205');
        foreach ($ts->take(3) as $t) {
            $l->minat($m, $t, 'Alasan berminat yang cukup panjang.');
        }
        $this->assertContains('Maksimal 3 minat yang menunggu sekaligus. Batalkan salah satu dulu.', $l->hambatanMinat($m, $ts[3]));

        $l->pilih($m->minatTawaran()->where('tawaran_judul_id', $ts[0]->id)->first(), $this->pu);
        $this->assertSame(['dipilih', 'batal', 'batal'], $m->minatTawaran()->orderBy('id')->pluck('status')->all());
        $this->assertSame(['Anda sudah terpilih di tawaran lain. Ajukan judulnya melalui menu Pengajuan judul.'], $l->hambatanMinat($m, $ts[3]));

        // Dosen yang tidak memenuhi syarat PU tidak bisa membuat tawaran.
        $this->pu->update(['homebase' => false]);
        Livewire::actingAs($this->pu->user)->test(Tawaran::class)->assertSee('Belum bisa membuat tawaran baru')
            ->set('tawaran', ['judul' => 'Judul lain yang cukup panjang', 'deskripsi' => 'Deskripsi yang cukup panjang sekali.', 'kbk' => 'Rekayasa Perangkat Lunak', 'jalur' => 'reguler', 'syarat' => '', 'kuota' => 1])
            ->call('simpan')->assertHasErrors('tawaran.judul');
    }
}
