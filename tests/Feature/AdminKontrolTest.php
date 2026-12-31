<?php

namespace Tests\Feature;

use App\Enums\Peran;
use App\Enums\StatusUjian;
use App\Enums\TahapSkripsi;
use App\Livewire\Admin\Koreksi;
use App\Models\LogSistem;
use App\Models\Ujian;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Feature\Concerns\AlurSkripsi;
use Tests\TestCase;

/** Admin: masuk sebagai pengguna lain, koreksi data, dan semuanya tercatat di log. */
class AdminKontrolTest extends TestCase
{
    use AlurSkripsi, RefreshDatabase;

    public function test_admin_masuk_sebagai_pengguna_lalu_kembali(): void
    {
        $admin = $this->akun(Peran::Admin);
        $mhs = $this->s->mahasiswa->user;
        $mhs->update(['must_change_password' => true]);

        // Bukan admin tidak bisa.
        $this->actingAs($this->staf)->post(route('masuk-sebagai', $mhs))->assertForbidden();

        $this->actingAs($admin)->post(route('masuk-sebagai', $mhs))->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($mhs);
        // Sandi awal tidak memaksa admin mengganti sandi mahasiswa.
        $this->get(route('dashboard'))->assertOk()->assertSee('Admin sedang masuk sebagai');
        $this->get(route('mahasiswa.skripsi'))->assertOk();
        // Tidak bisa berantai masuk sebagai orang lain.
        $this->post(route('masuk-sebagai', $this->staf))->assertForbidden();

        $this->post(route('masuk-sebagai.kembali'))->assertRedirect(route('akun.index'));
        $this->assertAuthenticatedAs($admin);
        $this->assertSame(['masuk_sebagai', 'kembali'], LogSistem::query()->where('modul', 'admin')->orderBy('id')->pluck('aksi')->all());
        $this->assertSame($admin->id, LogSistem::query()->where('modul', 'admin')->first()->user_id);

        // Admin lain tidak bisa dimasuki.
        $this->post(route('masuk-sebagai', $this->akun(Peran::Admin)))->assertForbidden();
    }

    public function test_koreksi_data_wajib_alasan_dan_tercatat(): void
    {
        $admin = $this->akun(Peran::Admin);
        $this->actingAs($this->staf)->get(route('admin.koreksi'))->assertForbidden();
        $this->actingAs($admin)->get(route('admin.koreksi'))->assertOk();
        $this->get(route('admin.log-sistem'))->assertOk();

        $s = $this->s;
        $c = Livewire::test(Koreksi::class)->call('pilih', $s->mahasiswa_id)->assertSee($s->judul)
            ->call('ubah', 'skripsi', $s->id)->set('isian.tahap', TahapSkripsi::Penelitian->value)
            ->call('simpan')->assertHasErrors('alasan')
            ->set('alasan', 'Salah input tahap, sudah Sempro di kertas')->call('simpan')->assertHasNoErrors();
        $this->assertSame(TahapSkripsi::Penelitian, $s->fresh()->tahap);
        $log = LogSistem::query()->where('modul', 'admin')->latest('id')->first();
        $this->assertSame('koreksi_skripsi', $log->aksi);
        $this->assertSame(['tahap' => 'penelitian'], $log->sesudah);

        // Tanpa perubahan ditolak.
        $c->call('ubah', 'skripsi', $s->id)->set('alasan', 'Coba simpan tanpa perubahan')->call('simpan')->assertHasErrors('alasan');

        // Koreksi status ujian (mis. batalkan gugur).
        $u = Ujian::query()->create(['skripsi_id' => $s->id, 'jenis' => 'sempro', 'jalur' => $s->jalur, 'periode_id' => $this->keBulan(1)->id,
            'percobaan_ke' => 1, 'status' => StatusUjian::Gugur, 'judul' => $s->judul, 'sks_saat_daftar' => 140]);
        $c->call('ubah', 'ujian', $u->id)->set('isian.status', StatusUjian::Diajukan->value)
            ->set('alasan', 'Gugur karena kesalahan sistem')->call('simpan')->assertHasNoErrors();
        $this->assertSame(StatusUjian::Diajukan, $u->fresh()->status);
        $this->actingAs($admin)->get(route('admin.log-sistem'))->assertSee('Gugur karena kesalahan sistem');
    }
}
