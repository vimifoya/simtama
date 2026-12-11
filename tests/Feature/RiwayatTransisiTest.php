<?php

namespace Tests\Feature;

use App\Enums\JenisUjian;
use App\Enums\StatusUjian;
use App\Enums\TahapSkripsi;
use App\Livewire\Mahasiswa\RiwayatTransisi as Wizard;
use App\Livewire\Staf\AktivasiTransisi;
use App\Livewire\Staf\Transisi;
use App\Livewire\Transisi\Verifikasi;
use App\Models\Dosen;
use App\Models\Mahasiswa;
use App\Models\Periode;
use App\Models\RiwayatTransisi;
use App\Models\User;
use App\Services\AktivasiAkun;
use App\Services\LayananArtikel;
use App\Services\LayananJudul;
use App\Services\LayananKompre;
use App\Services\LayananTransisi;
use App\Services\LayananUjian;
use App\Support\KartuAkun;
use App\Support\Tugas;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Livewire\Livewire;
use Tests\Feature\Concerns\AlurSkripsi;
use Tests\TestCase;

/** Pendaftaran mahasiswa transisi: QR khusus, akun oleh staf, wizard riwayat, verifikasi, pengesahan. */
class RiwayatTransisiTest extends TestCase
{
    use AlurSkripsi, RefreshDatabase;

    protected Dosen $pa;

    protected function setUp(): void
    {
        $this->siapkan();
        $this->pa = $this->dosen();
    }

    private function pdf(): UploadedFile
    {
        return UploadedFile::fake()->create('b.pdf', 30, 'application/pdf');
    }

    private function daftarQr(string $nim): User
    {
        $a = app(AktivasiAkun::class)->untuk('transisi');
        $this->get(route('aktivasi.transisi', $a->kode()))->assertOk()->assertSee('mahasiswa transisi');
        $this->post(route('aktivasi.transisi.store'), [
            'nim' => $nim, 'nama' => 'mhs transisi', 'email' => strtolower($nim).'@mhs.test', 'phone' => '081234567890',
            'dosen_pa_id' => $this->pa->id, 'bukti' => '2001-02-03', 'password' => 'rahasia123', 'password_confirmation' => 'rahasia123',
            'foto' => FotoProfilTest::dataUrl(400, 400),
        ])->assertRedirect(route('login'));

        return Mahasiswa::where('nim', $nim)->first()->user;
    }

    public function test_qr_transisi_terpisah_dan_berganti(): void
    {
        Livewire::actingAs($this->staf)->test(AktivasiTransisi::class)->assertSee('belum dimulai')->call('mulai')->assertSee('mahasiswa transisi');
        $biasa = app(AktivasiAkun::class);
        $transisi = app(AktivasiAkun::class)->untuk('transisi');
        $this->assertTrue($transisi->aktif());
        $this->assertFalse($biasa->aktif()); // sesi akun biasa tidak ikut terbuka
        $this->assertNotSame($biasa->kode(), $transisi->kode());
        $this->assertStringContainsString('/aktivasi-transisi/', $transisi->url());
        Auth::logout();

        // Kode QR akun biasa tidak berlaku di halaman transisi; QR lama ditolak.
        $this->get(route('aktivasi.transisi', $transisi->kode($transisi->slot() - 3)))->assertSee('kedaluwarsa');
        $u = $this->daftarQr('G1A019001');
        $r = $u->mahasiswa->riwayatTransisi;
        $this->assertSame('draf', $r->status);
        $this->assertSame('qr', $r->sumber);
        $this->assertTrue($u->mahasiswa->menungguRiwayat());
        $this->assertContains('Anda terdaftar sebagai mahasiswa transisi. Lengkapi riwayat skripsi dan tunggu verifikasinya.', app(LayananJudul::class)->hambatan($u->mahasiswa));
        $this->actingAs($u)->get(route('dashboard'))->assertOk()->assertSee('Riwayat skripsi (transisi)');
        $this->actingAs($u)->get(route('mahasiswa.transisi'))->assertOk()->assertSee('Akademik');
        $this->actingAs($this->staf)->get(route('kelola.transisi'))->assertOk()->assertSee('QR transisi');
        $this->actingAs($this->staf)->get(route('transisi.verifikasi', ['status' => 'draf']))->assertOk()->assertSee('G1A019001');
    }

