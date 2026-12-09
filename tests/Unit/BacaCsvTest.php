<?php

namespace Tests\Unit;

use App\Support\BacaCsv;
use PHPUnit\Framework\TestCase;

class BacaCsvTest extends TestCase
{
    public function test_membaca_csv_titik_koma_dengan_bom_dan_kolom_kurang(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'csv');
        file_put_contents($path, "\xEF\xBB\xBFNIM;Nama;IPK\r\nG1A001;Ani;3,50\r\nG1A002;Budi\r\n\r\n");

        $rows = BacaCsv::baca($path);
        unlink($path);

        $this->assertSame([
            ['nim' => 'G1A001', 'nama' => 'Ani', 'ipk' => '3,50'],
            ['nim' => 'G1A002', 'nama' => 'Budi', 'ipk' => ''],
        ], $rows);
    }
}
