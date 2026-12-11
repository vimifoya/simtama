<?php

namespace App\Livewire\Concerns;

use App\Models\Berkas;
use App\Models\Dosen;
use App\Models\RiwayatTransisi;
use App\Services\LayananTransisi;
use App\Support\BatasUnggah;

/** Isian formulir riwayat transisi (dipakai wizard mahasiswa & halaman verifikasi). */
trait IsiRiwayatTransisi
{
    /** @var array<string, mixed> */
    public array $isi = [];

    /** @var array<string, mixed> unggahan sementara per kunci LayananTransisi::BERKAS */
    public array $unggah = [];

    protected function muatIsi(RiwayatTransisi $r): void
    {
        $this->isi = array_replace_recursive([
            'kompre' => 'belum', 'jalur' => 'reguler', 'tahap' => 'proposal',
            'sempro' => ['hasil' => 'minor', 'revisi' => 'selesai'], 'semhas' => ['hasil' => 'minor', 'revisi' => 'selesai'],
            'artikel' => ['status' => 'belum', 'jenis' => 'jurnal'],
        ], $r->isi ?? []);
        if (! isset($r->isi['sks_lulus']) && $r->mahasiswa->sks_lulus) {
            $this->isi['sks_lulus'] = $r->mahasiswa->sks_lulus;
        }
        if (! isset($r->isi['ipk']) && $r->mahasiswa->ipk !== null) {
            $this->isi['ipk'] = (string) $r->mahasiswa->ipk;
        }
        $this->unggah = [];
    }

    /** Periksa jenis & ukuran berkas saja (untuk simpan draf tanpa validasi isian). */
    protected function periksaUnggahan(): void
    {
        $maks = BatasUnggah::kb('riwayat_transisi');
        $this->validate(
            collect(LayananTransisi::BERKAS)->mapWithKeys(fn ($l, $k) => ["unggah.{$k}" => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:'.$maks]])->all(),
            [], LayananTransisi::namaAtribut(),
        );
    }

    /** @return array<string, mixed> unggahan yang benar-benar ada */
    protected function unggahan(): array
    {
        return array_filter($this->unggah, fn ($f) => is_object($f));
    }

    protected function dataFormulir(RiwayatTransisi $r): array
    {
        $ids = array_values(array_filter($r->berkas ?? []));

        return [
            'dosen' => Dosen::query()->aktif()->orderBy('nama')->get(['id', 'nama', 'gelar_depan', 'gelar_belakang', 'homebase']),
            'berkasAda' => collect($r->berkas ?? [])->map(fn ($id) => $id ? Berkas::query()->find($id) : null)->filter(),
            'tahapPilihan' => LayananTransisi::TAHAP[$this->isi['jalur'] ?? 'reguler'] ?? LayananTransisi::TAHAP['reguler'],
            'maksMb' => BatasUnggah::mb('riwayat_transisi'),
            'r' => $r,
            'jumlahBerkas' => count($ids),
        ];
    }
}
