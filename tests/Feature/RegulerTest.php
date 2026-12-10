<?php

namespace Tests\Feature;

use App\Enums\HasilUjian;
use App\Enums\JenisUjian;
use App\Enums\Peran;
use App\Enums\StatusUjian;
use App\Enums\TahapSkripsi;
use App\Livewire\KoordinatorProdi\RekomendasiSidang;
use App\Livewire\Mahasiswa\Ujian as MhsUjian;
use App\Livewire\Staf\Kelulusan;
use App\Models\Dosen;
use App\Models\KomprePendaftaran;
use App\Models\Mahasiswa;
use App\Models\Periode;
use App\Models\PermohonanAcc;
use App\Models\Persyaratan;
use App\Models\Skripsi;
use App\Models\Ujian;
use App\Models\User;
use App\Services\BebanBimbingan;
use App\Services\LayananBimbingan;
use App\Services\LayananKelulusan;
use App\Services\LayananUjian;
use Carbon\CarbonImmutable;
use Database\Seeders\PengaturanAwalSeeder;
use Database\Seeders\PeranIzinSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

/** Fase 4: jalur reguler Sempro → rekomendasi → Semhas → rekomendasi (+Koordinator Prodi) → Sidang → administrasi akhir → lulus. */
class RegulerTest extends TestCase
{
    use RefreshDatabase;

    protected Skripsi $s;

    protected Dosen $pu;

    protected Dosen $pp;

    protected Dosen $ketua;

    protected Dosen $anggota;

    protected User $staf;

    protected User $koord;

    protected User $kaprodi;

