<?php

namespace Tests\Feature;

use App\Enums\Peran;
use App\Livewire\Dosen\Direktori;
use App\Livewire\Dosen\JadwalKontak;
use App\Livewire\Dosen\Profil;
use App\Livewire\Mahasiswa\DosenSaya;
use App\Models\Dosen;
use App\Models\Mahasiswa;
use App\Models\PengumumanDosen;
use App\Notifications\Pemberitahuan;
use App\Services\LayananKontakDosen;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\Feature\Concerns\AlurSkripsi;
use Tests\TestCase;

/** Jadwal bimbingan, kontak (Email/WA), tidak tersedia, dan pengumuman dosen untuk mahasiswa bimbingan. */
class JadwalKontakDosenTest extends TestCase
{
    use AlurSkripsi, RefreshDatabase;

    protected function setUp(): void
    {
        $this->siapkan();
    }

    public function test_jadwal_kontak_dan_visibilitas(): void
    {
        $s = $this->skripsi('G1A022401');
        $bimbingan = $s->mahasiswa;
        $wali = Mahasiswa::query()->create(['user_id' => $this->akun(Peran::Mahasiswa)->id, 'nim' => 'G1A022402', 'nama' => 'Mhs Wali', 'angkatan' => 2022, 'status' => 'aktif', 'dosen_pa_id' => $this->pu->id]);
        $lain = Mahasiswa::query()->create(['user_id' => $this->akun(Peran::Mahasiswa)->id, 'nim' => 'G1A022403', 'nama' => 'Mhs Lain', 'angkatan' => 2022, 'status' => 'aktif']);
        $this->pu->update(['email' => 'pu@contoh.ac.id']);

        Livewire::actingAs($this->pu->user)->test(JadwalKontak::class)
            ->set('kontak.kontak_wa', true)->set('kontak.wa', '')->call('simpanKontak')->assertHasErrors('kontak.wa')
            ->set('kontak.wa', '0812 3456 7890')->set('kontak.kontak_jam', 'Hari kerja 08.00–16.00')->call('simpanKontak')->assertHasNoErrors()
            ->call('jadwalBaru')->set('jadwal.hari', 2)->set('jadwal.mulai', '10:00')->set('jadwal.selesai', '09:00')->call('jadwalSimpan')->assertHasErrors('jadwal.selesai')
            ->set('jadwal.selesai', '12:00')->set('jadwal.tempat', 'Ruang dosen')->call('jadwalSimpan')->assertHasNoErrors()
            ->set('cuti.cuti_dari', today()->toDateString())->set('cuti.cuti_sampai', today()->addDays(5)->toDateString())->set('cuti.cuti_ket', 'Dinas')->call('simpanCuti')->assertHasNoErrors();

        $d = $this->pu->fresh();
        $this->assertTrue($d->sedangCuti());
        $tautan = app(LayananKontakDosen::class)->tautan($d, $bimbingan);
        $this->assertStringStartsWith('https://wa.me/6281234567890?text=', $tautan['wa']);
        $this->assertStringContainsString('G1A022401', urldecode($tautan['wa']));
        $this->assertStringStartsWith('mailto:pu@contoh.ac.id?subject=', $tautan['email']);

        // Mahasiswa bimbingan (PU) & wali (PA) melihat; mahasiswa lain tidak.
        Livewire::actingAs($bimbingan->user)->test(DosenSaya::class)->assertSee('Selasa')->assertSee('10:00–12:00')->assertSee('Tidak tersedia sampai')->assertSee('WhatsApp');
        Livewire::actingAs($wali->user)->test(Profil::class, ['dosen' => $d])->assertSee('Dosen PA');
        Livewire::actingAs($lain->user)->test(Profil::class, ['dosen' => $d])->assertForbidden();
        Livewire::actingAs($lain->user)->test(Direktori::class)->assertForbidden();
        // Dosen lain & staf melihat nomornya.
        Livewire::actingAs($this->pp->user)->test(Direktori::class)->assertSee('0812 3456 7890');
        Livewire::actingAs($this->staf)->test(Profil::class, ['dosen' => $d])->assertSee('0812 3456 7890');
        // Staf mengisikan untuk dosen; dosen lain tidak boleh mengubah.
        Livewire::actingAs($this->staf)->test(JadwalKontak::class, ['dosen' => $this->pp])->assertOk();
        Livewire::actingAs($this->pu->user)->test(JadwalKontak::class, ['dosen' => $this->pp])->assertForbidden();
    }

