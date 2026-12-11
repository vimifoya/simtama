<?php

namespace Tests\Feature;

use App\Enums\HasilUjian;
use App\Enums\JenisUjian;
use App\Enums\StatusUjian;
use App\Enums\TahapSkripsi;
use App\Livewire\Koordinator\Judul as KoordJudul;
use App\Livewire\Laporan\Index as Laporan;
use App\Livewire\Mahasiswa\Skripsi as MhsSkripsi;
use App\Models\PengajuanJudul;
use App\Services\KemiripanJudul;
use App\Services\LaporanProdi;
use App\Services\LayananPengingat;
use App\Support\Pengaturan;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\Feature\Concerns\AlurSkripsi;
use Tests\TestCase;

/** Pengingat tenggat, cek kemiripan judul, arsip skripsi publik, dan statistik Koordinator Prodi. */
class FiturRekomendasiTest extends TestCase
{
    use AlurSkripsi, RefreshDatabase;

    public function test_kemiripan_judul(): void
    {
        $k = app(KemiripanJudul::class);
        $this->s->update(['judul' => 'Sistem Pakar Diagnosa Penyakit Tanaman Kopi Menggunakan Metode Certainty Factor']);
        $lulus = $this->skripsi('G1A022102');
        $lulus->update(['judul' => 'Klasifikasi Citra Daun Padi dengan CNN', 'tahap' => TahapSkripsi::Lulus, 'tgl_lulus' => '2025-05-01', 'aktif' => true]);

        $hasil = $k->cari('Diagnosa Penyakit Tanaman Kopi Berbasis Certainty Factor dan Android');
        $this->assertSame('Sistem Pakar Diagnosa Penyakit Tanaman Kopi Menggunakan Metode Certainty Factor', $hasil->first()['judul']);
        $this->assertGreaterThanOrEqual(70, $hasil->first()['skor']);
        $this->assertTrue($k->cari('Aplikasi Kasir Toko Bangunan Berbasis Web')->isEmpty());
        // Judul milik sendiri tidak dihitung.
        $this->assertTrue($k->cari($this->s->judul, ['mahasiswa_id' => $this->s->mahasiswa_id])->isEmpty());

        // Tampil di formulir mahasiswa dan di halaman Koordinator Skripsi.
        $baru = $this->skripsi('G1A022103');
        $mBaru = $baru->mahasiswa;
        $baru->delete();
        Livewire::actingAs($mBaru->user)->test(MhsSkripsi::class)->set('form', true)
            ->set('judul', 'Klasifikasi Citra Daun Padi Menggunakan CNN')->assertSee('Judul yang mirip')->assertSee('Sudah lulus');
        $p = PengajuanJudul::query()->create(['mahasiswa_id' => $mBaru->id, 'judul' => 'Klasifikasi Citra Daun Padi Menggunakan CNN', 'ringkasan' => 'x', 'kbk' => 'Rekayasa Perangkat Lunak', 'jalur' => 'reguler', 'status' => 'diajukan']);
        Livewire::actingAs($this->koord)->test(KoordJudul::class)->call('pilih', $p->id)->assertSee('Judul yang mirip')->assertSee('Mhs G1A022102');
    }

