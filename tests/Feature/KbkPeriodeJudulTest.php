<?php

namespace Tests\Feature;

use App\Enums\Peran;
use App\Livewire\Akademik\Pengesahan;
use App\Livewire\Dosen\Tawaran;
use App\Livewire\Koordinator\AccTawaran;
use App\Livewire\Mahasiswa\DataAkademik as Halaman;
use App\Livewire\Staf\MkPilihan as HalamanMk;
use App\Models\KomprePendaftaran;
use App\Models\Mahasiswa;
use App\Models\MkPilihan;
use App\Models\Periode;
use App\Models\TawaranJudul;
use App\Services\LayananJudul;
use App\Services\LayananTawaran;
use App\Services\SyaratKbk;
use App\Support\PeriodePendaftaran;
use App\Support\Tugas;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\Feature\Concerns\AlurSkripsi;
use Tests\TestCase;

/** Syarat KBK (MK pilihan), ACC tawaran judul oleh Koordinator Skripsi, periode pengajuan judul. */
class KbkPeriodeJudulTest extends TestCase
{
    use AlurSkripsi, RefreshDatabase;

    protected function setUp(): void
    {
        $this->siapkan();
    }

    private function mhs(string $nim = 'G1A022401'): Mahasiswa
    {
        $m = Mahasiswa::query()->create(['user_id' => $this->akun(Peran::Mahasiswa)->id, 'nim' => $nim, 'nama' => 'Mhs '.$nim, 'angkatan' => 2022, 'sks_lulus' => 130, 'status' => 'aktif', 'dosen_pa_id' => $this->pu->id]);
        KomprePendaftaran::query()->create(['mahasiswa_id' => $m->id, 'periode_id' => Periode::untuk('kompre', 2026, 6)->id, 'kbk' => 'RPL', 'tema' => 'x', 'status' => 'lulus']);

        return $m;
    }

    private function mk(string $kode): int
    {
        return MkPilihan::query()->where('kode', $kode)->value('id');
    }

