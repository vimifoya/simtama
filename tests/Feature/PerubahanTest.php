<?php

namespace Tests\Feature;

use App\Enums\Jalur;
use App\Enums\JenisUjian;
use App\Enums\TahapSkripsi;
use App\Livewire\Dosen\Persetujuan as DosenPersetujuan;
use App\Livewire\Koordinator\Acc as KoordAcc;
use App\Livewire\Mahasiswa\Skripsi as MhsSkripsi;
use App\Models\PermohonanAcc;
use App\Models\Skripsi;
use App\Services\BebanBimbingan;
use App\Services\LayananBimbingan;
use App\Services\LayananPerubahan;
use App\Services\LayananUjian;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\Feature\Concerns\AlurSkripsi;
use Tests\TestCase;

/** Perubahan judul (Lamp. 24) dan pindah jalur: PU & PP → Koordinator Skripsi. */
class PerubahanTest extends TestCase
{
    use AlurSkripsi, RefreshDatabase;

    protected function setujuiSemua(PermohonanAcc $p): void
    {
        $b = app(LayananBimbingan::class);
        foreach ($p->persetujuan()->whereIn('peran', ['pu', 'pp'])->get() as $ps) {
            $b->putuskanAcc($ps, $ps->dosen->user, true, null);
        }
        $b->putuskanAcc($p->persetujuan()->where('peran', 'koord')->sole(), $this->koord, true, null);
    }

    public function test_ganti_judul_setelah_sempro_mengulang_dari_proposal(): void
    {
        $this->jalani(JenisUjian::Sempro, 0, 80);
        $this->logDisetujui('hasil', 3);
        $lama = $this->s->fresh();
        $this->assertSame(TahapSkripsi::Penelitian, $lama->tahap);
        $m = $lama->mahasiswa;
        $sebelum = app(BebanBimbingan::class)->jumlah($this->pu);

        $this->actingAs($m->user);
        Livewire::test(MhsSkripsi::class)->call('bukaUbah', 'ganti_judul')
            ->set('judulBaru', $lama->judul)->set('ringkasanBaru', str_repeat('Ringkasan baru. ', 3))->set('alasanUbah', 'Data penelitian tidak tersedia')
            ->call('kirimUbah')->assertHasErrors('judulBaru');
        Livewire::test(MhsSkripsi::class)->call('bukaUbah', 'ganti_judul')
            ->set('judulBaru', 'Sistem Rekomendasi Baru Berbasis Graf')->set('ringkasanBaru', str_repeat('Ringkasan baru. ', 3))->set('alasanUbah', 'Data penelitian tidak tersedia')
            ->set('berkasUbah', UploadedFile::fake()->create('proposal.pdf', 30, 'application/pdf'))
            ->call('kirimUbah')->assertHasNoErrors();

        $p = PermohonanAcc::query()->where('jenis', 'ganti_judul')->sole();
        $this->assertSame(3, $p->persetujuan()->count());
        $this->assertSame($lama->judul, $p->data['judul_lama']);
        $this->assertNotEmpty(app(LayananPerubahan::class)->hambatan($lama->fresh(), 'pindah_jalur'), 'satu permohonan berjalan sekaligus');

        // Dosen dan koordinator melihat isi perubahan.
        $this->actingAs($this->pu->user);
        Livewire::test(DosenPersetujuan::class)->assertSee('Perubahan judul')->assertSee('Sistem Rekomendasi Baru Berbasis Graf');
        $this->setujuiSemua($p);
        $this->actingAs($this->koord);
        Livewire::test(KoordAcc::class)->set('tab', 'selesai')->assertSee('Sistem Rekomendasi Baru Berbasis Graf');

        $lama->refresh();
        $this->assertFalse($lama->aktif);
        $this->assertSame('ganti_judul', $lama->berakhir);
        $baru = $m->skripsiAktif()->first();
        $this->assertNotSame($lama->id, $baru->id);
        $this->assertSame('Sistem Rekomendasi Baru Berbasis Graf', $baru->judul);
        $this->assertSame(TahapSkripsi::Proposal, $baru->tahap);
        $this->assertSame($lama->id, $baru->skripsi_asal_id);
        $this->assertEqualsCanonicalizing([$this->pu->id, $this->pp->id], $baru->pembimbingAktif()->pluck('dosen_id')->all());
        $this->assertSame($sebelum, app(BebanBimbingan::class)->jumlah($this->pu), 'beban PU tidak berubah');
        $this->assertSame('ganti', $m->pengajuanJudul()->latest('id')->first()->jenis);

        // Mulai lagi: ACC proposal dengan log baru, lalu Sempro ulang percobaan pertama skripsi baru.
        $b = app(LayananBimbingan::class);
        $this->assertSame('acc_proposal', $b->jenisAcc($baru));
        $this->assertSame(0, $b->jumlahDisetujui($baru));
        $this->assertNotEmpty($b->hambatanAcc($baru));
        $this->assertNull(app(LayananUjian::class)->lulus($baru, JenisUjian::Sempro));
        $this->assertTrue($m->user->notifications()->where('data->judul', 'Perubahan judul disetujui')->exists());

        // Lembar persetujuan & verifikasi publik menampilkan judul baru.
        $this->actingAs($this->pu->user)->get(route('acc.pdf', $p->fresh()))->assertOk();
        $this->get(route('verifikasi', $p->kode))->assertOk()->assertSee('Sistem Rekomendasi Baru Berbasis Graf');
    }