    public function test_koordinator_skripsi_dan_prodi_tampil_untuk_semua_mahasiswa(): void
    {
        $lain = Mahasiswa::query()->create(['user_id' => $this->akun(Peran::Mahasiswa)->id, 'nim' => 'G1A022421', 'nama' => 'Mhs Lain', 'angkatan' => 2022, 'status' => 'aktif']);
        $koord = $this->koord->dosen ?? Dosen::query()->create(['user_id' => $this->koord->id, 'nama' => 'Koord', 'nip' => 'K1', 'homebase' => true]);
        $koord->jadwalBimbingan()->create(['hari' => 3, 'mulai' => '13:00', 'selesai' => '15:00', 'tempat' => 'Ruang Prodi']);
        $this->kaprodi->assignRole(Peran::Dosen->value);
        $kp = Dosen::query()->create(['user_id' => $this->kaprodi->id, 'nama' => 'Kaprodi', 'nip' => 'KP1', 'homebase' => true]);

        Livewire::actingAs($lain->user)->test(DosenSaya::class)->assertSee('Koordinator Skripsi')->assertSee('13:00–15:00')->assertSee('Koordinator Prodi');
        Livewire::actingAs($lain->user)->test(Profil::class, ['dosen' => $kp])->assertOk();
        // Dosen biasa tetap tertutup untuk mahasiswa yang bukan bimbingannya.
        Livewire::actingAs($lain->user)->test(Profil::class, ['dosen' => $this->pp])->assertForbidden();
    }

    public function test_templat_pesan_wa_dan_email(): void
    {
        $isi = ['dosen' => 'Dr. A', 'nama' => 'Budi', 'npm' => 'G1A1', 'judul' => '', 'peran' => 'Dosen PA'];
        $this->assertSame('Halo Dr. A, saya Budi (G1A1).', LayananKontakDosen::isiTemplat('Halo {dosen}, saya {nama} ({npm})[, judul "{judul}"].', $isi));
        $this->assertSame('Halo, judul "X".', LayananKontakDosen::isiTemplat('Halo[, judul "{judul}"].', ['judul' => 'X'] + $isi));
        $this->assertSame('[Bimbingan] G1A1 - Budi', LayananKontakDosen::isiTemplat('[Bimbingan] {npm} - {nama}', $isi));

        $s = $this->skripsi('G1A022431');
        $this->pu->update(['email' => 'pu@contoh.ac.id']);
        Livewire::actingAs($this->pu->user)->test(JadwalKontak::class)
            ->set('kontak.kontak_wa', true)->set('kontak.wa', '081234567890')
            ->set('kontak.templat_wa', 'Permisi {dosen}, saya {nama} ({peran}).')->set('kontak.templat_email', 'Konsultasi {npm}')
            ->assertSee('saya Nama Mahasiswa (Pembimbing Utama)')->call('simpanKontak')->assertHasNoErrors();
        $t = app(LayananKontakDosen::class)->tautan($this->pu->fresh(), $s->mahasiswa);
        $this->assertStringContainsString(rawurlencode('saya Mhs G1A022431 (Pembimbing Utama).'), $t['wa']);
        $this->assertStringEndsWith(rawurlencode('Konsultasi G1A022431'), $t['email']);

        // Dosen lain tanpa templat → bawaan prodi (judul ikut karena PP).
        $this->pp->update(['kontak_wa' => true, 'wa' => '0811', 'kontak_email' => false]);
        $this->assertStringContainsString(rawurlencode('judul "Judul G1A022431"'), app(LayananKontakDosen::class)->tautan($this->pp->fresh(), $s->mahasiswa)['wa']);
    }

    public function test_pengumuman_ke_sasaran(): void
    {
        Notification::fake();
        $s = $this->skripsi('G1A022411');
        $bimbingan = $s->mahasiswa;
        $wali = Mahasiswa::query()->create(['user_id' => $this->akun(Peran::Mahasiswa)->id, 'nim' => 'G1A022412', 'nama' => 'Mhs Wali', 'angkatan' => 2022, 'status' => 'aktif', 'dosen_pa_id' => $this->pu->id]);

        $c = Livewire::actingAs($this->pu->user)->test(JadwalKontak::class);
        $c->call('umumBaru')->set('umum.judul', 'Bimbingan diliburkan')->set('umum.isi', 'Minggu depan bimbingan via daring.')->set('umum.sasaran', 'wali')->call('umumKirim')->assertHasNoErrors();
        $p = PengumumanDosen::query()->latest('id')->first();
        $this->assertSame([$wali->id], $p->penerima()->pluck('mahasiswa.id')->all());
        Notification::assertSentTo($wali->user, Pemberitahuan::class);
        Notification::assertNotSentTo($bimbingan->user, Pemberitahuan::class);

        $c->call('umumBaru')->set('umum.judul', 'Draf bab 3')->set('umum.isi', 'Kirim draf bab 3 paling lambat Jumat.')->set('umum.sasaran', 'pilih')->call('umumKirim')->assertHasErrors('pilih')
            ->set('pilih', [(string) $bimbingan->id])->set('umum.disematkan', true)->call('umumKirim')->assertHasNoErrors();

        Livewire::actingAs($bimbingan->user)->test(DosenSaya::class)->assertSee('Draf bab 3')->assertDontSee('Bimbingan diliburkan');
        $this->actingAs($bimbingan->user)->get(route('dashboard'))->assertSee('Dari pembimbing')->assertSee('Draf bab 3');

        // Lewat masa tayang → tidak tampil.
        PengumumanDosen::query()->update(['tayang_sampai' => today()->subDay()]);
        Livewire::actingAs($bimbingan->user)->test(DosenSaya::class)->assertDontSee('Draf bab 3');
    }
}
