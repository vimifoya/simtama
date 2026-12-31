<?php

namespace App\Support;

use App\Enums\Izin;
use App\Enums\Peran;
use App\Models\Persetujuan;

/**
 * Siapa saja yang harus menyetujui tiap jenis permohonan (Pengaturan → Alur skripsi, `alur.persetujuan` [jenis => peran]).
 * Urutan tetap: PU dan PP bersamaan → Koordinator Skripsi → Koordinator Prodi. Permohonan yang sudah berjalan memakai baris
 * `persetujuan` yang dibuat saat diajukan, jadi perubahan di sini hanya untuk permohonan baru.
 */
class RantaiPersetujuan
{
    /** Giliran tiap peran. */
    public const GILIRAN = ['pu' => 0, 'pp' => 0, 'koord' => 1, 'kaprodi' => 2];

    public const BAWAAN = [
        'acc_proposal' => ['pu', 'pp', 'koord'],
        'rekomendasi_semhas' => ['pu', 'pp'],
        'acc_artikel' => ['pu', 'pp'],
        'rekomendasi_sidang' => ['pu', 'pp', 'kaprodi'],
        'ganti_judul' => ['pu', 'pp', 'koord'],
        'pindah_jalur' => ['pu', 'pp', 'koord'],
    ];

    public const NAMA = [
        'acc_proposal' => 'ACC proposal', 'rekomendasi_semhas' => 'rekomendasi Semhas', 'acc_artikel' => 'persetujuan submit artikel',
        'rekomendasi_sidang' => 'rekomendasi Sidang', 'ganti_judul' => 'perubahan judul', 'pindah_jalur' => 'pindah jalur',
    ];

    /** Izin, halaman, dan peran akun pemutus selain pembimbing. */
    public const PEMUTUS = [
        'koord' => ['izin' => Izin::PutuskanJudul, 'rute' => 'koord.acc', 'akun' => Peran::KoordinatorSkripsi],
        'kaprodi' => ['izin' => Izin::SetujuiSidang, 'rute' => 'kaprodi.sidang', 'akun' => Peran::KoordinatorProdi],
    ];

    /** @return list<string> pu|pp|koord|kaprodi, urut giliran */
    public static function peran(string $jenis): array
    {
        $atur = ((array) pengaturan('alur.persetujuan'))[$jenis] ?? null;

        return array_values(array_intersect(array_keys(self::GILIRAN), $atur ?: self::BAWAAN[$jenis])) ?: self::BAWAAN[$jenis];
    }

    /** Peran yang harus selesai lebih dulu. @return list<string> */
    public static function sebelum(string $peran): array
    {
        return array_keys(array_filter(self::GILIRAN, fn ($g) => $g < self::GILIRAN[$peran]));
    }

    /** "PU, PP & Koordinator Skripsi" */
    public static function teks(string $jenis): string
    {
        $nama = array_map(fn ($p) => match ($p) {
            'pu', 'pp' => strtoupper($p),
            'kaprodi' => 'Koordinator Prodi',
            default => Persetujuan::PERAN[$p],
        }, self::peran($jenis));
        $akhir = array_pop($nama);

        return $nama ? implode(', ', $nama).' & '.$akhir : $akhir;
    }
}