    public function test_akun_transisi_dibuat_staf(): void
    {
        Livewire::actingAs($this->staf)->test(Transisi::class)->set('formAkun', true)
            ->set('akun', ['nim' => 'g1a019002', 'nama' => 'budi santoso', 'tgl_lahir' => '2001-01-01', 'email' => '', 'phone' => '', 'dosen_pa_id' => $this->pa->id])
            ->call('buatAkun')->assertHasNoErrors();
        $m = Mahasiswa::where('nim', 'G1A019002')->first();
        $this->assertSame('Budi Santoso', $m->nama);
        $this->assertTrue($m->user->must_change_password);
        $this->assertSame('staf', $m->riwayatTransisi->sumber);
        $this->assertSame(1, KartuAkun::jumlah());

        // Mahasiswa yang skripsinya sudah tercatat tidak bisa dibuka formulirnya.
        Livewire::actingAs($this->staf)->test(Transisi::class)
            ->set('akun', ['nim' => $this->skripsi('G1A019003')->mahasiswa->nim, 'nama' => 'x y', 'tgl_lahir' => '2001-01-01', 'email' => '', 'phone' => '', 'dosen_pa_id' => $this->pa->id])
            ->call('buatAkun')->assertHasErrors('akun.nim');
    }

    public function test_wizard_draf_kirim_tolak_dan_sahkan_semhas(): void
    {
        app(AktivasiAkun::class)->untuk('transisi')->mulai();
        $u = $this->daftarQr('G1A019004');
        $this->actingAs($u);
        $tglSempro = now()->subMonths(8)->startOfMonth()->addDays(10)->toDateString();
        $tglSemhas = now()->subMonths(2)->startOfMonth()->addDays(10)->toDateString();

        $w = Livewire::test(Wizard::class)->assertSet('langkah', 2);
        // Draf boleh belum lengkap.
        $w->set('isi.sks_lulus', 140)->call('simpanDraf')->assertHasNoErrors();
        $this->assertSame(140, RiwayatTransisi::first()->nilai('sks_lulus'));
        // Lanjut wajib lengkap.
        $w->call('lanjut')->assertHasErrors(['isi.ipk', 'unggah.transkrip']);
        $w->set('isi.ipk', '3.40')->set('unggah.transkrip', $this->pdf())->call('lanjut')->assertHasNoErrors()->assertSet('langkah', 3);
        $w->set('isi.judul', 'Sistem rekomendasi jalur skripsi berbasis graf')->set('isi.kbk', 'Rekayasa Perangkat Lunak')->set('isi.jalur', 'reguler')
            ->set('isi.tgl_mulai', now()->subYear()->toDateString())->set('isi.pu_id', $this->pu->id)->set('isi.pp_id', $this->pu->id)
            ->set('unggah.sk', $this->pdf())->call('lanjut')->assertHasErrors('isi.pp_id');
        $w->set('isi.pp_id', $this->pp->id)->call('lanjut')->assertHasNoErrors()->assertSet('langkah', 4);
        $ujian = fn (string $tgl) => ['tgl' => $tgl, 'ketua_id' => $this->ketua->id, 'anggota_id' => $this->anggota->id, 'hasil' => 'minor', 'nilai' => 80, 'revisi' => 'selesai'];
        $w->set('isi.tahap', 'semhas')->set('isi.sempro', ['tgl' => $tglSempro, 'ketua_id' => $this->pu->id, 'anggota_id' => $this->anggota->id, 'hasil' => 'minor', 'nilai' => 80, 'revisi' => 'selesai'])
            ->set('isi.semhas', array_merge($ujian($tglSemhas), ['revisi' => 'belum', 'nilai' => 85]))
            ->set('unggah.sempro_ba', $this->pdf())->set('unggah.semhas_ba', $this->pdf())
            ->call('lanjut')->assertHasErrors('isi.sempro.ketua_id'); // penguji tidak boleh PU
        $w->set('isi.sempro', $ujian($tglSempro))->call('lanjut')->assertHasNoErrors()->assertSet('langkah', 5);
        $w->call('kirim')->assertHasErrors('pernyataan');
        $w->set('pernyataan', true)->call('kirim')->assertHasNoErrors();
        $r = RiwayatTransisi::first();
        $this->assertSame('dikirim', $r->status);
        $this->assertSame($this->pu->id, $r->nilai('pu_id'));
        // Lencana angka di sidebar verifikator.
        $this->assertSame(1, Tugas::perMenu($this->pu->user)['/transisi/verifikasi'] ?? 0);
        $this->actingAs($this->pu->user)->get(route('dosen.bimbingan'))->assertSee('1 perlu ditindaklanjuti');

        // PU & PA boleh memverifikasi; dosen lain tidak.
        $l = app(LayananTransisi::class);
        $this->assertTrue($l->bolehVerifikasi($this->pu->user, $r));
        $this->assertTrue($l->bolehVerifikasi($this->pa->user, $r));
        $this->assertTrue($l->bolehVerifikasi($this->koord, $r));
        $this->assertFalse($l->bolehVerifikasi($this->anggota->user, $r));
        $this->actingAs($this->anggota->user)->get(route('transisi.verifikasi', ['r' => $r->id]))->assertNotFound();
        $this->actingAs($u)->get(route('transisi.verifikasi'))->assertForbidden();

        // PA mengembalikan dengan catatan, mahasiswa memperbaiki dan mengirim ulang.
        Livewire::actingAs($this->pa->user)->test(Verifikasi::class)->assertSee('G1A019004')->call('buka', $r->id)
            ->call('tolak')->assertHasErrors('catatan')->set('catatan', 'Nilai Semhas tidak sesuai BA.')->call('tolak');
        $this->assertSame('ditolak', $r->fresh()->status);
        $this->assertGreaterThan(0, $u->notifications()->count());
        Livewire::actingAs($u)->test(Wizard::class)->call('perbaiki')->assertSet('langkah', 2)->call('ke', 5)->set('pernyataan', true)->call('kirim')->assertHasNoErrors();

        // PU mengoreksi nilai lalu mengesahkan.
        Livewire::actingAs($this->pu->user)->test(Verifikasi::class)->call('buka', $r->id)->set('koreksi', true)
            ->set('isi.semhas.nilai', 86)->call('simpanKoreksi')->assertHasNoErrors()->call('sahkan')->assertHasNoErrors();

        $r->refresh();
        $this->assertSame('sah', $r->status);
        $m = $u->mahasiswa->fresh();
        $s = $m->skripsiAktif;
        $this->assertSame($r->skripsi_id, $s->id);
        $this->assertTrue($s->isTransisi());
        $this->assertTrue($s->data_migrasi);
        $this->assertSame(TahapSkripsi::Semhas, $s->tahap); // revisi Semhas belum selesai
        $this->assertSame(140, $m->sks_lulus);
        $this->assertFalse($m->menungguRiwayat());
        $semhas = $s->ujian()->where('jenis', 'semhas')->first();
        $this->assertSame(StatusUjian::Selesai, $semhas->status);
        $this->assertTrue($semhas->dalamRevisi());
        $this->assertEquals(86, $semhas->nilai);
        $this->assertNotNull($semhas->ba_scan_id);
        $this->assertSame('menunggu', $semhas->dosen()->where('peran', 'pu')->value('revisi_status'));
        $this->assertSame($this->ketua->id, $semhas->dosen()->where('peran', 'ketua')->value('dosen_id'));
        $sempro = $s->ujian()->where('jenis', 'sempro')->first();
        $this->assertSame(StatusUjian::RevisiDisetujui, $sempro->status);

        // Revisi Semhas lama disetujui PU & PP lewat alur biasa → tahap Sidang.
        $l = app(LayananUjian::class);
        foreach ($semhas->dosen()->whereIn('peran', ['pu', 'pp'])->get() as $d) {
            $l->putuskanRevisi($d, true, null);
        }
        $this->assertSame(TahapSkripsi::Sidang, $s->fresh()->tahap);
        // Kompre belum lulus: syarat Sidang untuk mahasiswa transisi.
        $this->assertContains('Belum terpenuhi: Lulus Ujian Komprehensif (mahasiswa transisi).', $l->hambatan($m->fresh(), JenisUjian::Sidang, null));
        // Kompre tidak diblokir tahap skripsi (hanya periode & syarat SKS).
        $periode = Periode::untuk('kompre', (int) now()->year, (int) now()->month);
        $this->assertSame([], array_values(array_filter(app(LayananKompre::class)->hambatan($m->fresh(), $periode), fn ($h) => ! str_contains($h, 'ditutup'))));
    }