    protected CarbonImmutable $awal;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('berkas_lokal');
        config(['livewire.temporary_file_upload.cleanup' => false]);
        $this->seed([PeranIzinSeeder::class, PengaturanAwalSeeder::class]);
        $this->staf = $this->akun(Peran::Staf);
        $this->koord = $this->akun(Peran::Dosen, Peran::KoordinatorSkripsi);
        $this->kaprodi = $this->akun(Peran::KoordinatorProdi);
        $this->pu = $this->dosen();
        $this->pp = $this->dosen();
        $this->ketua = $this->dosen();
        $this->anggota = $this->dosen();
        $this->s = $this->skripsi('G1A022101');
        $this->awal = CarbonImmutable::now()->startOfMonth()->addMonth();
    }

    protected function akun(Peran ...$peran): User
    {
        return tap(User::factory()->create())->syncRoles(array_map(fn ($p) => $p->value, $peran));
    }

    protected function dosen(): Dosen
    {
        $u = $this->akun(Peran::Dosen);

        return Dosen::query()->create(['user_id' => $u->id, 'nama' => 'D'.$u->id, 'nip' => 'N'.$u->id, 'homebase' => true, 'jabatan' => 'lektor'])->fresh();
    }

    protected function skripsi(string $nim, string $jalur = 'reguler'): Skripsi
    {
        $u = $this->akun(Peran::Mahasiswa);
        $m = Mahasiswa::query()->create(['user_id' => $u->id, 'nim' => $nim, 'nama' => 'Mhs '.$nim, 'angkatan' => 2022, 'sks_lulus' => 140, 'status' => 'aktif']);
        KomprePendaftaran::query()->create(['mahasiswa_id' => $m->id, 'periode_id' => Periode::untuk('kompre', 2026, 6)->id, 'kbk' => 'RPL', 'tema' => 'x', 'status' => 'lulus']);
        $m->pengajuanJudul()->create(['judul' => 'Judul '.$nim, 'ringkasan' => 'x', 'kbk' => 'Rekayasa Perangkat Lunak', 'jalur' => $jalur, 'status' => 'disetujui']);
        $s = Skripsi::query()->create(['mahasiswa_id' => $m->id, 'judul' => 'Judul '.$nim, 'kbk' => 'Rekayasa Perangkat Lunak', 'jalur' => $jalur, 'tahap' => 'proposal', 'aktif' => true]);
        $s->pembimbing()->create(['dosen_id' => $this->pu->id, 'peran' => 'pu']);
        $s->pembimbing()->create(['dosen_id' => $this->pp->id, 'peran' => 'pp']);
        $s->permohonanAcc()->create(['kode' => (string) Str::uuid(), 'jenis' => 'acc_proposal', 'status' => 'disetujui', 'selesai_at' => now()]);

        return $s;
    }

    protected function logDisetujui(string $fase, int $n = 10): void
    {
        foreach (range(1, $n) as $i) {
            $this->s->log()->create(['fase' => $fase, 'dosen_id' => $i % 2 ? $this->pu->id : $this->pp->id, 'tanggal' => today(), 'topik' => "Bimbingan $i", 'status' => 'disetujui']);
        }
    }

    /** @return array<int, UploadedFile> */
    protected function berkas(JenisUjian $j): array
    {
        return app(LayananUjian::class)->syarat($j, $this->s->jalur, $this->s->fresh())
            ->mapWithKeys(fn (Persyaratan $p) => [$p->id => UploadedFile::fake()->create('f.'.$p->ekstensi()[0], 20)])->all();
    }

    /** Pindah ke masa pendaftaran bulan ke-n setelah awal. */
    protected function keBulan(int $n): Periode
    {
        $b = $this->awal->addMonthsNoOverflow($n);
        $this->travelTo($b->addDay());
        $p = Periode::untuk('ujian', $b->year, $b->month);
        $this->travelTo($p->buka->setTime(9, 0));

        return $p;
    }

    /** Jalani satu ujian dari daftar sampai revisi disetujui keempat dosen. */
    protected function jalani(JenisUjian $j, int $bulan, int $skor, array $data = []): Ujian
    {
        $l = app(LayananUjian::class);
        $p = $this->keBulan($bulan);
        $u = $l->daftar($this->s->fresh(), $j, $p, $this->berkas($j), $data);
        foreach ($u->berkas as $b) {
            $l->periksaBerkas($b, 'valid', null, $this->staf);
        }
        $l->selesaiVerifikasi($u->fresh(), $this->staf);
        $l->tetapkanPenguji($u->fresh(), $this->ketua, $this->anggota, $this->koord);

        $this->travelTo($p->tutup->addDays(5)->setTime(8, 0));
        $hari = now()->addDays(7)->next('Wednesday')->setTime(9, 0);
        $l->jadwalkan($u->fresh(), $hari, 'Ruang A', null, true);
        $this->travelTo($hari->setTime(9, 30));
        $u = $u->fresh('dosen');
        $l->catatKehadiran($u, $u->dosen->mapWithKeys(fn ($d) => [$d->id => 'luring'])->all());
        $kode = array_column($l->rubrik($j), 'kode');
        foreach ($u->fresh()->dosen as $d) {
            $l->nilai($d, array_fill_keys($kode, $skor), null);
        }
        $l->kunci($u->fresh(), HasilUjian::Minor, null);
        $l->unggahRevisi($u->fresh(), UploadedFile::fake()->create('rev.pdf', 10, 'application/pdf'), null);
        foreach ($u->fresh()->dosen as $d) {
            $l->putuskanRevisi($d, true, null);
        }

        return $u->fresh();
    }

    protected function rekomendasi(string $fase): PermohonanAcc
    {
        $b = app(LayananBimbingan::class);
        $this->logDisetujui($fase);
        $p = $b->ajukanAcc($this->s->fresh(), null, null);
        foreach ($p->persetujuan()->whereIn('peran', ['pu', 'pp'])->get() as $ps) {
            $b->putuskanAcc($ps, $ps->dosen->user, true, null);
        }

        return $p->fresh();
    }

    public function test_alur_reguler_sampai_lulus(): void
    {
        $l = app(LayananUjian::class);
        $sempro = $this->jalani(JenisUjian::Sempro, 0, 80);
        $this->assertSame(TahapSkripsi::Penelitian, $this->s->fresh()->tahap);

        // Semhas: perlu rekomendasi PU & PP (tanpa Koordinator).
        $p = $this->keBulan(5);
        $m = $this->s->mahasiswa->fresh();
        $this->assertContains('Belum terpenuhi: Rekomendasi PU & PP.', $l->hambatan($m, JenisUjian::Semhas, $p));
        $this->assertSame('rekomendasi_semhas', app(LayananBimbingan::class)->jenisAcc($this->s->fresh()));
        $rek = $this->rekomendasi('hasil');
        $this->assertSame('disetujui', $rek->status);
        $this->assertSame(2, $rek->persetujuan()->count());
        $this->assertSame([], $l->hambatan($m, JenisUjian::Semhas, $p));

        $semhas = $this->jalani(JenisUjian::Semhas, 5, 85);
        $this->assertEquals(85, (float) $semhas->nilai); // bobot Lamp. 26 (95) dinormalisasi
        $this->assertSame(TahapSkripsi::Sidang, $this->s->fresh()->tahap);
        $this->actingAs($m->user)->get(route('verifikasi', $semhas->kode))->assertSee('Berita Acara Seminar Hasil');

        // Sidang: rekomendasi PU, PP, lalu Koordinator Program Studi.
        $rek = $this->rekomendasi('pra_sidang');
        $this->assertSame('menunggu', $rek->status);
        $kp = $rek->persetujuan()->where('peran', 'kaprodi')->first();
        $this->assertTrue($this->kaprodi->notifications()->exists());
        $this->actingAs($this->koord);
        $this->get(route('kaprodi.sidang'))->assertForbidden();
        $this->actingAs($this->kaprodi);
        Livewire::test(RekomendasiSidang::class)->assertSee($this->s->judul)->call('putuskan', $kp->id, true)->assertHasNoErrors();
        $this->assertSame('disetujui', $rek->fresh()->status);
        $this->get(route('acc.pdf', $rek))->assertOk();

        // TOEFL di bawah minimum ditolak saat daftar.
        $p = $this->keBulan(7);
        try {
            $l->daftar($this->s->fresh(), JenisUjian::Sidang, $p, $this->berkas(JenisUjian::Sidang), ['skor_toefl' => 400, 'persen_turnitin' => 12]);
            $this->fail('TOEFL < 430 seharusnya ditolak');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('toefl', $e->errors());
        }
        $sidang = $this->jalani(JenisUjian::Sidang, 7, 90, ['skor_toefl' => 450, 'persen_turnitin' => 12.5]);
        $this->assertSame(450, $sidang->skor_toefl);
        $s = $this->s->fresh();
        $this->assertSame(TahapSkripsi::RevisiAkhir, $s->tahap);

        // Administrasi akhir oleh mahasiswa.
        $this->actingAs($m->user);
        $lc = Livewire::test(MhsUjian::class)->assertSee('Administrasi akhir')->set('formAkhir', true);
        foreach (app(LayananKelulusan::class)->syarat($s) as $syarat) {
            $lc->set("akhir.{$syarat->id}", UploadedFile::fake()->create('a.'.$syarat->ekstensi()[0], 20));
        }
        $lc->call('kirimAkhir')->assertHasNoErrors();
        $this->assertSame('diajukan', $s->fresh()->akhir_status);

        // Staf memeriksa lalu mengesahkan kelulusan.
        $this->actingAs($this->staf);
        $k = Livewire::test(Kelulusan::class)->assertSee($m->nama)->call('pilih', $s->id)->call('validSisa')->call('selesai')->assertHasNoErrors();
        $this->assertSame('valid', $s->fresh()->akhir_status);
        $k->set('tanggal', today()->toDateString())->call('sahkan')->assertHasNoErrors();

        $s->refresh();
        $r = app(LayananKelulusan::class)->rincian($s);
        $bulan = $r['bulan'];
        $this->assertTrue($bulan > 6 && $bulan <= 12, "durasi {$bulan} bulan");
        // 80×20% + 85×20% + 90×30% + 74×30% = 82,2
        $this->assertEquals(82.2, $s->nilai_akhir);
        $this->assertSame('A', $s->nilai_huruf);
        $this->assertSame(TahapSkripsi::Lulus, $s->tahap);
        $this->assertSame('lulus', $m->fresh()->status);
        $this->assertSame(0, app(BebanBimbingan::class)->jumlah($this->pu));

        $this->actingAs($m->user)->get(route('kelulusan.pdf', $s))->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->actingAs($this->skripsi('G1A022999')->mahasiswa->user)->get(route('kelulusan.pdf', $s))->assertForbidden();
        $this->get(route('verifikasi', $s->kode_lulus))->assertOk()->assertSee('Lembar nilai akhir skripsi')->assertSee('82,20');
        $this->assertSame($sempro->id, $l->lulus($s, JenisUjian::Sempro)->id);
    }

    public function test_lewat_batas_waktu_mewajibkan_surat_keterangan(): void
    {
        $l = app(LayananUjian::class);
        $this->jalani(JenisUjian::Sempro, 0, 80);
        $normal = $l->syarat(JenisUjian::Semhas, $this->s->jalur, $this->s->fresh())->count();
        $this->keBulan(13);
        $info = $l->batasWaktu($this->s->fresh(), JenisUjian::Semhas);
        $this->assertTrue($info['lewat']);
        $lewat = $l->syarat(JenisUjian::Semhas, $this->s->jalur, $this->s->fresh());
        $this->assertSame($normal + 1, $lewat->count());
        $this->assertTrue($lewat->contains('kondisi', 'lewat_batas'));
    }

    public function test_semhas_tidak_untuk_publikasi_dan_batal_mengembalikan_tahap(): void
    {
        $pub = $this->skripsi('G1A022102', 'publikasi');
        $pub->update(['tahap' => 'artikel']);
        $p = $this->keBulan(1);
        $this->assertSame(['Seminar Hasil hanya untuk jalur reguler.'], app(LayananUjian::class)->hambatan($pub->mahasiswa, JenisUjian::Semhas, $p));
        $this->assertNull(app(LayananBimbingan::class)->jenisAcc($pub->fresh()));

        $this->jalani(JenisUjian::Sempro, 0, 80);
        $this->rekomendasi('hasil');
        $p = $this->keBulan(3);
        $l = app(LayananUjian::class);
        $u = $l->daftar($this->s->fresh(), JenisUjian::Semhas, $p, $this->berkas(JenisUjian::Semhas));
        $this->assertSame(TahapSkripsi::Semhas, $this->s->fresh()->tahap);
        $l->batalkan($u);
        $this->assertSame(TahapSkripsi::Penelitian, $this->s->fresh()->tahap);
        $this->assertSame(StatusUjian::Dibatalkan, $u->fresh()->status);
    }
}
