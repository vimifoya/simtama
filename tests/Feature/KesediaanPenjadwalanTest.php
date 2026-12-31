<?php

namespace Tests\Feature;

use App\Enums\JenisUjian;
use App\Enums\Peran;
use App\Enums\StatusUjian;
use App\Livewire\Dosen\Kesediaan as DosenKesediaan;
use App\Livewire\Mahasiswa\Ujian as MhsUjian;
use App\Livewire\Staf\HariH;
use App\Livewire\Staf\Penjadwalan;
use App\Livewire\Staf\Tasted;
use App\Models\Dosen;
use App\Models\KesediaanDosen;
use App\Models\KomprePendaftaran;
use App\Models\Mahasiswa;
use App\Models\Periode;
use App\Models\Persyaratan;
use App\Models\RiwayatJadwal;
use App\Models\Skripsi;
use App\Models\Ujian;
use App\Models\User;
use App\Services\LaporanProdi;
use App\Services\LayananJadwal;
use App\Services\LayananTasted;
use App\Services\LayananUjian;
use App\Support\Pengaturan;
use App\Support\Tugas;
use Carbon\CarbonImmutable;
use Database\Seeders\PeranIzinSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class KesediaanPenjadwalanTest extends TestCase
{
    use RefreshDatabase;

    protected Dosen $pu;

    protected Dosen $pp;

    protected Dosen $ketua;

    protected Dosen $anggota;

    protected User $staf;

    protected User $koord;

    protected Periode $periode;

    protected function setUp(): void
    {
        parent::setUp();
        config(['livewire.temporary_file_upload.cleanup' => false]);
        $this->seed(PeranIzinSeeder::class);
        $this->staf = $this->akun(Peran::Staf);
        $this->koord = $this->akun(Peran::Dosen, Peran::KoordinatorSkripsi);
        [$this->pu, $this->pp, $this->ketua, $this->anggota] = [$this->dosen(), $this->dosen(), $this->dosen(), $this->dosen()];

        $this->travelTo(now()->startOfMonth()->addMonth()->addDays(2));
        $this->periode = Periode::untuk('ujian', now()->year, now()->month);
        $this->travelTo($this->periode->buka->setTime(9, 0));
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

    /** Sempro sampai penguji ditetapkan (PU, PP, ketua, anggota sama untuk semua). */
    protected function siapJadwal(string $nim): Ujian
    {
        $u = $this->akun(Peran::Mahasiswa);
        $m = Mahasiswa::query()->create(['user_id' => $u->id, 'nim' => $nim, 'nama' => 'Mhs '.$nim, 'angkatan' => 2022, 'sks_lulus' => 135, 'status' => 'aktif']);
        KomprePendaftaran::query()->create(['mahasiswa_id' => $m->id, 'periode_id' => Periode::untuk('kompre', 2026, 6)->id, 'kbk' => 'RPL', 'tema' => 'x', 'status' => 'lulus']);
        $s = Skripsi::query()->create(['mahasiswa_id' => $m->id, 'judul' => 'Judul '.$nim, 'kbk' => 'Rekayasa Perangkat Lunak', 'jalur' => 'reguler', 'tahap' => 'proposal', 'aktif' => true]);
        $s->pembimbing()->create(['dosen_id' => $this->pu->id, 'peran' => 'pu']);
        $s->pembimbing()->create(['dosen_id' => $this->pp->id, 'peran' => 'pp']);
        $s->permohonanAcc()->create(['kode' => (string) Str::uuid(), 'jenis' => 'acc_proposal', 'status' => 'disetujui', 'selesai_at' => now()]);

        $l = app(LayananUjian::class);
        $berkas = $l->syarat(JenisUjian::Sempro, $s->jalur)
            ->mapWithKeys(fn (Persyaratan $p) => [$p->id => UploadedFile::fake()->create('f.'.$p->ekstensi()[0], 20)])->all();
        $ujian = $l->daftar($s, JenisUjian::Sempro, $this->periode, $berkas);
        foreach ($ujian->berkas as $b) {
            $l->periksaBerkas($b, 'valid', null, $this->staf);
        }
        $l->selesaiVerifikasi($ujian->fresh(), $this->staf);
        $l->tetapkanPenguji($ujian->fresh(), $this->ketua, $this->anggota, $this->koord);

        return $ujian->fresh();
    }

    protected function jadwal(): LayananJadwal
    {
        return app(LayananJadwal::class);
    }

    protected function hariPertama(): CarbonImmutable
    {
        return $this->jadwal()->hari($this->periode)->first();
    }

    public function test_kesediaan_dosen_menentukan_warna_slot(): void
    {
        $u = $this->siapJadwal('G1A022001');
        $h = $this->hariPertama();
        $ruang = $this->jadwal()->ruang()[0];
        $jam = $h->setTime(8, 0);

        $this->assertSame('hijau', $this->jadwal()->nilaiSel($u, $jam, $ruang)['warna']);

        // Dosen menandai tidak bisa lewat halamannya (klik sel = alihkan).
        $this->actingAs($this->anggota->user);
        Livewire::test(DosenKesediaan::class)->call('alihkan', $h->toDateString(), '08:00');
        $this->assertSame(1, KesediaanDosen::query()->where('dosen_id', $this->anggota->id)->count());
        $n = $this->jadwal()->nilaiSel($u, $jam, $ruang);
        $this->assertSame('kuning', $n['warna']); // 3 dari 4 masih kuorum
        $this->assertSame(3, $n['tersedia']);

        // Klik lagi = batal.
        Livewire::test(DosenKesediaan::class)->call('alihkan', $h->toDateString(), '08:00');
        $this->assertSame(0, KesediaanDosen::query()->where('dosen_id', $this->anggota->id)->count());

        // Dua dosen tidak bisa → di bawah kuorum → merah; jam lain tetap hijau.
        $this->jadwal()->alihkan($this->anggota, $h, '08:00', $this->staf);
        $this->jadwal()->alihkan($this->ketua, $h, null, $this->staf); // sehari penuh
        $this->assertSame('merah', $this->jadwal()->nilaiSel($u, $jam, $ruang)['warna']);
        $this->assertSame('kuning', $this->jadwal()->nilaiSel($u, $h->setTime(13, 0), $ruang)['warna']);

        // Rutin mingguan: tiap hari itu tidak bisa.
        $besok = $this->jadwal()->hari($this->periode)->get(1);
        $this->jadwal()->tambahRutin($this->pu, $besok->dayOfWeekIso, null, null, $this->staf, 'Mengajar');
        $this->assertNotEmpty($this->jadwal()->tidakBisa($this->pu->id, $besok->setTime(10, 0)));
        $this->assertNotEmpty($this->jadwal()->tidakBisa($this->pu->id, $besok->addWeek()->setTime(15, 0)));
        $this->assertEmpty($this->jadwal()->tidakBisa($this->pp->id, $besok->setTime(10, 0)));

        // Halaman dosen tampil dengan pola rutin.
        $this->actingAs($this->pu->user);
        Livewire::test(DosenKesediaan::class)->assertOk()->assertSee('Mengajar');
    }

    public function test_papan_tempatkan_susun_otomatis_dan_terbitkan(): void
    {
        $u1 = $this->siapJadwal('G1A022001');
        $u2 = $this->siapJadwal('G1A022002');
        $u3 = $this->siapJadwal('G1A022003');
        $h = $this->hariPertama();
        $ruang = $this->jadwal()->ruang();

        $this->actingAs($this->staf);
        $lc = Livewire::test(Penjadwalan::class, ['periode' => $this->periode->id]);
        $lc->call('pilihKartu', $u1->id)->call('tempatkan', $h->toDateString(), '08:00', $ruang[0])->assertHasNoErrors();
        $this->assertNotNull($u1->fresh()->draf_mulai);

        // Dosen yang sama di jam yang sama (ruang lain) → bentrok, ditolak.
        $lc->call('pilihKartu', $u2->id)->call('tempatkan', $h->toDateString(), '08:00', $ruang[1])->assertHasErrors('papan');
        $this->assertNull($u2->fresh()->draf_mulai);

        // Susun otomatis menempatkan sisanya tanpa bentrok.
        $lc->call('susun');
        $draf = Ujian::query()->whereIn('id', [$u1->id, $u2->id, $u3->id])->get();
        $this->assertCount(3, $draf->whereNotNull('draf_mulai'));
        $this->assertCount(3, $draf->pluck('draf_mulai')->map->format('Y-m-d H:i')->unique());
        $this->assertSame(StatusUjian::PengujiDitetapkan, $u2->fresh()->status); // draf belum terbit

        $lc->call('pilihSemua')->call('terbitkan')->assertHasNoErrors();
        foreach ([$u1, $u2, $u3] as $u) {
            $this->assertSame(StatusUjian::Dijadwalkan, $u->fresh()->status);
            $this->assertNull($u->fresh()->draf_mulai);
        }
        $this->assertSame(3, RiwayatJadwal::query()->where('tindakan', 'terbit')->count());
        $this->assertTrue($u1->skripsi->mahasiswa->user->notifications()->exists());

        // Cetak & ekspor.
        $this->get(route('kelola.jadwal.cetak', ['periode' => $this->periode->id, 'per' => 'hari']))->assertOk()->assertHeader('content-type', 'application/pdf');
        $csv = $this->get(route('kelola.jadwal.ekspor', ['periode' => $this->periode->id]))->assertOk()->streamedContent();
        $this->assertStringContainsString('Mhs G1A022003', $csv);
        $this->get(route('kelola.jadwal'))->assertOk();
        $this->get(route('kelola.kesediaan'))->assertOk();
        $this->get(route('kelola.kesediaan.dosen', $this->ketua))->assertOk();
    }

    public function test_papan_pilihan_ruang_dan_pilih_ruang_per_sel(): void
    {
        $u1 = $this->siapJadwal('G1A022011');
        $u2 = $this->siapJadwal('G1A022012');
        $h = $this->hariPertama();
        $ruang = $this->jadwal()->ruang();

        $this->actingAs($this->staf);
        // Semua ruang (bawaan): ketuk sel → pilih ruang → tempatkan.
        $lc = Livewire::test(Penjadwalan::class, ['periode' => $this->periode->id])->assertSet('ruangTampil', '');
        $lc->call('bukaSel', $h->toDateString(), '08:00')->assertSet('sel', null); // tanpa kartu terpilih tidak terbuka
        $lc->call('pilihKartu', $u1->id)->call('bukaSel', $h->toDateString(), '08:00')
            ->assertSet('sel', $h->toDateString().' 08:00')->assertSee('Pilih ruang')->assertSee('Disarankan')
            ->call('tempatkan', $h->toDateString(), '08:00', $ruang[0])->assertHasNoErrors()->assertSet('sel', null);
        $this->assertSame($ruang[0], $u1->fresh()->draf_ruang);
        $lc->assertSee(Str::limit($u1->skripsi->mahasiswa->nama, 16));

        // Bentrok dosen tetap ditolak walau ruang lain.
        $lc->call('pilihKartu', $u2->id)->call('bukaSel', $h->toDateString(), '08:00')
            ->call('tempatkan', $h->toDateString(), '08:00', $ruang[1])->assertHasErrors('papan');
        $this->assertNull($u2->fresh()->draf_mulai);

        // Per ruang: pilihan disimpan di preferensi akun dan dipakai lagi.
        $lc->call('pilihRuang', $ruang[1])->assertSet('ruangTampil', $ruang[1]);
        $this->assertSame($ruang[1], $this->staf->fresh()->preferensi('jadwal_ruang'));
        $lc->call('tempatkan', $h->toDateString(), '10:00', $ruang[1])->assertHasNoErrors();
        $this->assertSame($ruang[1], $u2->fresh()->draf_ruang);
        Livewire::test(Penjadwalan::class, ['periode' => $this->periode->id])->assertSet('ruangTampil', $ruang[1]);

        // Ruang tak dikenal → kembali ke semua ruang.
        $lc->call('pilihRuang', 'Ruang Antah')->assertSet('ruangTampil', '');
        $this->assertSame('', $this->staf->fresh()->preferensi('jadwal_ruang'));
    }

    public function test_tasted_dicatat_perlu_diperbarui_dan_nilai(): void
    {
        $u = $this->siapJadwal('G1A022021');
        $h = $this->hariPertama();
        $ruang = $this->jadwal()->ruang();
        $this->jadwal()->tempatkan($u, $h->setTime(8, 0), $ruang[0]);
        $this->jadwal()->terbitkan([$u->id], $this->staf);
        $u = $u->fresh();
        $this->assertSame('tasted', pengaturan('ba.sumber'));
        $this->assertSame('belum', $u->statusTasted());

        $this->actingAs($this->staf);
        $this->assertContains(['file', 'Seminar perlu dicatat/diperbarui di TASTED', 1, route('kelola.tasted', ['tab' => 'belum'])], Tugas::untuk($this->staf));
        Livewire::test(HariH::class, ['ujian' => $u])
            ->assertSee('Catat di TASTED')->assertSee('Cetak lembar penilaian')->assertDontSee('Cetak BA')
            ->assertSee('Mhs G1A022021')->assertSee($this->ketua->nama)
            ->set('tastedNomor', 'BA/123')->call('catatTasted')->assertHasNoErrors();
        $u = $u->fresh();
        $this->assertSame('sudah', $u->statusTasted());
        $this->assertSame('BA/123', $u->tasted_nomor);
        $this->assertSame($this->staf->id, $u->tasted_oleh);
        $this->get(route('ujian.ba-kosong', [$u, 'lembar' => 1]))->assertOk();

        // Jadwal dipindah setelah dicatat → perlu diperbarui + staf dikabari sekali.
        $alt = $this->jadwal()->alternatif($u, 1)[0];
        $this->jadwal()->ubah($u, 'pindah', ['mulai' => $alt['mulai']->toDateTimeString(), 'ruang' => $alt['ruang'], 'paksa' => true], 'Ruang dipakai', $this->staf);
        $u = $u->fresh();
        $this->assertSame('perlu', $u->statusTasted());
        $this->assertStringContainsString('jadwal berubah', $u->tasted_ubah_ket);
        $this->assertSame(1, $this->staf->notifications()->where('data->judul', 'Perbarui data di TASTED')->count());
        Livewire::test(Tasted::class)->set('tab', 'perlu')->assertSee('Mhs G1A022021');
        $csv = $this->get(route('kelola.tasted.csv', ['tab' => 'perlu']))->assertOk()->streamedContent();
        $this->assertStringContainsString('BA/123', $csv);

        Livewire::test(HariH::class, ['ujian' => $u])->assertSee('Sudah diperbarui di TASTED')->call('catatTasted');
        $this->assertSame('sudah', $u->fresh()->statusTasted());
        $this->assertSame('BA/123', $u->fresh()->tasted_nomor); // nomor lama dipertahankan

        // Ganti penguji → perlu diperbarui; penguji sama → tidak.
        app(LayananUjian::class)->tetapkanPenguji($u->fresh(), $this->ketua, $this->anggota, $this->koord);
        $this->assertSame('sudah', $u->fresh()->statusTasted());
        $lain = $this->dosen();
        app(LayananUjian::class)->tetapkanPenguji($u->fresh(), $this->ketua, $lain, $this->koord);
        $this->assertSame('perlu', $u->fresh()->statusTasted());
        $this->assertStringContainsString('penguji berubah', $u->fresh()->tasted_ubah_ket);
        app(LayananTasted::class)->catat($u->fresh(), $this->staf);

        // Catat nilai (opsi admin): setelah hasil dikunci ada langkah kedua.
        app(Pengaturan::class)->set(['tasted.catat_nilai' => true]);
        $u->fresh()->forceFill(['dikunci_at' => now(), 'status' => StatusUjian::Selesai, 'nilai' => 81])->saveQuietly();
        $this->assertSame('nilai', $u->fresh()->statusTasted());
        Livewire::test(HariH::class, ['ujian' => $u->fresh()])->assertSee('Nilai untuk TASTED')->call('catatNilaiTasted');
        $this->assertSame('sudah', $u->fresh()->statusTasted());

        // Mahasiswa & dosen tidak melihat TASTED.
        $this->actingAs($u->skripsi->mahasiswa->user);
        Livewire::test(MhsUjian::class)->assertDontSee('TASTED');

        // BA dari SIMTAMA: fitur TASTED tidak tampil.
        $this->actingAs($this->staf);
        app(Pengaturan::class)->set(['ba.sumber' => 'simtama']);
        $this->assertNull($u->fresh()->statusTasted());
        Livewire::test(HariH::class, ['ujian' => $u->fresh()])->assertDontSee('Catat di TASTED')->assertSee('Cetak BA');
        $this->get(route('kelola.tasted'))->assertNotFound();
    }

    public function test_ubah_jadwal_mendadak(): void
    {
        $u = $this->siapJadwal('G1A022001');
        $h = $this->hariPertama();
        $ruang = $this->jadwal()->ruang();
        $this->jadwal()->tempatkan($u, $h->setTime(8, 0), $ruang[0]);
        $this->jadwal()->terbitkan([$u->id], $this->staf);
        $mhs = $u->skripsi->mahasiswa->user;

        // Tetap jalan: satu dosen berhalangan masih kuorum; dua tidak.
        $l = $this->jadwal();
        $l->ubah($u->fresh(), 'tetap', ['berhalangan' => [$this->anggota->id]], 'Dinas luar kota', $this->staf);
        $this->assertTrue($mhs->notifications()->get()->contains(fn ($n) => str_contains($n->data['pesan'], 'Dinas luar kota')));
        try {
            $l->ubah($u->fresh(), 'tetap', ['berhalangan' => [$this->anggota->id, $this->ketua->id]], 'Dua dosen sakit', $this->staf);
            $this->fail('Kuorum seharusnya ditolak.');
        } catch (ValidationException) {
            $this->addToAssertionCount(1);
        }

        // Hibrid dengan tautan.
        $l->ubah($u->fresh(), 'daring', ['mode' => 'hibrid', 'tautan' => 'https://meet.example.com/abc'], 'Satu penguji di luar kota', $this->staf);
        $this->assertSame('hibrid', $u->fresh()->mode);

        // Pindah lewat panel (alternatif pertama).
        $this->actingAs($this->staf);
        $alt = $l->alternatif($u->fresh(), 3);
        $this->assertNotEmpty($alt);
        Livewire::test(Penjadwalan::class, ['periode' => $this->periode->id])
            ->call('bukaUbah', $u->id)
            ->call('pakaiAlternatif', $alt[0]['mulai']->toDateTimeString(), $alt[0]['ruang'])
            ->set('alasan', 'Ruang dipakai rapat fakultas')
            ->set('paksa', true)
            ->call('simpanUbah')->assertHasNoErrors();
        $this->assertSame($alt[0]['mulai']->format('Y-m-d H:i'), $u->fresh()->jadwal_mulai->format('Y-m-d H:i'));
        $this->assertNotNull($u->fresh()->diubah_at);

        // Mahasiswa melihat label perubahan.
        $this->actingAs($mhs);
        Livewire::test(MhsUjian::class)->assertSee('Jadwal diubah')->assertSee('Hubungi Staf Prodi');

        // Tunda → kembali ke kartu siap dijadwalkan.
        $l->ubah($u->fresh(), 'tunda', [], 'Mahasiswa sakit', $this->staf);
        $this->assertSame(StatusUjian::PengujiDitetapkan, $u->fresh()->status);
        $this->assertNull($u->fresh()->jadwal_mulai);
        $this->assertTrue($l->siap($this->periode)->contains('id', $u->id));

        // Rekap laporan.
        $rekap = app(LaporanProdi::class)->perubahanJadwal(now()->year);
        $this->assertSame(4, $rekap['daftar']->count());
        $this->assertSame(1, $rekap['per_tindakan']['tunda']);
        $this->assertSame(1, $rekap['per_dosen'][$this->anggota->nama_lengkap]);
    }

    public function test_pemberitahuan_kesediaan_sekali_dan_lencana_konfirmasi(): void
    {
        $this->siapJadwal('G1A022001');
        $l = $this->jadwal();

        // Selama pendaftaran masih dibuka belum ada yang dikabari.
        $this->assertSame(0, $l->kabariKesediaan());

        $this->travelTo($this->periode->akhirDaftar()->addDay()->setTime(7, 10));
        $this->assertSame($this->periode->id, $l->periodeAktif()?->id);
        $this->assertSame(4, $l->kabariKesediaan());
        $this->assertSame(0, app(LayananJadwal::class)->kabariKesediaan()); // sekali saja
        $this->assertTrue($l->perluKonfirmasi($this->anggota));

        $this->actingAs($this->anggota->user);
        Livewire::test(DosenKesediaan::class)->call('konfirmasi');
        $this->assertFalse(app(LayananJadwal::class)->perluKonfirmasi($this->anggota));

        // Pengingat hanya untuk yang belum konfirmasi.
        $this->travelTo(now()->addDays(7));
        $this->assertSame(3, app(LayananJadwal::class)->kabariKesediaan());
        $this->assertSame(0, app(LayananJadwal::class)->kabariKesediaan());

        // Ubah kesediaan setelah konfirmasi → staf dikabari.
        $sebelum = $this->staf->notifications()->count();
        Livewire::test(DosenKesediaan::class)->call('alihkan', $l->hari($this->periode)->last()->toDateString(), '10:00');
        $this->assertSame($sebelum + 1, $this->staf->notifications()->count());
    }
}
