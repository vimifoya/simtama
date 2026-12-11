<?php

namespace Tests\Feature;

use App\Enums\Peran;
use App\Livewire\Pengaturan\Umum;
use App\Models\User;
use App\Support\KopSurat;
use Database\Seeders\PengaturanAwalSeeder;
use Database\Seeders\PeranIzinSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;
use Tests\TestCase;

/** Kop surat resmi seragam untuk semua PDF. */
class KopSuratTest extends TestCase
{
    use RefreshDatabase;

    public function test_kop_sama_dengan_ba_resmi_dan_logo_bisa_diganti(): void
    {
        $this->seed([PeranIzinSeeder::class, PengaturanAwalSeeder::class]);
        $this->assertSame([
            'KEMENTERIAN PENDIDIKAN TINGGI,', 'SAINS, DAN TEKNOLOGI', 'UNIVERSITAS BENGKULU', 'FAKULTAS TEKNIK', 'PROGRAM STUDI S1 INFORMATIKA',
            'Dekanat Teknik Lantai 1 Jl WR Supratman Kandang Limun Bengkulu, Telp (0736) 123456',
        ], array_column(KopSurat::baris(), 0));
        $this->assertStringEndsWith('logo-unib-hd.png', KopSurat::pathLogo());

        foreach (glob(resource_path('views/pdf/*.blade.php')) as $v) {
            $this->assertStringContainsString("@include('pdf.partials.kop')", file_get_contents($v), basename($v));
            $this->assertStringNotContainsString('DejaVu', file_get_contents($v), basename($v));
        }

        $admin = tap(User::factory()->create())->syncRoles([Peran::Admin->value]);
        $this->actingAs($admin)->get(route('pengaturan.kop'))->assertOk()->assertHeader('content-type', 'application/pdf');
        Livewire::actingAs($admin)->test(Umum::class)->set('logoKop', UploadedFile::fake()->image('logo.png', 300, 300))->call('simpanLogo')->assertHasNoErrors();
        $this->assertSame(storage_path('app/kop/logo.png'), KopSurat::pathLogo());
        Livewire::actingAs($admin)->test(Umum::class)->call('hapusLogo');
        $this->assertStringEndsWith('logo-unib-hd.png', KopSurat::pathLogo());
    }
}
