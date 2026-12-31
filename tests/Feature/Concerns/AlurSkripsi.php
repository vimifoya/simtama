<?php

namespace Tests\Feature\Concerns;

use App\Enums\HasilUjian;
use App\Enums\JenisUjian;
use App\Enums\Peran;
use App\Models\Dosen;
use App\Models\KomprePendaftaran;
use App\Models\Mahasiswa;
use App\Models\Periode;
use App\Models\PermohonanAcc;
use App\Models\Persyaratan;
use App\Models\Skripsi;
use App\Models\Ujian;
use App\Models\User;
use App\Services\LayananBimbingan;
use App\Services\LayananUjian;
use Carbon\CarbonImmutable;
use Database\Seeders\PengaturanAwalSeeder;
use Database\Seeders\PeranIzinSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/** Pembantu tes alur skripsi: akun, dosen, skripsi siap Sempro, dan menjalankan ujian sampai revisi disetujui. */
trait AlurSkripsi
{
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
        $this->siapkan();
        $this->s = $this->skripsi('G1A022101');
    }

    /** Akun, dosen, dan pengaturan dasar; dipanggil dari setUp kelas tes. */
    protected function siapkan(): void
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
    protected function jalani(JenisUjian $j, int $bulan, int $skor, array $data = [], ?int $skorArtikel = null): Ujian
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
        $isi = array_fill_keys(array_column($l->rubrik($j), 'kode'), $skor)
            + array_fill_keys(array_column($l->rubrikArtikel($u), 'kode'), $skorArtikel ?? $skor);
        foreach ($u->fresh()->dosen as $d) {
            $l->nilai($d, $isi, null);
        }
        $l->kunci($u->fresh(), HasilUjian::Minor, null);
        $l->unggahRevisi($u->fresh(), UploadedFile::fake()->create('rev.pdf', 10, 'application/pdf'), null);
        foreach ($u->fresh()->dosen->whereIn('peran', ['pu', 'pp']) as $d) {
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
}
