<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        // Tes tidak membutuhkan aset hasil build (public/build).
        $this->withoutVite();
        // Kewajiban foto mahasiswa diuji khusus di FotoProfilTest.
        config(['simtama.foto_wajib_mahasiswa' => false]);
        // Pengesahan data akademik oleh PA diuji khusus di DataAkademikTest.
        config(['simtama.akademik_wajib_sah' => false]);
    }
}
