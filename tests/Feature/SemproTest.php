<?php

namespace Tests\Feature;

use App\Enums\HasilUjian;
use App\Enums\JenisUjian;
use App\Enums\Peran;
use App\Enums\StatusUjian;
use App\Enums\TahapSkripsi;
use App\Livewire\Dosen\Ujian as DosenUjian;
use App\Livewire\Koordinator\Penguji as KoordPenguji;
use App\Livewire\Mahasiswa\Ujian as MhsUjian;
use App\Livewire\Staf\HariH;
use App\Livewire\Staf\Ujian as StafUjian;
use App\Models\Dosen;
use App\Models\DosenTidakTersedia;
use App\Models\KomprePendaftaran;
use App\Models\Mahasiswa;
use App\Models\Periode;
use App\Models\Persyaratan;
use App\Models\Skripsi;
use App\Models\Ujian;
use App\Models\User;
use App\Services\LayananUjian;
use App\Support\KoordinatorProdi;
use Database\Seeders\PeranIzinSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class SemproTest extends TestCase
{
    use RefreshDatabase;

    protected Skripsi $s;

    protected Dosen $pu;

    protected Dosen $pp;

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
        $this->pu = $this->dosen();
        $this->pp = $this->dosen();
        $this->s = $this->skripsi('G1A022001');

        $this->travelTo(now()->startOfMonth()->addMonth()->addDays(2));
        $this->periode = Periode::untuk('ujian', now()->year, now()->month);
        $this->travelTo($this->periode->buka->setTime(9, 0));
    }

    protected function akun(Peran ...$peran): User
    {
        return tap(User::factory()->create())->syncRoles(array_map(fn ($p) => $p->value, $peran));
    }

    protected function dosen(string $jabatan = 'lektor', bool $homebase = true): Dosen
    {
        $u = $this->akun(Peran::Dosen);

        return Dosen::query()->create(['user_id' => $u->id, 'nama' => 'D'.$u->id, 'nip' => 'N'.$u->id, 'homebase' => $homebase, 'jabatan' => $jabatan])->fresh();
    }

    protected function skripsi(string $nim, int $sks = 135): Skripsi
    {
        $u = $this->akun(Peran::Mahasiswa);
        $m = Mahasiswa::query()->create(['user_id' => $u->id, 'nim' => $nim, 'nama' => 'Mhs '.$nim, 'angkatan' => 2022, 'sks_lulus' => $sks, 'status' => 'aktif']);
        $pk = Periode::untuk('kompre', 2026, 6);
        KomprePendaftaran::query()->create(['mahasiswa_id' => $m->id, 'periode_id' => $pk->id, 'kbk' => 'RPL', 'tema' => 'x', 'status' => 'lulus']);
        $s = Skripsi::query()->create(['mahasiswa_id' => $m->id, 'judul' => 'Judul '.$nim, 'kbk' => 'Rekayasa Perangkat Lunak', 'jalur' => 'reguler', 'tahap' => 'proposal', 'aktif' => true]);
        $s->pembimbing()->create(['dosen_id' => $this->pu->id, 'peran' => 'pu']);
        $s->pembimbing()->create(['dosen_id' => $this->pp->id, 'peran' => 'pp']);
        $s->permohonanAcc()->create(['kode' => (string) Str::uuid(), 'jenis' => 'acc_proposal', 'status' => 'disetujui', 'selesai_at' => now()]);

        return $s;
    }

    /** @return array<int, UploadedFile> semua syarat wajib Sempro reguler */
    protected function berkasLengkap(): array
    {
        return app(LayananUjian::class)->syarat(JenisUjian::Sempro, $this->s->jalur)
            ->mapWithKeys(fn (Persyaratan $p) => [$p->id => UploadedFile::fake()->create('f.'.$p->ekstensi()[0], 20)])->all();
    }

    protected function daftarValid(?Skripsi $s = null): Ujian
    {
        $s ??= $this->s;
        $l = app(LayananUjian::class);
        $u = $l->daftar($s, JenisUjian::Sempro, $this->periode, $this->berkasLengkap());
        foreach ($u->berkas as $b) {
            $l->periksaBerkas($b, 'valid', null, $this->staf);
        }
        $l->selesaiVerifikasi($u->fresh(), $this->staf);

        return $u->fresh();
    }

    public function test_alur_lengkap_sempro_sampai_tahap_penelitian(): void
    {
        // Mahasiswa mendaftar lewat halaman (syarat otomatis terpenuhi).
        $this->actingAs($this->s->mahasiswa->user);
        $lc = Livewire::test(MhsUjian::class)->call('buka')->assertSet('form', true);
        $berkas = $this->berkasLengkap();
        array_pop($berkas); // satu syarat wajib belum diunggah
        foreach ($berkas as $id => $f) {
            $lc->set("berkas.$id", $f);
        }
        $lc->call('kirim')->assertHasErrors();
        $this->assertSame(0, Ujian::count());

        $u = $this->daftarValid();
        $this->assertSame(StatusUjian::Terverifikasi, $u->status);
        $this->assertSame(TahapSkripsi::Sempro, $this->s->fresh()->tahap);
        $this->assertSame(2, $u->dosen()->count());
        $this->assertTrue($this->koord->notifications()->exists());

        // Koordinator: ketua tidak boleh PU/AA tanpa S3; anggota boleh dari luar homebase.
        $aa = $this->dosen('aa');
        $ketua = $this->dosen();
        $luar = $this->dosen('aa', false);
        $this->actingAs($this->koord);
        Livewire::test(KoordPenguji::class)->call('pilih', $u->id)->set('ketuaId', $this->pu->id)->set('anggotaId', $luar->id)->call('simpan')->assertHasErrors('ketuaId');
        Livewire::test(KoordPenguji::class)->call('pilih', $u->id)->set('ketuaId', $aa->id)->set('anggotaId', $luar->id)->call('simpan')->assertHasErrors('ketuaId');
        Livewire::test(KoordPenguji::class)->call('pilih', $u->id)->set('ketuaId', $ketua->id)->set('anggotaId', $luar->id)->call('simpan')->assertHasNoErrors();
        $u->refresh();
        $this->assertSame(StatusUjian::PengujiDitetapkan, $u->status);
        $this->assertTrue($luar->user->notifications()->exists());

        // Staf menjadwalkan setelah periode tutup.
        $this->travelTo($this->periode->tutup->addDays(5)->setTime(8, 0));
        $hari = now()->addDays(7)->next('Wednesday')->setTime(9, 0);
        $this->actingAs($this->staf);
        Livewire::test(StafUjian::class)->call('pilih', 'jadwal', $u->id)->set('jadwal', $hari->format('Y-m-d\TH:i'))->set('ruang', 'Gudang')->call('simpanJadwal')->assertHasErrors('ruang');
        Livewire::test(StafUjian::class)->call('pilih', 'jadwal', $u->id)->set('jadwal', $hari->format('Y-m-d\TH:i'))->set('ruang', 'Ruang Seminar Informatika')->call('simpanJadwal')->assertHasNoErrors();
        $u->refresh();
        $this->assertSame(StatusUjian::Dijadwalkan, $u->status);
        $this->assertSame('Ruang Seminar Informatika', $u->ruang);

        // Dosen mengonfirmasi naskah fisik.
        $this->actingAs($ketua->user);
        $udKetua = $u->dosen()->where('peran', 'ketua')->first();
        Livewire::test(DosenUjian::class)->call('naskah', $udKetua->id);
        $this->assertNotNull($udKetua->fresh()->naskah_diterima_at);

        // Hari-H: kehadiran belum bisa sebelum harinya.
        $this->actingAs($this->staf);
        $hadir = $u->dosen()->pluck('id')->mapWithKeys(fn ($id) => [$id => 'luring'])->all();
        Livewire::test(HariH::class, ['ujian' => $u])->set('hadir', $hadir)->call('simpanKehadiran')->assertHasErrors('kehadiran');

        $this->travelTo($hari->setTime(9, 30));
        $udPp = $u->dosen()->where('peran', 'pp')->first();
        $hadir[$udPp->id] = 'daring';
        Livewire::test(HariH::class, ['ujian' => $u])->set('hadir', $hadir)->call('simpanKehadiran')->assertHasNoErrors();
        $this->assertSame(StatusUjian::Berlangsung, $u->fresh()->status);

        // Audiens: penyaji ditolak, mahasiswa lain tercatat.
        $aud = $this->skripsi('G1A023009')->mahasiswa;
        Livewire::test(HariH::class, ['ujian' => $u])->set('nim', $this->s->mahasiswa->nim)->call('tambah')->assertHasErrors('nim')
            ->set('nim', $aud->nim)->call('tambah')->assertHasNoErrors();
        $this->assertSame(1, app(LayananUjian::class)->komposisiAudiens($u)['belum_sempro']);

        // Cetak berita acara kosong + lembar penilaian (staf).
        $this->actingAs($this->staf)->get(route('ujian.ba-kosong', $u))->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->actingAs($ketua->user)->get(route('ujian.ba-kosong', $u))->assertForbidden();

        // Penilaian: semua nilai diisi staf; dosen tidak bisa mengisi/mengunci sendiri.
        $skor = ['sistematika' => 80, 'materi' => 80, 'metodologi' => 80, 'penyampaian' => 80, 'menjawab' => 80, 'etika' => 80];
        Livewire::test(DosenUjian::class)->call('simpanNilai')->assertForbidden();
        Livewire::test(DosenUjian::class)->call('kunci')->assertForbidden();

        $this->actingAs($this->staf);
        $hari_h = fn () => Livewire::test(HariH::class, ['ujian' => $u->fresh()]);
        $hari_h()->call('bukaAtasNama', 'nilai', $udKetua->id)->set('skor', $skor)->call('simpanNilaiAtasNama')->assertHasNoErrors();
        $this->assertEquals(80, $udKetua->fresh()->nilai);
        $this->assertSame($this->staf->id, $udKetua->fresh()->dinilai_oleh);
        $hari_h()->set('hasil', 'minor')->set('ba', UploadedFile::fake()->create('ba.pdf', 40, 'application/pdf'))->call('kunciHasil')->assertHasErrors('hasil');

        foreach ($u->dosen()->where('peran', '!=', 'ketua')->get() as $i => $ud) {
            $hari_h()->call('bukaAtasNama', 'nilai', $ud->id)->set('skor', array_map(fn ($v) => $v - $i * 2, $skor))->call('simpanNilaiAtasNama')->assertHasNoErrors();
        }
        // Scan BA wajib.
        $hari_h()->set('hasil', 'minor')->call('kunciHasil')->assertHasErrors('ba');
        $hari_h()->set('hasil', 'minor')->set('catatanHasil', 'Perbaiki bab 3')
            ->set('ba', UploadedFile::fake()->create('ba.pdf', 40, 'application/pdf'))->call('kunciHasil')->assertHasNoErrors();
        $u->refresh();
        $this->assertSame(StatusUjian::Selesai, $u->status);
        $this->assertSame(HasilUjian::Minor, $u->hasil);
        $this->assertNotNull($u->ba_scan_id);
        $this->assertSame($this->staf->id, $u->dikunci_oleh);
        $this->assertEquals(78.5, (float) $u->nilai); // (80 + 80 + 78 + 76) / 4
        $this->assertSame(today()->addDays(30)->toDateString(), $u->batas_revisi->toDateString());

        // Berita acara PDF + verifikasi publik.
        $this->actingAs($this->s->mahasiswa->user);
        $this->get(route('ujian.berita-acara', $u))->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->actingAs($aud->user)->get(route('ujian.berita-acara', $u))->assertForbidden();
        $this->get(route('verifikasi', $u->kode))->assertOk()->assertSee('Seminar Proposal')->assertSee('Minor Correction');

        // Revisi hanya ke PU & PP: PU minta perbaikan, PP setuju; penguji tidak ikut memeriksa.
        $this->actingAs($this->s->mahasiswa->user);
        Livewire::test(MhsUjian::class)->set('revisiFile', UploadedFile::fake()->create('rev.pdf', 30, 'application/pdf'))->call('kirimRevisi')->assertHasNoErrors();
        $this->assertSame(['anggota' => null, 'ketua' => null, 'pp' => 'menunggu', 'pu' => 'menunggu'], $u->dosen()->pluck('revisi_status', 'peran')->sortKeys()->all());
        $this->actingAs($this->pu->user);
        $udPu = $u->dosen()->where('peran', 'pu')->first();
        Livewire::test(DosenUjian::class)->call('buka', 'revisi', $udPu->id)->call('putuskanRevisi', false)->assertHasErrors('catatan')
            ->set('catatan', 'Tabel 3.1')->call('putuskanRevisi', false)->assertHasNoErrors();
        $this->actingAs($this->pp->user);
        Livewire::test(DosenUjian::class)->call('buka', 'revisi', $udPp->id)->call('putuskanRevisi', true);
        $this->assertSame(StatusUjian::Selesai, $u->fresh()->status);

        $this->actingAs($this->s->mahasiswa->user);
        Livewire::test(MhsUjian::class)->set('revisiFile', UploadedFile::fake()->create('rev2.pdf', 30, 'application/pdf'))->call('kirimRevisi');
        $this->assertSame(['anggota' => null, 'ketua' => null, 'pp' => 'setuju', 'pu' => 'menunggu'], $u->dosen()->pluck('revisi_status', 'peran')->sortKeys()->all());
        $this->actingAs($this->pu->user);
        Livewire::test(DosenUjian::class)->call('buka', 'revisi', $udPu->id)->call('putuskanRevisi', true);

        $this->assertSame(StatusUjian::RevisiDisetujui, $u->fresh()->status);
        $this->assertSame(TahapSkripsi::Penelitian, $this->s->fresh()->tahap);
        $this->assertSame(['Anda sudah melaksanakan Seminar Proposal.'], app(LayananUjian::class)->hambatanSempro($this->s->mahasiswa->fresh(), $this->periode));
    }

    public function test_berkas_ditolak_perbaikan_lalu_gugur_saat_periode_tutup(): void
    {
        $l = app(LayananUjian::class);
        $u = $l->daftar($this->s, JenisUjian::Sempro, $this->periode, $this->berkasLengkap());
        $b = $u->berkas()->first();

        $this->actingAs($this->staf);
        $lc = Livewire::test(StafUjian::class)->call('pilih', 'periksa', $u->id);
        $lc->call('tandai', $b->id, 'ditolak')->assertHasErrors("catatan.{$b->id}");
        $lc->set("catatan.{$b->id}", 'Belum ditandatangani')->call('tandai', $b->id, 'ditolak')->assertHasNoErrors();
        $lc->call('selesai')->assertHasErrors('verifikasi'); // yang lain belum diperiksa
        foreach ($u->berkas()->whereKeyNot($b->id)->get() as $x) {
            $lc->call('tandai', $x->id, 'valid');
        }
        $lc->call('selesai');
        $this->assertSame(StatusUjian::Perbaikan, $u->fresh()->status);
        $this->assertStringContainsString('Belum ditandatangani', $this->s->mahasiswa->user->notifications()->latest()->first()->data['pesan']);

        // Kirim ulang tanpa mengganti berkas yang ditolak → ditolak.
        $this->expectsValidation(fn () => $l->daftar($this->s, JenisUjian::Sempro, $this->periode, []));

        $this->assertSame(1, $l->gugurkan($this->periode->tutup->addDay()));
        $this->assertSame(StatusUjian::Gugur, $u->fresh()->status);
    }

    protected function expectsValidation(\Closure $fn): void
    {
        try {
            $fn();
            $this->fail('ValidationException diharapkan.');
        } catch (ValidationException) {
            $this->addToAssertionCount(1);
        }
    }

    public function test_jadwal_bentrok_ditolak_dan_peringatan_ketersediaan(): void
    {
        $l = app(LayananUjian::class);
        $ketua = $this->dosen();
        $anggota = $this->dosen();
        $u1 = $this->daftarValid();
        $u2 = $this->daftarValid($this->skripsi('G1A022002'));
        foreach ([$u1, $u2] as $u) {
            $l->tetapkanPenguji($u->fresh(), $ketua, $anggota, $this->koord);
        }
        $waktu = now()->addDays(14)->next('Tuesday')->setTime(9, 0);
        $l->jadwalkan($u1->fresh(), $waktu, 'Ruang A', null);

        // Dosen yang sama (PU, PP, penguji) di jam yang sama → bentrok.
        $cek = $l->cekJadwal($u2->fresh(), $waktu->addMinutes(30), 'Ruang B');
        $this->assertNotEmpty($cek['bentrok']);
        $this->expectsValidation(fn () => $l->jadwalkan($u2->fresh(), $waktu->addMinutes(30), 'Ruang B', null));

        // Dosen menandai tidak tersedia → peringatan, bisa dipaksa.
        $siang = $waktu->setTime(13, 0);
        DosenTidakTersedia::query()->create(['dosen_id' => $anggota->id, 'tanggal' => $siang->toDateString(), 'sesi' => 'siang']);
        $this->expectsValidation(fn () => $l->jadwalkan($u2->fresh(), $siang, 'Ruang B', null));
        $l->jadwalkan($u2->fresh(), $siang, 'Ruang B', null, abaikanPeringatan: true);
        $this->assertSame(StatusUjian::Dijadwalkan, $u2->fresh()->status);
    }

    public function test_batal_kuorum_daftar_ulang_memakai_berkas_dan_penguji_lama(): void
    {
        $l = app(LayananUjian::class);
        $ketua = $this->dosen();
        $anggota = $this->dosen();
        $u = $this->daftarValid();
        $l->tetapkanPenguji($u->fresh(), $ketua, $anggota, $this->koord);
        $hari = $this->periode->tutup->addDays(7)->setTime(10, 0);
        $l->jadwalkan($u->fresh(), $hari, 'Ruang A', null, true);
        $this->travelTo($hari);

        $u = $u->fresh()->load('dosen');
        $kehadiran = $u->dosen->mapWithKeys(fn ($d) => [$d->id => in_array($d->peran, ['pu', 'pp'], true) ? 'luring' : 'tidak'])->all();
        $l->catatKehadiran($u, $kehadiran);
        $this->assertSame(StatusUjian::BatalKuorum, $u->fresh()->status);

        // Bulan berikutnya: daftar tanpa unggah ulang → langsung siap dijadwalkan.
        $this->travelTo($this->periode->buka->addMonth()->startOfMonth()->addDays(2));
        $p2 = Periode::untuk('ujian', now()->year, now()->month);
        $this->travelTo($p2->buka->setTime(9, 0));
        $baru = $l->daftar($this->s->fresh(), JenisUjian::Sempro, $p2, []);
        $this->assertSame(StatusUjian::PengujiDitetapkan, $baru->status);
        $this->assertSame($ketua->id, $baru->dosen()->where('peran', 'ketua')->value('dosen_id'));
        $this->assertSame(1, $baru->percobaan_ke);
    }

    public function test_halaman_dan_hak_akses(): void
    {
        $u = $this->daftarValid();
        $this->actingAs($this->s->mahasiswa->user)->get('/mahasiswa/seminar')->assertOk()->assertSee('Seminar Proposal');
        $this->actingAs($this->pu->user)->get('/dosen/ujian')->assertOk();
        $this->actingAs($this->koord)->get('/koordinator/penguji')->assertOk()->assertSee($this->s->mahasiswa->nama);
        $this->actingAs($this->staf)->get('/kelola/seminar?periode=0')->assertOk()->assertSee($this->s->mahasiswa->nama);
        $this->actingAs($this->staf)->get('/pengaturan/syarat')->assertOk()->assertSee('KRS terakhir');
        $this->actingAs($this->s->mahasiswa->user)->get('/kelola/seminar')->assertForbidden();
        $this->actingAs($this->pu->user)->get('/koordinator/penguji')->assertForbidden();

        // Berkas syarat bisa dibuka staf & pembimbing, tidak oleh mahasiswa lain.
        $berkas = $u->berkas()->first()->berkas;
        $this->actingAs($this->staf)->get(route('berkas.show', $berkas))->assertOk();
        $this->actingAs($this->pu->user)->get(route('berkas.show', $berkas))->assertOk();
        $lain = $this->skripsi('G1A022099')->mahasiswa->user;
        $this->actingAs($lain)->get(route('berkas.show', $berkas))->assertForbidden();
    }

    public function test_penanda_tangan_ba_dari_akun_koordinator_prodi(): void
    {
        $kp = $this->dosen();
        $kp->update(['nip' => '198001012005011001']);
        User::role(Peran::KoordinatorProdi->value)->update(['is_active' => false]);
        $this->assertNull(KoordinatorProdi::penandaTangan());
        $kp->user->assignRole(Peran::KoordinatorProdi->value);
        $this->assertSame(['nama' => $kp->nama_lengkap, 'nip' => '198001012005011001'], KoordinatorProdi::penandaTangan());
        $this->actingAs($this->akun(Peran::Admin))->get(route('pengaturan.umum'))->assertOk()->assertSee('198001012005011001');
    }
}