    public function test_sahkan_proposal_dan_publikasi_dengan_kompre_lama(): void
    {
        $l = app(LayananTransisi::class);
        [$m] = $l->buatOlehStaf(['nim' => 'G1A019005', 'nama' => 'Cici', 'tgl_lahir' => '2001-01-01', 'dosen_pa_id' => $this->pa->id], $this->staf);
        $r = $m->riwayatTransisi;
        $isi = [
            'sks_lulus' => 138, 'ipk' => '3.5', 'kompre' => 'lulus', 'kompre_tgl' => now()->subMonths(6)->toDateString(), 'kompre_nilai' => 77,
            'judul' => 'Klasifikasi citra daun dengan CNN ringan', 'kbk' => 'Pengolahan Citra Digital', 'jalur' => 'publikasi',
            'tgl_mulai' => now()->subMonths(10)->toDateString(), 'pu_id' => $this->pu->id, 'pp_id' => $this->pp->id,
            'tahap' => 'sempro', 'sempro' => ['tgl' => now()->subMonths(5)->toDateString(), 'ketua_id' => $this->ketua->id, 'anggota_id' => $this->anggota->id, 'hasil' => 'major', 'nilai' => 78, 'revisi' => 'selesai'],
            'artikel' => ['status' => 'diterima', 'judul' => 'Light CNN', 'venue' => 'Jurnal X', 'jenis' => 'jurnal', 'peringkat' => 'sinta2', 'tgl_submit' => now()->subMonths(3)->toDateString(), 'tgl_diterima' => now()->subMonth()->toDateString()],
        ];
        foreach ([2, 3, 4] as $n) {
            $l->simpan($r->fresh(), $n, $isi, ['transkrip' => $this->pdf(), 'kompre_bukti' => $this->pdf(), 'sk' => $this->pdf(), 'sempro_ba' => $this->pdf(), 'loa' => $this->pdf()], $m->user);
        }
        $l->kirim($r->fresh());
        $s = $l->sahkan($r->fresh(), $this->staf);

        $this->assertSame(TahapSkripsi::Sidang, $s->tahap); // LoA diterima
        $this->assertTrue($m->fresh()->lulusKompre());
        $this->assertNotNull(app(LayananArtikel::class)->diterima($s));
        $this->assertSame($this->pu->id, $s->pu->dosen_id);

        // Proposal: jumlah bimbingan menjadi log disetujui.
        [$m2] = $l->buatOlehStaf(['nim' => 'G1A019006', 'nama' => 'Dedi', 'tgl_lahir' => '2001-01-01', 'dosen_pa_id' => $this->pa->id], $this->staf);
        $isi2 = ['kompre' => 'belum', 'tahap' => 'proposal', 'jalur' => 'reguler', 'jumlah_bimbingan' => 6] + array_diff_key($isi, array_flip(['kompre', 'kompre_tgl', 'kompre_nilai', 'tahap', 'jalur', 'sempro', 'artikel']));
        foreach ([2, 3, 4] as $n) {
            $l->simpan($m2->riwayatTransisi->fresh(), $n, $isi2, ['transkrip' => $this->pdf(), 'sk' => $this->pdf(), 'kartu' => $this->pdf()], $m2->user);
        }
        $l->kirim($m2->riwayatTransisi->fresh());
        $s2 = $l->sahkan($m2->riwayatTransisi->fresh(), $this->koord);
        $this->assertSame(TahapSkripsi::Proposal, $s2->tahap);
        $this->assertSame(6, $s2->log()->where('status', 'disetujui')->count());
        $this->assertFalse($m2->fresh()->lulusKompre());
    }
}
