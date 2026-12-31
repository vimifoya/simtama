<?php

namespace Tests\Feature;

use App\Services\AsistenSimtama;
use Database\Seeders\FaqAwalSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\AlurSkripsi;
use Tests\TestCase;

/** Akurasi Asisten SIMTAMA pada set uji kalimat gaya mahasiswa (tests/Fixtures/asisten-uji.php). */
class AsistenUjiTest extends TestCase
{
    use AlurSkripsi, RefreshDatabase;

    /** Akurasi minimal yang harus dipertahankan. */
    public const MINIMAL = 0.9;

    public function test_akurasi_set_uji(): void
    {
        $this->ukur('asisten-uji.php', self::MINIMAL);
    }

    /** Set kedua berisi kalimat yang tidak dipakai untuk menyetel; ambangnya lebih longgar. */
    public function test_akurasi_set_uji_baru(): void
    {
        $this->ukur('asisten-uji-baru.php', 0.8);
    }

    protected function ukur(string $berkas, float $minimal): void
    {
        $a = app(AsistenSimtama::class);
        $mhs = $this->s->mahasiswa->user;
        $uji = require base_path('tests/Fixtures/'.$berkas);
        $benar = 0;
        $gagal = [];
        foreach ($uji as [$kalimat, $harapan]) {
            $user = str_starts_with($kalimat, 'M|') ? $mhs : null;
            $kalimat = preg_replace('/^M\|/', '', $kalimat);
            $j = $a->jawab($kalimat, $user, false);
            $ok = collect(explode('|', $harapan))->contains(fn ($h) => self::cocok($h, $j));
            $ok ? $benar++ : $gagal[] = "{$kalimat} [{$harapan}] → {$j['jenis']}: ".($j['faq'] ?? mb_substr(str_replace("\n", ' ', $j['teks']), 0, 70));
        }
        $akurasi = $benar / count($uji);
        file_put_contents(sys_get_temp_dir().'/'.basename($berkas, '.php').'.txt', sprintf("Akurasi %.1f%% (%d/%d)\n", 100 * $akurasi, $benar, count($uji)).implode("\n", $gagal)."\n");
        $this->assertGreaterThanOrEqual($minimal, $akurasi, implode("\n", $gagal));
    }

    protected static function cocok(string $h, array $j): bool
    {
        [$jenis, $nilai] = explode(':', $h, 2);

        return match ($jenis) {
            'f' => ($j['faq'] ?? null) === FaqAwalSeeder::DATA[(int) $nilai][0],
            'j' => $j['jenis'] === $nilai,
            't' => str_contains($j['teks'], $nilai),
            'x' => ! str_contains($j['teks'], $nilai),
        };
    }
}