    public function test_pengingat_tenggat_revisi_dan_antar_tahap(): void
    {
        $u = $this->jalani(JenisUjian::Sempro, 0, 80);
        $this->assertSame(TahapSkripsi::Penelitian, $this->s->fresh()->tahap);
        $l = app(LayananPengingat::class);
        $batas = CarbonImmutable::parse($u->jadwal_mulai)->startOfDay()->addMonthsNoOverflow(12);

        // Belum waktunya.
        $this->assertSame(0, $l->kirim($batas->subDays(20)));
        // H-14: mahasiswa, PU, PP mendapat pengingat; tidak dikirim dua kali.
        $this->assertSame(1, $l->kirim($batas->subDays(14)));
        $this->assertSame(0, $l->kirim($batas->subDays(13)));
        $tenggat = fn ($u) => $u->notifications()->get()->filter(fn ($n) => str_contains($n->data['judul'], 'enggat'));
        $this->assertStringContainsString('Semhas', $tenggat($this->s->mahasiswa->user)->first()->data['pesan']);
        $this->assertCount(1, $tenggat($this->pu->user));
        // H-3 dikirim sekali lagi.
        $this->assertSame(1, $l->kirim($batas->subDays(3)));
        $this->assertSame(0, $l->kirim($batas->subDays(2)));
        $this->assertCount(2, $tenggat($this->s->mahasiswa->user));

        // Revisi: scheduler terlewat sampai H-2 → hanya satu pengingat (H-3), H-14 dianggap terkirim.
        $u->update(['status' => StatusUjian::Selesai, 'hasil' => HasilUjian::Major, 'batas_revisi' => today()->addDays(30)]);
        DB::table('pengingat_tenggat')->delete();
        $hari = today()->addDays(28)->toImmutable();
        $this->assertSame(1, $l->kirim(CarbonImmutable::parse($hari)));
        $this->assertSame(2, DB::table('pengingat_tenggat')->where('kunci', 'like', 'revisi:%')->count());
        $this->assertSame(0, $l->kirim(CarbonImmutable::parse($hari)->addDay()));

        // Dimatikan lewat pengaturan.
        app(Pengaturan::class)->set(['pengingat.hari' => []]);
        DB::table('pengingat_tenggat')->delete();
        $this->assertSame(0, $l->kirim($hari));
    }

    public function test_arsip_publik_dan_statistik(): void
    {
        $lulus = $this->skripsi('G1A022109');
        $lulus->update(['judul' => 'Deteksi Hoaks Berita dengan IndoBERT', 'abstrak' => 'Penelitian ini mendeteksi hoaks.', 'tahap' => TahapSkripsi::Lulus,
            'tgl_mulai' => '2025-01-10', 'tgl_lulus' => '2025-09-01', 'nilai_akhir' => 82, 'nilai_huruf' => 'A', 'rincian_nilai' => ['bulan' => 7.7]]);
        $sembunyi = $this->skripsi('G1A022110');
        $sembunyi->update(['judul' => 'Judul Disembunyikan', 'tahap' => TahapSkripsi::Lulus, 'tgl_lulus' => '2025-08-01', 'arsip_publik' => false]);

        $this->get(route('beranda'))->assertOk()->assertSee('Arsip skripsi')->assertSee('Deteksi Hoaks Berita dengan IndoBERT')->assertDontSee('Judul Disembunyikan');
        $this->get(route('arsip', ['q' => 'hoaks']))->assertOk()->assertSee('Penelitian ini mendeteksi hoaks.')->assertSee($this->pu->nama_lengkap);
        $this->get(route('arsip', ['tahun' => 2024]))->assertOk()->assertDontSee('Deteksi Hoaks');
        $this->get(route('arsip', ['kbk' => 'Rekayasa Perangkat Lunak']))->assertOk()->assertSee('Deteksi Hoaks');

        // Statistik: skripsi berjalan tanpa kemajuan ≥ 6 bulan = macet.
        $this->s->update(['tgl_mulai' => today()->subMonths(8), 'created_at' => today()->subMonths(8)]);
        $st = app(LaporanProdi::class)->statistik(2025);
        $this->assertSame(2, $st['lulus']);
        $this->assertSame(7.7, $st['rata_bulan']);
        $this->assertSame(100, $st['tepat']);
        $this->assertSame(1, $st['sebaran']['6–12 bulan']);
        $this->assertTrue($st['macet']->contains(fn ($r) => $r['skripsi']->id === $this->s->id));
        $this->assertSame(2, collect($st['akreditasi'])->firstWhere('tahun', 2025)['lulus']);

        Livewire::actingAs($this->kaprodi)->test(Laporan::class)->set('tahun', 2025)->set('tab', 'statistik')
            ->assertSee('Macet lebih dari')->assertSee('G1A022101')->assertSee('Rekap 5 tahun');
        $csv = $this->actingAs($this->kaprodi)->get(route('laporan.csv', ['jenis' => 'akreditasi', 'tahun' => 2025]));
        $csv->assertOk();
        $this->assertStringContainsString('2025;0;2;7,7', str_replace('7.7', '7,7', $csv->streamedContent()));
        $this->actingAs($this->kaprodi)->get(route('laporan.csv', ['jenis' => 'macet', 'tahun' => 2025]))->assertOk();
        $this->actingAs($this->kaprodi)->get(route('dashboard'))->assertOk()->assertSee('Statistik skripsi');
    }
}