    public function test_syarat_kbk_dari_mk_pilihan_disahkan_pa_dan_pengecualian(): void
    {
        config(['simtama.syarat_kbk' => true, 'simtama.akademik_wajib_sah' => true]);
        $this->assertGreaterThan(10, MkPilihan::query()->count()); // data contoh dari migrasi
        $m = $this->mhs();
        $kbk = app(SyaratKbk::class);
        $this->assertStringContainsString('Isi MK pilihan', implode(' ', app(LayananJudul::class)->hambatan($m)));

        // Citra: 2 MK C/B + Visi Komputer (Citra & KCDS) B; D tidak dihitung. KCDS: Visi Komputer + ML A + Data Mining C = 3.
        Livewire::actingAs($m->user)->test(Halaman::class)->call('buka')
            ->set('sks_lulus', 130)->set('ipk', '3,2')->set('ada_de', '0')
            ->set('transkrip', UploadedFile::fake()->create('t.pdf', 50, 'application/pdf'))
            ->set('mk', [
                $this->mk('TIF-3401') => 'C', $this->mk('TIF-3403') => 'B', $this->mk('TIF-3404') => 'D',
                $this->mk('TIF-3402') => 'B', $this->mk('TIF-3101') => 'A', $this->mk('TIF-3102') => 'C',
            ])->call('kirim')->assertHasNoErrors();
        $this->assertNull($m->fresh()->mk_pilihan); // belum sah
        $d = $m->dataAkademik()->latest('id')->first();
        $this->assertCount(6, $d->mk_pilihan);
        Livewire::actingAs($this->pu->user)->test(Pengesahan::class)->call('sahkan', $d->id)->assertHasNoErrors();

        $m = $m->fresh();
        $st = $kbk->status($m);
        $this->assertTrue($st['Pengolahan Citra Digital']['boleh']);
        $this->assertSame(3, $st['Pengolahan Citra Digital']['lulus']);
        $this->assertTrue($st['Komputasi Cerdas dan Data Science']['boleh']);
        $this->assertFalse($st['Rekayasa Perangkat Lunak']['boleh']);
        $this->assertSame('Lulus 0 dari 3 MK pilihan KBK ini (nilai minimal C)', $st['Rekayasa Perangkat Lunak']['alasan']);
        $this->assertSame([], $kbk->hambatan($m));

        $data = ['judul' => 'Sistem informasi inventaris laboratorium', 'ringkasan' => str_repeat('Ringkasan. ', 4), 'kbk' => 'Rekayasa Perangkat Lunak', 'jalur' => 'reguler'];
        try {
            app(LayananJudul::class)->ajukan($m, $data);
            $this->fail('KBK yang belum memenuhi syarat harus ditolak.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('kbk', $e->errors());
        }

        // Pengecualian Koordinator Skripsi.
        Livewire::actingAs($this->koord)->test(HalamanMk::class)->set('tab', 'pengecualian')
            ->call('pilihMhs', $m->id)->set('kbkKecuali', 'Rekayasa Perangkat Lunak')->set('alasan', 'Lulus MK setara dari prodi asal.')
            ->call('beriPengecualian')->assertHasNoErrors();
        $this->assertTrue($kbk->status($m)['Rekayasa Perangkat Lunak']['boleh']);
        $this->assertNotNull(app(LayananJudul::class)->ajukan($m, $data)->id);
        $this->assertSame(1, DB::table('log_sistem')->where('aksi', 'pengecualian')->count());

        // Staf mengelola MK + impor CSV (KBK lebih dari satu dipisah |).
        $csv = UploadedFile::fake()->createWithContent('mk.csv', "kode;nama;sks;kbk\nTIF-3999;Komputasi Awan;3;Rekayasa Perangkat Lunak|Keamanan Siber dan Jaringan\nTIF-3998;Salah;3;KBK Fiktif\n");
        Livewire::actingAs($this->staf)->test(HalamanMk::class)->set('csv', $csv)->call('impor')
            ->assertSet('hasilImpor.dibuat', 1);
        $this->assertSame(['Rekayasa Perangkat Lunak', 'Keamanan Siber dan Jaringan'], MkPilihan::query()->where('kode', 'TIF-3999')->first()->kbk);
        Livewire::actingAs($this->staf)->test(HalamanMk::class)->set('tab', 'pengecualian')->call('beriPengecualian')->assertForbidden();
    }

    public function test_tawaran_perlu_acc_koordinator_skripsi(): void
    {
        $isi = ['judul' => 'Deteksi hoaks berbahasa Indonesia', 'deskripsi' => 'Membangun model klasifikasi hoaks dengan IndoBERT.', 'kbk' => 'Komputasi Cerdas dan Data Science', 'jalur' => 'reguler', 'syarat' => '', 'kuota' => 2];
        Livewire::actingAs($this->pu->user)->test(Tawaran::class)->call('baru')->set('tawaran', $isi)->call('simpanDraf')->assertHasNoErrors();
        $t = TawaranJudul::query()->latest('id')->first();
        $this->assertSame('draf', $t->status);
        $this->assertSame(0, LayananTawaran::jumlahMenunggu());

        Livewire::actingAs($this->pu->user)->test(Tawaran::class)->call('ajukan', $t->id);
        $this->assertSame('menunggu', $t->fresh()->status);
        $this->assertSame(0, TawaranJudul::query()->tampil()->count());
        $this->assertSame(1, Tugas::perMenu($this->koord)['/koordinator/tawaran'] ?? 0);
        $this->assertSame(1, $this->koord->notifications()->count());

        Livewire::actingAs($this->koord)->test(AccTawaran::class)->call('kembalikan', $t->id)->set('catatan', 'Perjelas metode.')->call('kirimKembalikan')->assertHasNoErrors();
        $this->assertSame('dikembalikan', $t->fresh()->status);
        Livewire::actingAs($this->pu->user)->test(Tawaran::class)->assertSee('Perjelas metode.')->call('ubah', $t->id)
            ->set('tawaran.deskripsi', 'Membangun model klasifikasi hoaks dengan IndoBERT dan evaluasi F1.')->call('simpan');
        $this->assertSame('menunggu', $t->fresh()->status);
        Livewire::actingAs($this->koord)->test(AccTawaran::class)->call('acc', $t->id);
        $this->assertSame('tayang', $t->fresh()->status);
        $this->assertSame(1, TawaranJudul::query()->tampil()->count());

        // Ubah kuota langsung berlaku; ubah judul kembali menunggu ACC.
        Livewire::actingAs($this->pu->user)->test(Tawaran::class)->call('ubah', $t->id)->set('tawaran.kuota', 3)->call('simpan');
        $this->assertSame(['tayang', 3], [$t->fresh()->status, $t->fresh()->kuota]);
        Livewire::actingAs($this->pu->user)->test(Tawaran::class)->call('ubah', $t->id)->set('tawaran.judul', 'Deteksi hoaks dan ujaran kebencian')->call('simpan');
        $this->assertSame('menunggu', $t->fresh()->status);
        $this->assertSame(0, TawaranJudul::query()->tampil()->count());

        Livewire::actingAs($this->pu->user)->test(AccTawaran::class)->assertForbidden();
    }

    public function test_periode_pengajuan_judul(): void
    {
        config(['simtama.periode_judul' => true]);
        $hitung = app(PeriodePendaftaran::class);
        $bulan = CarbonImmutable::now()->startOfMonth()->addMonth();
        $rentang = $hitung->judul($bulan->year, $bulan->month);
        $m = $this->mhs();
        $l = app(LayananJudul::class);

        // Di luar periode: ditutup, perbaikan (revisi) tetap boleh.
        $this->travelTo($rentang['selesai']->addDays(3)->setTime(9, 0));
        $this->assertStringStartsWith('Pengajuan judul sedang ditutup.', $l->hambatanPeriode());
        $this->assertContains($l->hambatanPeriode(), $l->hambatan($m));

        // Hari pertama periode: mahasiswa yang bisa mengajukan diberi tahu sekali.
        $this->travelTo($rentang['mulai']->setTime(7, 5));
        $this->assertNull($l->hambatanPeriode());
        $this->assertGreaterThanOrEqual(1, $l->kabariPeriode());
        $this->assertSame(1, $m->user->notifications()->where('data->judul', 'Pengajuan judul dibuka')->count());
        $this->assertSame(0, $l->kabariPeriode());

        $p = $l->ajukan($m, ['judul' => 'Sistem informasi inventaris laboratorium', 'ringkasan' => str_repeat('Ringkasan. ', 4), 'kbk' => 'Rekayasa Perangkat Lunak', 'jalur' => 'reguler']);
        $this->assertSame(Periode::dibukaUntuk('judul')->id, $p->periode_id);

        // Hari terakhir: Koordinator Skripsi diberi tahu.
        $this->travelTo($rentang['selesai']->setTime(7, 5));
        $this->assertSame(1, $l->kabariPeriode());
        $this->assertSame(1, $this->koord->notifications()->where('data->judul', 'Periode judul ditutup hari ini')->count());

        // Buka darurat oleh staf.
        $this->travelTo($rentang['selesai']->addDays(3)->setTime(9, 0));
        Periode::untuk('judul', $bulan->year, $bulan->month)->update(['darurat_sampai' => today()->addDay(), 'darurat_alasan' => 'Sistem sempat gangguan']);
        $this->assertNull($l->hambatanPeriode());
    }
}
