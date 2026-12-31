<?php

namespace App\Support;

use App\Enums\Jalur;
use App\Enums\JenisUjian;
use App\Models\Mahasiswa;
use App\Models\Skripsi;
use App\Services\LayananAkademik;

/**
 * Tabel syarat alur skripsi yang diatur admin (Pengaturan → Alur skripsi): untuk tiap tahap, syarat mana yang berlaku dan berapa angkanya.
 *
 * Nilai "umum" untuk syarat yang sudah punya kunci pengaturan sendiri tetap disimpan di kunci itu (KUNCI), sisanya di `alur.syarat`
 * [kelompok][tahap][syarat]. Kelompok publikasi/transisi hanya menyimpan yang berbeda dari umum. Urutan baca: transisi → publikasi → umum.
 * Angka 0 / turnitin kosong = tidak disyaratkan. Berlaku untuk pendaftaran baru; yang sudah mendaftar tidak diperiksa ulang.
 */
class SyaratAlur
{
    public const KELOMPOK = ['umum' => 'Umum (reguler)', 'publikasi' => 'Jalur publikasi', 'transisi' => 'Mahasiswa transisi'];

    public const TAHAP = ['judul' => 'Judul', 'tawaran' => 'Minat tawaran', 'kompre' => 'Kompre', 'sempro' => 'Sempro', 'semhas' => 'Semhas', 'sidang' => 'Sidang'];

    /** syarat => [label, tipe ya|angka|desimal|persen, tahap yang mungkin, satuan, maksimal]. */
    public const SYARAT = [
        'kompre' => ['Lulus Kompre', 'ya', ['judul', 'tawaran', 'sempro', 'semhas', 'sidang'], null, 1],
        'akademik' => ['Data akademik disahkan', 'ya', ['judul', 'tawaran', 'kompre', 'sempro', 'semhas', 'sidang'], null, 1],
        'sks' => ['SKS lulus minimal', 'angka', ['judul', 'tawaran', 'kompre', 'sempro', 'semhas', 'sidang'], null, 200],
        'ipk' => ['IPK minimal', 'desimal', ['judul', 'tawaran', 'kompre', 'sempro', 'semhas', 'sidang'], null, 4],
        'log' => ['Log bimbingan minimal', 'angka', ['sempro', 'semhas', 'sidang'], null, 100],
        'acc' => ['Persetujuan pembimbing', 'ya', ['sempro', 'semhas', 'sidang'], null, 1],
        'loa' => ['Artikel diterima (LoA)', 'ya', ['sidang'], null, 1],
        'jeda' => ['Paling cepat setelah seminar sebelumnya', 'angka', ['semhas', 'sidang'], 'bulan', 60],
        'batas' => ['Paling lambat setelah seminar sebelumnya', 'angka', ['semhas', 'sidang'], 'bulan', 60],
        'toefl' => ['TOEFL minimal', 'angka', ['sidang'], null, 700],
        'turnitin' => ['Turnitin maksimal', 'persen', ['sidang'], '%', 100],
    ];

    /** Syarat umum yang tersimpan di kunci pengaturan sendiri. */
    protected const KUNCI = [
        'judul.akademik' => 'judul.wajib_akademik_sah', 'judul.sks' => 'judul.sks_min',
        'kompre.sks' => 'kompre.sks_min', 'kompre.ipk' => 'kompre.ipk_min',
        'sempro.sks' => 'sempro.sks_min', 'semhas.sks' => 'semhas.sks_min', 'sidang.sks' => 'sidang.sks_min',
        'semhas.batas' => 'semhas.maks_bulan', 'sidang.batas' => 'sidang.maks_bulan',
        'sidang.toefl' => 'sidang.toefl_min', 'sidang.turnitin' => 'sidang.turnitin_maks',
    ];

    protected const KUNCI_PUBLIKASI = ['sidang.jeda' => 'sidang.publikasi_min_bulan', 'sidang.batas' => 'sidang.publikasi_maks_bulan'];

    /** Tahap yang ditampilkan per kelompok (jalur baru diketahui setelah judul; publikasi tanpa Semhas). @return array<string, string> */
    public static function tahap(string $kelompok): array
    {
        return array_intersect_key(self::TAHAP, array_flip(match ($kelompok) {
            'publikasi' => ['sempro', 'sidang'],
            'transisi' => ['kompre', 'sempro', 'semhas', 'sidang'],
            default => array_keys(self::TAHAP),
        }));
    }

