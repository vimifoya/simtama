<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Merapikan pertanyaan bahasa santai sebelum dicocokkan Asisten SIMTAMA:
 * huruf kecil tanpa tanda baca, huruf berulang ("nomooor"), singkatan/bahasa gaul ("nmr", "gw", "dospem"),
 * kata pengisi ("dong", "sih"), lalu salah ketik dibetulkan ke kosakata yang dikenal (jarak Levenshtein).
 */
class RapikanTanya
{
    /** Singkatan & bahasa gaul → kata baku. */
    public const SINGKATAN = [
        'no' => 'nomor', 'nmr' => 'nomor', 'nomer' => 'nomor', 'nmor' => 'nomor', 'nomr' => 'nomor',
        'hp' => 'hp', 'telp' => 'telepon', 'tlp' => 'telepon', 'telpon' => 'telepon', 'tlpn' => 'telepon', 'wa' => 'wa', 'whatsapp' => 'wa', 'wapri' => 'wa',
        'gw' => 'saya', 'gue' => 'saya', 'gua' => 'saya', 'aq' => 'saya', 'ak' => 'saya', 'sy' => 'saya', 'saia' => 'saya', 'aku' => 'saya', 'ku' => 'saya',
        'dospem' => 'pembimbing', 'dosbing' => 'pembimbing', 'dospen' => 'pembimbing', 'pembimbin' => 'pembimbing',
        'gmn' => 'bagaimana', 'gimana' => 'bagaimana', 'bgmn' => 'bagaimana', 'gmna' => 'bagaimana', 'caranya' => 'cara', 'tunjukin' => 'tunjukkan', 'tunjukan' => 'tunjukkan', 'tunjukkin' => 'tunjukkan', 'abu2' => 'abu', 'abuabu' => 'abu', 'disable' => 'nonaktif', 'disabled' => 'nonaktif', 'kekunci' => 'terkunci', 'kekonci' => 'terkunci', 'gabisa' => 'takbisa', 'gbs' => 'takbisa',
        'dmn' => 'dimana', 'dmna' => 'dimana', 'kpn' => 'kapan', 'kapn' => 'kapan', 'brp' => 'berapa', 'brapa' => 'berapa',
        'udh' => 'sudah', 'udah' => 'sudah', 'sdh' => 'sudah', 'dah' => 'sudah', 'blm' => 'belum', 'blum' => 'belum',
        'bs' => 'bisa', 'bsa' => 'bisa', 'gk' => 'tidak', 'ga' => 'tidak', 'gak' => 'tidak', 'nggak' => 'tidak', 'ngga' => 'tidak', 'engga' => 'tidak', 'enggak' => 'tidak', 'tdk' => 'tidak', 'g' => 'tidak',
        'yg' => 'yang', 'dgn' => 'dengan', 'utk' => 'untuk', 'tuk' => 'untuk', 'tgl' => 'tanggal', 'jdwl' => 'jadwal', 'jadwl' => 'jadwal',
        'syrt' => 'syarat', 'srt' => 'surat', 'jg' => 'juga', 'aja' => 'saja', 'skrg' => 'sekarang', 'skrng' => 'sekarang', 'bln' => 'bulan', 'thn' => 'tahun',
        'krn' => 'karena', 'tp' => 'tapi', 'sm' => 'sama', 'dsn' => 'dosen', 'mhs' => 'mahasiswa', 'ujn' => 'ujian', 'sem' => 'seminar',
        'pembimbing1' => 'pu', 'pembimbing2' => 'pp', 'p1' => 'pu', 'p2' => 'pp', 'dpa' => 'pa', 'emailnya' => 'email', 'nomornya' => 'nomor', 'kontaknya' => 'kontak',
        'ig' => 'instagram', 'insta' => 'instagram', 'instagramnya' => 'instagram', 'web' => 'website', 'situs' => 'website', 'webnya' => 'website', 'websitenya' => 'website',
        'yt' => 'youtube', 'fb' => 'facebook', 'sosmed' => 'medsos', 'socmed' => 'medsos', 'jurusan' => 'prodi', 'informatika' => 'prodi',
        'ubah' => 'ganti', 'mengubah' => 'ganti', 'merubah' => 'ganti', 'ngubah' => 'ganti', 'rubah' => 'ganti', 'tukar' => 'ganti', 'mengganti' => 'ganti', 'gonta' => 'ganti',
        'ngajuin' => 'ajukan', 'ngajukan' => 'ajukan', 'submit' => 'ajukan', 'mengajukan' => 'ajukan', 'liat' => 'lihat', 'ngeliat' => 'lihat', 'cek' => 'lihat', 'ngecek' => 'lihat',
        'nentuin' => 'tentukan', 'menentukan' => 'tentukan', 'abis' => 'setelah', 'habis' => 'setelah', 'sesudah' => 'setelah', 'sblm' => 'sebelum', 'sebelom' => 'sebelum',
        'remed' => 'gagal', 'remedial' => 'gagal', 'ngulang' => 'ulang', 'mengulang' => 'ulang', 'kalo' => 'kalau', 'klo' => 'kalau', 'knp' => 'kenapa', 'napa' => 'kenapa', 'kenapa' => 'kenapa', 'mengapa' => 'kenapa',
        'direject' => 'ditolak', 'reject' => 'ditolak', 'acc' => 'acc', 'install' => 'pasang', 'instal' => 'pasang', 'penonton' => 'audiens', 'dateng' => 'datang',
        'milih' => 'pilih', 'memilih' => 'pilih', 'pake' => 'pakai', 'memakai' => 'pakai', 'menggunakan' => 'pakai', 'penggunaan' => 'pakai', 'gunain' => 'pakai', 'make' => 'pakai',
        'deadline' => 'batas', 'dedlen' => 'batas', 'tenggat' => 'batas', 'upload' => 'unggah', 'aplod' => 'unggah', 'download' => 'unduh',
    ];