    public function test_pindah_jalur_reguler_ke_publikasi_setelah_sempro(): void
    {
        $this->jalani(JenisUjian::Sempro, 0, 80);
        $s = $this->s->fresh();
        $l = app(LayananPerubahan::class);

        $this->actingAs($s->mahasiswa->user);
        Livewire::test(MhsSkripsi::class)->call('bukaUbah', 'pindah_jalur')->assertSet('jalurBaru', 'publikasi')
            ->set('alasanUbah', 'Hasil awal siap dijadikan artikel')->call('kirimUbah')->assertHasErrors('berkasUbah')
            ->set('berkasUbah', UploadedFile::fake()->create('lamp20.pdf', 10, 'application/pdf'))->call('kirimUbah')->assertHasNoErrors();
        $p = PermohonanAcc::query()->where('jenis', 'pindah_jalur')->sole();

        // Ditolak PP → dikembalikan dengan catatan, bisa diajukan lagi.
        $b = app(LayananBimbingan::class);
        $ps = $p->persetujuan()->where('peran', 'pp')->sole();
        $b->putuskanAcc($ps, $ps->dosen->user, false, 'Lengkapi rencana jurnal');
        $this->assertSame('ditolak', $p->fresh()->status);
        $this->assertSame(Jalur::Reguler, $s->fresh()->jalur);
        $this->assertSame([], $l->hambatan($s->fresh(), 'pindah_jalur'));

        $p2 = $l->ajukanJalur($s->fresh(), Jalur::Publikasi, 'Rencana jurnal sudah ada', $p->berkas_id);
        $this->setujuiSemua($p2);
        $s->refresh();
        $this->assertSame(Jalur::Publikasi, $s->jalur);
        $this->assertSame(TahapSkripsi::Artikel, $s->tahap);
        $this->assertSame('acc_artikel', $b->jenisAcc($s));

        // Kembali ke reguler: Artikel → Penelitian.
        $this->assertSame(TahapSkripsi::Penelitian, $l->tahapPindah(TahapSkripsi::Artikel, Jalur::Reguler));
    }

    public function test_ganti_judul_mengikuti_log_lama_bisa_diatur_koordinator(): void
    {
        $this->logDisetujui('proposal', 10);
        $lama = $this->s->fresh();
        $this->actingAs($lama->mahasiswa->user);
        Livewire::test(MhsSkripsi::class)->call('bukaUbah', 'ganti_judul')->assertSet('logUbah', 'baru')
            ->set('judulBaru', 'Judul Pengganti yang Cukup Panjang')->set('ringkasanBaru', str_repeat('Ringkasan baru. ', 3))
            ->set('alasanUbah', 'Objek penelitian berubah')->set('logUbah', 'lama')->call('kirimUbah')->assertHasNoErrors();
        $p = PermohonanAcc::query()->where('jenis', 'ganti_judul')->sole();
        $this->assertSame('lama', $p->data['log']);

        // Koordinator bisa mengubah pilihan sebelum memutuskan.
        Livewire::actingAs($this->koord)->test(KoordAcc::class)->set('tab', 'proses')->assertSee('ikuti log lama')
            ->call('aturLog', $p->id, 'baru')->call('aturLog', $p->id, 'lama');
        $this->assertSame('lama', $p->fresh()->data['log']);
        $this->setujuiSemua($p->fresh());

        $baru = $lama->mahasiswa->skripsiAktif()->first();
        $b = app(LayananBimbingan::class);
        $this->assertSame(10, $b->jumlahDisetujui($baru));
        $this->assertSame(10, $lama->log()->count(), 'riwayat asli tetap di skripsi lama');
        $this->assertSame([], array_values(array_filter($b->hambatanAcc($baru), fn ($h) => str_contains($h, 'Log'))));
        $this->expectException(HttpException::class);
        app(LayananPerubahan::class)->aturLog($p->fresh(), 'baru', $this->koord);
    }

    public function test_hambatan_perubahan(): void
    {
        $l = app(LayananPerubahan::class);
        $s = $this->s->fresh();
        $s->update(['tahap' => TahapSkripsi::Sidang]);
        $this->assertNotEmpty($l->hambatan($s, 'pindah_jalur'));
        $this->assertSame([], $l->hambatan($s, 'ganti_judul'));
        $s->update(['tahap' => TahapSkripsi::Lulus]);
        $this->assertNotEmpty($l->hambatan($s, 'ganti_judul'));

        // Pendaftaran ujian yang berjalan menghalangi perubahan.
        $s->update(['tahap' => TahapSkripsi::Proposal]);
        $p = $this->keBulan(0);
        app(LayananUjian::class)->daftar($s->fresh(), JenisUjian::Sempro, $p, $this->berkas(JenisUjian::Sempro));
        $this->assertNotEmpty($l->hambatan($s->fresh(), 'ganti_judul'));
        $this->assertInstanceOf(Skripsi::class, $s->fresh());
    }
}
