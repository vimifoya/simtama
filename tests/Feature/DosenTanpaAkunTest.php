<?php

namespace Tests\Feature;

use App\Enums\HasilUjian;
use App\Enums\JenisUjian;
use App\Enums\StatusUjian;
use App\Livewire\Staf\HariH;
use App\Models\Dosen;
use App\Models\Ujian;
use App\Models\User;
use App\Notifications\Pemberitahuan;
use App\Services\LayananUjian;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\Feature\Concerns\AlurSkripsi;
use Tests\TestCase;

/** Dosen luar prodi tanpa akun: akun dibuat otomatis saat ditetapkan, dan staf bisa mengisi nilai/revisi atas namanya. */
class DosenTanpaAkunTest extends TestCase
{
    use AlurSkripsi, RefreshDatabase;

    protected function dosenLuar(array $data = []): Dosen
    {
        return Dosen::query()->create($data + ['nama' => 'Dosen Luar', 'homebase' => false, 'instansi' => 'Univ. X', 'jabatan' => 'lektor'])->fresh();
    }

    /** Daftar sampai penguji ditetapkan (anggota = $anggota). */
    protected function sampaiPenguji(Dosen $anggota): Ujian
    {
        $l = app(LayananUjian::class);
        $p = $this->keBulan(0);
        $u = $l->daftar($this->s->fresh(), JenisUjian::Sempro, $p, $this->berkas(JenisUjian::Sempro), []);
        foreach ($u->berkas as $b) {
            $l->periksaBerkas($b, 'valid', null, $this->staf);
        }
        $l->selesaiVerifikasi($u->fresh(), $this->staf);
        $l->tetapkanPenguji($u->fresh(), $this->ketua, $anggota, $this->koord);

        $this->travelTo($p->tutup->addDays(5)->setTime(8, 0));
        $hari = now()->addDays(7)->next('Wednesday')->setTime(9, 0);
        $l->jadwalkan($u->fresh(), $hari, 'Ruang A', null, true);
        $this->travelTo($hari->setTime(9, 30));
        $u = $u->fresh('dosen');
        $l->catatKehadiran($u, $u->dosen->mapWithKeys(fn ($d) => [$d->id => 'luring'])->all());

        return $u->fresh();
    }

    public function test_akun_dibuat_otomatis_saat_ditetapkan_penguji(): void
    {
        Notification::fake();
        $luar = $this->dosenLuar(['nidn' => '0011223344', 'email' => 'luar@contoh.ac.id']);
        $this->sampaiPenguji($luar);

        $luar->refresh();
        $this->assertNotNull($luar->user_id);
        $this->assertSame('0011223344', $luar->user->username);
        $this->assertTrue($luar->user->hasRole('dosen'));
        Notification::assertSentTo($luar->user, Pemberitahuan::class, fn ($n) => str_contains(json_encode($n->toArray($luar->user)), 'Lupa kata sandi'));
    }

    public function test_tanpa_nip_nidn_staf_diberi_tahu(): void
    {
        Notification::fake();
        $luar = $this->dosenLuar();
        $this->sampaiPenguji($luar);

        $this->assertNull($luar->fresh()->user_id);
        Notification::assertSentTo($this->staf, Pemberitahuan::class, fn ($n) => str_contains(json_encode($n->toArray($this->staf)), 'belum punya akun'));
    }

    public function test_staf_isi_nilai_dan_revisi_atas_nama_dosen(): void
    {
        $l = app(LayananUjian::class);
        $luar = $this->dosenLuar();
        $u = $this->sampaiPenguji($luar);
        $this->assertSame(StatusUjian::Berlangsung, $u->status);
        $udLuar = $u->dosen->firstWhere('dosen_id', $luar->id);
        $isi = array_fill_keys(array_column($l->rubrik(JenisUjian::Sempro), 'kode'), 80);

        // Bukti wajib; tanpa bukti nilai tidak tersimpan.
        Livewire::actingAs($this->staf)->test(HariH::class, ['ujian' => $u])
            ->call('bukaAtasNama', 'nilai', $udLuar->id)->set('skor', $isi)
            ->call('simpanNilaiAtasNama')->assertHasErrors('bukti');
        $this->assertNull($udLuar->fresh()->dinilai_at);

        Livewire::actingAs($this->staf)->test(HariH::class, ['ujian' => $u])
            ->call('bukaAtasNama', 'nilai', $udLuar->id)->set('skor', $isi)
            ->set('bukti', UploadedFile::fake()->create('lembar.pdf', 50, 'application/pdf'))
            ->call('simpanNilaiAtasNama')->assertHasNoErrors();
        $udLuar->refresh();
        $this->assertNotNull($udLuar->dinilai_at);
        $this->assertSame($this->staf->id, $udLuar->dinilai_oleh);
        $this->assertNotNull($udLuar->bukti_nilai_id);

        // Dosen lain menilai sendiri; nilai mereka tidak bisa ditimpa staf.
        foreach ($u->fresh()->dosen->where('id', '!=', $udLuar->id) as $d) {
            $l->nilai($d, $isi, null);
            $this->assertFalse($l->bolehNilaiAtasNama($d->fresh()));
        }
        $this->assertSame([], $l->hambatanKunci($u->fresh()));
        $l->kunci($u->fresh(), HasilUjian::Minor, null);
        $l->unggahRevisi($u->fresh(), UploadedFile::fake()->create('rev.pdf', 10, 'application/pdf'), null);
        foreach ($u->fresh()->dosen->where('id', '!=', $udLuar->id) as $d) {
            $l->putuskanRevisi($d, true, null);
        }

        Livewire::actingAs($this->staf)->test(HariH::class, ['ujian' => $u->fresh()])
            ->call('bukaAtasNama', 'revisi', $udLuar->id)
            ->set('bukti', UploadedFile::fake()->create('setuju.pdf', 50, 'application/pdf'))
            ->call('simpanRevisiAtasNama', false)->assertHasErrors('revisiCatatan')
            ->call('simpanRevisiAtasNama', true)->assertHasNoErrors();

        $this->assertSame(StatusUjian::RevisiDisetujui, $u->fresh()->status);
        $this->assertSame($this->staf->id, $udLuar->fresh()->revisi_oleh);
    }

    public function test_lupa_sandi_menghapus_kewajiban_ganti_sandi(): void
    {
        $u = User::factory()->create(['must_change_password' => true]);
        $token = app('auth.password.broker')->createToken($u);
        $this->post('/reset-password', ['token' => $token, 'email' => $u->email, 'password' => 'SandiBaru123!', 'password_confirmation' => 'SandiBaru123!'])
            ->assertSessionHasNoErrors();
        $this->assertFalse($u->fresh()->must_change_password);
    }
}