    /** Frasa → satu konsep (setelah kata dirapikan). */
    public const FRASA = [
        'tidak lulus' => 'gagal', 'belum lulus' => 'gagal', 'seminar hasil' => 'semhas', 'seminar proposal' => 'sempro', 'ujian komprehensif' => 'kompre',
        'pembimbing utama' => 'pu', 'pembimbing pendamping' => 'pp', 'dosen pembimbing' => 'pembimbing', 'dosen pa' => 'pa', 'pembimbing akademik' => 'pa',
        'setelah sidang' => 'pascasidang', 'tidak bisa' => 'takbisa', 'gak bisa' => 'takbisa', 'untuk apa' => 'fungsi', 'buat apa' => 'fungsi', 'gunanya' => 'fungsi',
        'kata sandi' => 'sandi', 'nomor hp' => 'nomor telepon', 'qr code' => 'qr', 'berapa kali' => 'berapakali',
    ];

    /** Kata pengisi yang dibuang. */
    public const PENGISI = ['dong', 'donk', 'dongg', 'sih', 'ya', 'yaa', 'yah', 'kak', 'ka', 'pak', 'bu', 'bang', 'min', 'mimin', 'deh', 'nih', 'kok', 'lah', 'tolong', 'minta', 'mohon', 'izin', 'permisi', 'hai', 'halo', 'hallo', 'hi', 'eh', 'gan', 'sis', 'bro', 'kah', 'nya', 'tuh', 'loh', 'lho', 'kan', 'wkwk', 'hehe', 'haha'];

    /**
     * @param  list<string>  $kosakata  kata (huruf kecil) yang dikenal: FAQ, kata kunci asisten, nama dosen
     */
    public static function rapikan(string $teks, array $kosakata = []): string
    {
        $kenal = array_fill_keys($kosakata, true);
        $kata = preg_split('/[^a-z0-9]+/', Str::lower(Str::ascii($teks)), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $hasil = [];
        foreach ($kata as $w) {
            $w = self::satu($w, $kenal);
            if ($w !== null) {
                $hasil[] = $w;
            }
        }

        $teks = ' '.implode(' ', $hasil).' ';
        foreach (self::FRASA as $frasa => $ganti) {
            $teks = str_replace(" {$frasa} ", " {$ganti} ", $teks);
        }

        return trim(preg_replace('/\s+/', ' ', $teks));
    }

    /** @param array<string, true> $kenal */
    protected static function satu(string $w, array $kenal): ?string
    {
        if (isset(self::SINGKATAN[$w])) {
            return self::SINGKATAN[$w];
        }
        if (ctype_digit($w) || isset($kenal[$w])) {
            return $w;
        }
        if (in_array($w, self::PENGISI, true)) {
            return null;
        }
        // Klitik: sksku → sks saya, dosenmu → dosen, caranya → cara.
        if (preg_match('/^([a-z0-9]{2,}?)(ku|mu|nya)$/', $w, $m) && ($dasar = self::dikenal($m[1], $kenal)) !== null) {
            return $dasar.($m[2] === 'ku' ? ' saya' : '');
        }
        if (TeksIndonesia::diKamus($w)) {
            return $w;
        }
        $rapat = preg_replace('/(.)\1+/', '$1', $w);          // nomooor → nomor, doosen → dosen
        $dua = preg_replace('/(.)\1{2,}/', '$1$1', $w);        // saaat → saat
        foreach (array_unique([$dua, $rapat]) as $c) {
            if ($c === $w) {
                continue;
            }
            if (in_array($c, self::PENGISI, true)) {
                return null;
            }
            if (($d = self::dikenal($c, $kenal)) !== null) {
                return $d;
            }
        }

        return self::betulkan($rapat, $kenal) ?? self::betulkan($dua, $kenal) ?? $w;
    }

    /** @param array<string, true> $kenal */
    protected static function dikenal(string $w, array $kenal): ?string
    {
        if (isset($kenal[$w])) {
            return $w;
        }
        if (isset(self::SINGKATAN[$w])) {
            return self::SINGKATAN[$w];
        }

        return strlen($w) >= 3 && TeksIndonesia::diKamus($w) ? $w : null;
    }

    /**
     * Salah ketik → kata dikenal terdekat (huruf awal sama; jarak ≤1 untuk 4–6 huruf, ≤2 untuk ≥7). Seri → tidak dibetulkan.
     *
     * @param  array<string, true>  $kenal
     */
    protected static function betulkan(string $w, array $kenal): ?string
    {
        $n = strlen($w);
        if ($n < 4) {
            return null;
        }
        $maks = $n >= 7 ? 2 : 1;
        $terbaik = null;
        $jarak = $maks + 1;
        $seri = false;
        foreach ($kenal as $k => $_) {
            $k = (string) $k;
            if ($k[0] !== $w[0] || abs(strlen($k) - $n) > $maks || strlen($k) < 4) {
                continue;
            }
            $d = levenshtein($w, $k);
            if ($d < $jarak) {
                [$terbaik, $jarak, $seri] = [$k, $d, false];
            } elseif ($d === $jarak) {
                $seri = true;
            }
        }

        return $terbaik !== null && ! $seri ? $terbaik : null;
    }
}
