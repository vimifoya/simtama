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
        // Pencatatan otomatis perubahan model ke Log sistem diuji khusus di LogSistemTest.
        config(['simtama.log_model' => false]);
        // Syarat KBK & periode pengajuan judul diuji khusus di KbkPeriodeJudulTest.
        // Draf proposal wajib & alur reviewer judul diuji khusus di ReviewJudulTest.
        config(['simtama.draf_proposal_wajib' => false]);
        config(['simtama.syarat_kbk' => false, 'simtama.periode_judul' => false, 'simtama.privasi' => false]);
        // Periode dibentuk dari pola hari kerja; kalender yang diisi staf diuji khusus di KalenderPendaftaranTest.
        config(['simtama.periode_otomatis' => true]);
    }
}
