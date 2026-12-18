<?php

namespace Database\Seeders;

use App\Models\SkalaNilai;
use Illuminate\Database\Seeder;

class PengaturanAwalSeeder extends Seeder
{
    /** Skala nilai awal. Bisa diubah admin di Pengaturan > Konversi nilai. */
    public function run(): void
    {
        $skala = [
            ['A', 80, 4.00, true],
            ['B+', 75, 3.50, true],
            ['B', 70, 3.00, true],
            ['C+', 65, 2.50, true],
            ['C', 60, 2.00, true],
            ['D', 50, 1.00, false],
            ['E', 0, 0.00, false],
        ];

        foreach ($skala as [$huruf, $min, $bobot, $lulus]) {
            SkalaNilai::query()->updateOrCreate(['huruf' => $huruf], ['nilai_min' => $min, 'bobot' => $bobot, 'lulus' => $lulus]);
        }
    }
}