    /** Sel tabel ini ada isinya untuk kelompok itu. LoA khusus publikasi; data akademik tidak pernah menahan mahasiswa transisi. */
    public static function punya(string $syarat, string $tahap, string $kelompok): bool
    {
        return in_array($tahap, self::SYARAT[$syarat][2], true) && isset(self::tahap($kelompok)[$tahap])
            && ($syarat !== 'loa' || $kelompok === 'publikasi') && ($syarat !== 'akademik' || $kelompok !== 'transisi');
    }

    /** Kelompok yang dibaca untuk mahasiswa ini, paling khusus dulu. @return list<string> */
    public static function kelompok(?Mahasiswa $m = null, ?Skripsi $s = null): array
    {
        $s ??= $m?->skripsiAktif;
        $m ??= $s?->mahasiswa;

        return array_values(array_filter([
            $m && app(LayananAkademik::class)->transisi($m) ? 'transisi' : null,
            $s?->jalur === Jalur::Publikasi ? 'publikasi' : null,
            'umum',
        ]));
    }

    /** @param list<string>|string $kelompok */
    public static function nilai(string $syarat, JenisUjian|string $tahap, array|string $kelompok = 'umum', ?array $ubah = null): bool|int|float|null
    {
        $tahap = $tahap instanceof JenisUjian ? $tahap->value : $tahap;
        $kelompok = (array) $kelompok;
        $ubah ??= (array) pengaturan('alur.syarat');
        foreach ($kelompok as $k) {
            if (array_key_exists($syarat, $ubah[$k][$tahap] ?? [])) {
                return self::bentuk($syarat, $ubah[$k][$tahap][$syarat]);
            }
            if ($k === 'publikasi') {
                if ($kunci = self::KUNCI_PUBLIKASI["$tahap.$syarat"] ?? null) {
                    return self::bentuk($syarat, pengaturan($kunci));
                }
                if ($syarat === 'loa') {
                    return $tahap === 'sidang';
                }
            }
        }
        if ($kunci = self::KUNCI["$tahap.$syarat"] ?? null) {
            return self::bentuk($syarat, pengaturan($kunci));
        }

        return match ($syarat) {
            // Kompre bawaan: hanya syarat Sidang.
            'kompre' => $tahap === 'sidang',
            'akademik' => $tahap === 'tawaran' ? self::nilai('akademik', 'judul', $kelompok, $ubah) : true,
            'sks', 'ipk' => $tahap === 'tawaran' ? self::nilai($syarat, 'judul', $kelompok, $ubah) : self::bentuk($syarat, 0),
            'log' => (int) pengaturan('bimbingan.min_log'),
            'acc' => true,
            'jeda', 'batas', 'toefl' => 0,
            default => null,
        };
    }

    protected static function bentuk(string $syarat, mixed $v): bool|int|float|null
    {
        return match (self::SYARAT[$syarat][1]) {
            'ya' => (bool) $v,
            'angka' => (int) $v,
            'persen' => $v === null || $v === '' ? null : (float) $v,
            default => (float) $v,
        };
    }

    /** Isi tabel satu kelompok. @return array<string, array<string, bool|int|float|null>> [tahap][syarat] */
    public static function tabel(string $kelompok): array
    {
        $baca = $kelompok === 'umum' ? ['umum'] : [$kelompok, 'umum'];
        $t = [];
        foreach (array_keys(self::tahap($kelompok)) as $tahap) {
            foreach (array_keys(self::SYARAT) as $s) {
                if (self::punya($s, $tahap, $kelompok)) {
                    $t[$tahap][$s] = self::nilai($s, $tahap, $baca);
                }
            }
        }

        return $t;
    }

    /** Simpan tabel satu kelompok. @param array<string, array<string, mixed>> $isi */
    public static function simpan(string $kelompok, array $isi): void
    {
        $semua = (array) pengaturan('alur.syarat');
        $lama = self::tabel($kelompok);
        $set = [];
        foreach ($lama as $tahap => $syarat) {
            foreach ($syarat as $s => $nilaiLama) {
                $v = self::bentuk($s, $isi[$tahap][$s] ?? null);
                $kunci = $kelompok === 'umum' ? (self::KUNCI["$tahap.$s"] ?? null) : ($kelompok === 'publikasi' ? (self::KUNCI_PUBLIKASI["$tahap.$s"] ?? null) : null);
                if ($kunci) {
                    if ($v !== $nilaiLama) {
                        $set[$kunci] = $v;
                    }
                } elseif ($v !== $nilaiLama) {
                    $semua[$kelompok][$tahap][$s] = $v;
                }
            }
        }
        $set && app(Pengaturan::class)->set($set);
        app(Pengaturan::class)->set(['alur.syarat' => self::pangkas($semua)]);
    }

    /** Buang isian yang sama dengan yang diwarisi, supaya perubahan aturan umum ikut berlaku di kelompok lain. */
    protected static function pangkas(array $semua): array
    {
        foreach ($semua as $k => $tahap) {
            foreach ($tahap as $t => $syarat) {
                foreach ($syarat as $s => $v) {
                    $tanpa = $semua;
                    unset($tanpa[$k][$t][$s]);
                    if (self::nilai($s, $t, $k === 'umum' ? ['umum'] : [$k, 'umum'], $tanpa) === self::bentuk($s, $v)) {
                        $semua = $tanpa;
                    }
                }
            }
        }

        return array_filter(array_map(fn ($t) => array_filter($t), $semua));
    }

    public static function kembalikan(string $kelompok): void
    {
        $p = app(Pengaturan::class);
        $semua = (array) pengaturan('alur.syarat');
        unset($semua[$kelompok]);
        $p->set(['alur.syarat' => $semua]);
        $p->kembalikan(match ($kelompok) {
            'umum' => [...array_values(self::KUNCI), 'bimbingan.min_log'],
            'publikasi' => array_values(self::KUNCI_PUBLIKASI),
            default => [],
        });
    }

    /** Tahap yang mensyaratkan lulus Kompre, urut alur. @return list<string> kunci tahap */
    public static function tahapKompre(array|string $kelompok = 'umum'): array
    {
        return array_values(array_filter(['judul', 'sempro', 'semhas', 'sidang'], fn ($t) => self::nilai('kompre', $t, $kelompok)));
    }

    /** Kalimat aturan Kompre yang berlaku sekarang, untuk panduan, FAQ, asisten, dan halaman mahasiswa. */
    public static function kalimatKompre(array|string $kelompok = 'umum'): string
    {
        $t = self::tahapKompre($kelompok);
        if (! $t) {
            return 'Lulus Kompre tidak menjadi syarat tahap mana pun';
        }

        return $t[0] === 'judul' ? 'Kompre wajib lulus sebelum mengajukan judul' : 'Kompre wajib lulus sebelum mendaftar '.self::TAHAP[$t[0]];
    }

    /** Syarat satu tahap dalam kata-kata (tanpa syarat berkas). @return list<string> */
    public static function daftarTeks(string $tahap, array|string $kelompok = 'umum'): array
    {
        $n = fn (string $s) => in_array($tahap, self::SYARAT[$s][2], true) ? self::nilai($s, $tahap, $kelompok) : null;
        $publikasi = in_array('publikasi', (array) $kelompok, true);
        $jenis = JenisUjian::tryFrom($tahap);
        $sebelum = match ($tahap) {
            'semhas' => 'Sempro',
            'sidang' => $publikasi ? 'Sempro' : 'Semhas',
            default => null,
        };
        $acc = match ($tahap) {
            'sempro' => 'acc_proposal',
            'semhas' => 'rekomendasi_semhas',
            'sidang' => 'rekomendasi_sidang',
            default => null,
        };

        return array_values(array_filter([
            $n('kompre') ? 'lulus Kompre' : null,
            $n('akademik') ? 'data akademik disahkan tanpa nilai D/E' : null,
            $n('sks') ? 'minimal '.$n('sks').' SKS lulus' : null,
            $n('ipk') ? 'IPK minimal '.number_format((float) $n('ipk'), 2, ',', '.') : null,
            $sebelum ? "revisi {$sebelum} selesai" : null,
            $jenis && $n('acc') && $n('log') ? 'minimal '.$n('log').' log bimbingan disetujui' : null,
            $acc && $n('acc') ? RantaiPersetujuan::NAMA[$acc].' ('.RantaiPersetujuan::teks($acc).')' : null,
            $publikasi && $tahap === 'sidang' ? ($n('loa') ? 'artikel diterima (LoA)' : 'artikel sudah dikirim ke jurnal/prosiding') : null,
            $n('jeda') ? 'paling cepat '.$n('jeda')." bulan setelah {$sebelum}" : null,
            $n('toefl') ? 'TOEFL minimal '.$n('toefl') : null,
            $n('turnitin') !== null ? 'Turnitin maksimal '.self::angka($n('turnitin')).'%' : null,
        ]));
    }

    public static function teks(string $tahap, array|string $kelompok = 'umum'): string
    {
        return implode(', ', self::daftarTeks($tahap, $kelompok)) ?: 'tidak ada syarat khusus';
    }

    public static function angka(int|float $v): string
    {
        return rtrim(rtrim(number_format((float) $v, 2, ',', '.'), '0'), ',');
    }
}
