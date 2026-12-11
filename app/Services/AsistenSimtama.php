<?php

namespace App\Services;

use App\Enums\HasilUjian;
use App\Enums\JenisUjian;
use App\Enums\StatusUjian;
use App\Http\Controllers\Publik\ArsipController;
use App\Models\Dosen;
use App\Models\Faq;
use App\Models\Mahasiswa;
use App\Models\Periode;
use App\Models\TanyaTakTerjawab;
use App\Models\TawaranJudul;
use App\Models\Ujian;
use App\Models\User;
use App\Support\KontakProdi;
use App\Support\RapikanTanya;
use App\Support\TeksIndonesia;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

/**
 * Asisten SIMTAMA: chatbot lokal tanpa layanan luar. Urutan: status pribadi mahasiswa (dihitung dari data),
 * FAQ yang dikelola staf (kata dasar + TF-IDF), navigasi ke halaman, lalu "belum paham" (dicatat untuk staf).
 *
 * Jawaban: ['teks' => string, 'tautan' => list<[label, url]>, 'saran' => list<string>, 'jenis' => status|faq|navigasi|tidak].
 */
class AsistenSimtama
{
    /** Skor FAQ minimal (cosine) agar dianggap menjawab. */
    public const COCOK = 0.45;

    /** Di antara ini dan COCOK: dijawab dengan awalan "Mungkin maksud Anda". */
    public const MUNGKIN_JAWAB = 0.3;

    public const MUNGKIN = 0.2;

    /** Kata yang dipakai aturan asisten (ikut jadi kosakata koreksi salah ketik). */
    public const KOSAKATA = [
        'saya', 'kurang', 'belum', 'sudah', 'bisa', 'boleh', 'syarat', 'daftar', 'ujian', 'seminar', 'sempro', 'proposal', 'semhas', 'hasil', 'sidang', 'revisi',
        'batas', 'kapan', 'sampai', 'tahap', 'posisi', 'progres', 'status', 'bimbingan', 'pembimbing', 'jadwal', 'siapa', 'kontak', 'hubungi', 'temu', 'periode',
        'buka', 'tutup', 'kompre', 'komprehensif', 'nilai', 'lulus', 'nomor', 'dosen', 'telepon', 'email', 'whatsapp', 'skripsi', 'ikut', 'mulai', 'sks', 'ipk',
        'koordinator', 'kaprodi', 'dimana', 'halaman', 'menu', 'unggah', 'lihat', 'ganti', 'ubah', 'cara', 'transkrip', 'artikel', 'jurnal', 'judul', 'tawaran',
        'berkas', 'naskah', 'foto', 'sandi', 'password', 'profil', 'notifikasi', 'akademik', 'topik', 'tema', 'rekomendasi', 'saran', 'contoh', 'kasih', 'berikan',
        'tentang', 'bidang', 'berapa', 'bagaimana', 'apa', 'publikasi', 'prodi', 'instagram', 'website', 'youtube', 'facebook', 'medsos', 'alamat', 'staf', 'reguler', 'jalur', 'penguji', 'audiens', 'toefl', 'turnitin', 'minor', 'major', 'ulang',
    ];

    /** Kata tanya: tidak dihitung saat mencocokkan FAQ (jawaban wajib cocok minimal satu kata bermakna). */
    public const KATA_TANYA = ['apa', 'apakah', 'siapa', 'kapan', 'mana', 'dimana', 'bagaimana', 'berapa', 'kenapa', 'mengapa', 'gimana', 'itu', 'ini', 'saja', 'aja', 'bisa', 'boleh', 'tidak', 'ada', 'kah'];

    /** Singkatan pendek bermakna yang tetap dihitung saat mencocokkan FAQ. */
    public const KATA_PENDEK = ['pu', 'pp', 'pa', 'ba', 'kp', 'ks', 'ta', 'loa', 'acc', 'ai'];

    /** Kata yang bukan topik saat mencari ide judul. */
    protected const BUKAN_TOPIK = ['judul', 'skripsi', 'topik', 'tema', 'ide', 'rekomendasi', 'saran', 'contoh', 'kasih', 'beri', 'cari', 'butuh', 'bingung', 'usul',
        'bagus', 'menarik', 'baru', 'ambil', 'pilih', 'bidang', 'tentang', 'mengenai', 'soal', 'tolong', 'minta', 'apa', 'mau', 'ingin', 'dong', 'bikin', 'buat'];

    /** Saran cepat untuk mahasiswa. */
    public const SARAN_MAHASISWA = ['Aku kurang apa untuk daftar ujian?', 'Tahap skripsi saya', 'Jadwal pembimbing saya', 'Kapan periode pendaftaran berikutnya?', 'Batas revisi saya'];

    public const SARAN_UMUM = ['Apa syarat Kompre?', 'Apa syarat Sempro?', 'Bagaimana nilai akhir dihitung?', 'Bagaimana alur jalur publikasi?'];

    /** Navigasi: kata kunci (kata dasar atau kata asli) → [label, route]. */
    public const NAVIGASI = [
        [['loa', 'artikel', 'jurnal'], 'Artikel & LoA', 'mahasiswa.artikel'],
        [['transkrip', 'ipk', 'sks', 'akademik'], 'Data akademik', 'mahasiswa.akademik'],
        [['log', 'bimbing', 'kartu'], 'Bimbingan', 'mahasiswa.bimbingan'],
        [['judul', 'proposal', 'skripsi'], 'Skripsi & judul', 'mahasiswa.skripsi'],
        [['tawar'], 'Judul tawaran', 'mahasiswa.tawaran'],
        [['kompre', 'komprehensif'], 'Kompre', 'mahasiswa.kompre'],
        [['revisi', 'berkas', 'sempro', 'semhas', 'sidang', 'seminar', 'naskah'], 'Seminar & sidang', 'mahasiswa.ujian'],
        [['kontak', 'jadwal', 'dosen', 'wa', 'whatsapp'], 'Dosen & jadwal', 'mahasiswa.dosen'],
        [['foto', 'sandi', 'password', 'profil', 'email'], 'Profil', 'profile.edit'],
        [['notifikasi'], 'Notifikasi', 'notifikasi.index'],
    ];

    public function __construct(protected LayananUjian $ujian, protected LayananKontakDosen $kontak) {}

    /** @return array{teks: string, tautan: list<array{0: string, 1: string}>, saran: list<string>, jenis: string} */
    public function jawab(string $tanya, ?User $user = null, bool $catat = true): array
    {
        $tanya = trim(Str::limit($tanya, 300, ''));
        $mhs = $user?->mahasiswa;
        if ($j = $this->obrolan($tanya, $user)) {
            return $j + ['jenis' => 'obrolan', 'tautan' => []];
        }

        $this->tanyaAsli = $tanya;
        $rapi = RapikanTanya::rapikan($tanya, $this->kosakata());
        $kata = preg_split('/\s+/', $rapi, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $dasar = TeksIndonesia::token($rapi);
        $semua = array_values(array_unique(array_merge($kata, $dasar)));

        foreach (['kelayakan', 'kontakProdi', 'kontak', 'ideJudul'] as $aturan) {
            if ($j = $this->{$aturan}($rapi, $semua, $user)) {
                return $j + ['jenis' => 'status', 'saran' => []];
            }
        }

        if ($mhs && ($j = $this->statusPribadi($mhs, $semua))) {
            return $j + ['jenis' => 'status', 'saran' => []];
        }

        $faq = $this->cariFaq($rapi, $user === null);
        if ($faq->isNotEmpty() && $faq[0]['skor'] >= self::MUNGKIN_JAWAB) {
            $f = $faq[0]['faq'];
            $yakin = $faq[0]['skor'] >= self::COCOK;
            if ($catat) {
                $f->increment('dipakai');
                if (! $yakin) {
                    $this->catat($tanya, $dasar, $user);
                }
            }

            return ['teks' => ($yakin ? '' : "Mungkin maksud Anda: \"{$f->pertanyaan}\"\n").$f->jawabanTampil(),
                'tautan' => array_values(array_filter([$user ? $f->tautan() : null])),
                'saran' => $yakin ? [] : $faq->slice(1)->filter(fn ($r) => $r['skor'] >= self::MUNGKIN)->take(2)->map(fn ($r) => $r['faq']->pertanyaan)->values()->all(),
                'jenis' => 'faq'];
        }

        if ($user && ($nav = $this->navigasi($kata, $semua, $user))) {
            return $nav + ['jenis' => 'navigasi', 'saran' => []];
        }

        if ($catat) {
            $this->catat($tanya, $dasar, $user);
        }

        return [
            'teks' => 'Maaf, saya belum paham pertanyaan itu. Mungkin maksud Anda salah satu ini? Pertanyaan Anda juga sudah dicatat untuk Staf Prodi.',
            'tautan' => [],
            'saran' => $faq->filter(fn ($r) => $r['skor'] >= self::MUNGKIN)->take(3)->map(fn ($r) => $r['faq']->pertanyaan)->values()->all()
                ?: ($mhs ? array_slice(self::SARAN_MAHASISWA, 0, 3) : array_slice(self::SARAN_UMUM, 0, 3)),
            'jenis' => 'tidak',
        ];
    }

    /** @var list<string>|null */
    protected ?array $kosakata = null;

    protected string $tanyaAsli = '';

    /** Kosakata untuk koreksi salah ketik: kata FAQ, kata aturan, nama dosen. @return list<string> */
    public function kosakata(): array
    {
        if ($this->kosakata !== null) {
            return $this->kosakata;
        }
        $teks = Faq::query()->where('aktif', true)->get(['pertanyaan', 'variasi'])->map(fn ($f) => $f->pertanyaan.' '.$f->variasi)->implode(' ');
        $teks .= ' '.Dosen::query()->aktif()->pluck('nama')->implode(' ');
        $kata = preg_split('/[^a-z0-9]+/', Str::lower(Str::ascii($teks)), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $nav = collect(self::NAVIGASI)->pluck(0)->flatten()->all();

        return $this->kosakata = array_values(array_unique(array_filter(array_merge($kata, self::KOSAKATA, $nav, array_values(RapikanTanya::SINGKATAN)), fn ($k) => strlen($k) >= 2 && ! ctype_digit($k))));
    }

    /**
     * Obrolan ringan: salam, terima kasih, siapa asisten, siapa pengembang.
     *
     * @return array{teks: string, saran: list<string>}|null
     */
    protected function obrolan(string $tanya, ?User $user): ?array
    {
        $t = trim(preg_replace('/[^a-z0-9]+/', ' ', Str::lower(Str::ascii($tanya))));
        $t = preg_replace('/(.)\1{2,}/', '$1', $t);   // haiii → hai
        $kata = explode(' ', $t);
        $saran = $this->saranAwal($user);

        if (preg_match('/\b(siapa|sapa|who)\b.*\b(bikin|buat|membuat|pembuat|bangun|membangun|develop|developer|pengembang|mengembangkan|programmer|ciptakan|menciptakan|rancang|merancang|coding|ngoding)\b/', $t)
            || preg_match('/\b(pembuat|pengembang|developer|programmer|perancang)\b.*\b(simtama|sistem|aplikasi|web|website|ini|nya)\b/', $t)) {
            return ['teks' => pengaturan('aplikasi.kredit') ?: 'SIMTAMA dikembangkan untuk Program Studi Informatika, Universitas Bengkulu.', 'saran' => []];
        }
        if (preg_match('/\b(kamu|anda|lu|lo|kau|km|ente)\b.*\b(siapa|apa|sapa|robot|bot|ai|manusia|orang)\b|\b(siapa|sapa)\b.*\b(kamu|anda|lu|lo|kau)\b|^(bot|robot|ai) ?(apa|siapa)?$/', $t)) {
            return ['teks' => 'Saya Asisten SIMTAMA, penjawab otomatis untuk pertanyaan seputar skripsi Informatika UNIB: syarat, jadwal, tahap, pembimbing, sampai kelulusan. Bila ada yang belum bisa saya jawab, pertanyaan Anda dicatat untuk Staf Prodi.', 'saran' => $saran];
        }
        if (count($kata) <= 6 && preg_match('/\b(terima ?kasih|terimakasih|makasih|makasi|maksih|mksh|thanks|thank|thx|tengkyu|trims|tq|tks|nuhun|suwun)\b/', $t)) {
            return ['teks' => 'Sama-sama! Semoga skripsinya lancar. Ada lagi yang ingin ditanyakan?', 'saran' => []];
        }
        if (count($kata) <= 3 && ! array_diff($kata, ['oke', 'ok', 'okay', 'okey', 'sip', 'siap', 'baik', 'mantap', 'mantab', 'wkwk', 'wk', 'hehe', 'haha', 'hihi', 'iya', 'ya', 'yap', 'noted', 'paham', 'mengerti', 'kak', 'min', 'pak', 'bu', 'deh', 'dong'])) {
            return ['teks' => 'Siap! Kalau ada pertanyaan lain seputar skripsi, tanyakan saja.', 'saran' => []];
        }
        $salam = ['hai', 'hay', 'halo', 'hallo', 'helo', 'hello', 'hi', 'hey', 'pagi', 'siang', 'sore', 'malam', 'selamat', 'met', 'assalamualaikum', 'assalamu', 'alaikum', 'assalamualaikum', 'asw', 'ass', 'wr', 'wb', 'salam',
            'permisi', 'p', 'min', 'mimin', 'admin', 'kak', 'pak', 'bu', 'bang', 'om', 'ping', 'tes', 'test', 'simtama', 'bot', 'asisten', 'gan', 'sis', 'bro'];
        if ($t !== '' && ! array_diff($kata, $salam)) {
            $nama = $user ? Str::of($user->name)->explode(' ')->first() : null;
            $waktu = match (true) {
                now()->hour < 11 => 'pagi', now()->hour < 15 => 'siang', now()->hour < 18 => 'sore', default => 'malam'
            };

            return ['teks' => "Selamat {$waktu}".($nama ? ", {$nama}" : '').'! Saya Asisten SIMTAMA. Silakan tanya seputar skripsi, misalnya:', 'saran' => $saran];
        }

        return null;
    }

    /**
     * Kelayakan dari angka SKS/IPK di kalimat ("sks ku 119 bisa ikut skripsi?") atau data akademik mahasiswa sendiri.
     *
     * @param  list<string>  $k
     * @return array{teks: string, tautan: list<array{0: string, 1: string}>}|null
     */
    protected function kelayakan(string $rapi, array $k, ?User $user): ?array
    {
        $asli = Str::lower(Str::ascii($this->tanyaAsli));
        $sks = preg_match('/\bsks\D{0,20}?(\d{1,3})\b(?![.,]\d)/', $asli, $m) || preg_match('/\b(\d{1,3})\s*sks\b/', $asli, $m) ? (int) $m[1] : null;
        $ipk = preg_match('/\bipk\D{0,20}?(\d(?:[.,]\d{1,2})?)(?!\d)/', $asli, $m2) ? (float) str_replace(',', '.', $m2[1]) : null;
        $tanyaBisa = $this->ada($k, 'bisa', 'boleh', 'cukup', 'syarat', 'belum', 'sudah', 'kurang', 'tidak', 'ikut', 'mulai', 'memenuhi');
        $m = $user?->mahasiswa;

        if ($sks === null && $ipk === null) {
            // "aku bisa ikut skripsi belum?" tanpa angka → data akademik sendiri (belum punya skripsi).
            if (! $m || $m->skripsiAktif || ! $tanyaBisa || ! $this->ada($k, 'skripsi', 'kompre', 'komprehensif') || $this->ada($k, 'sempro', 'semhas', 'sidang', 'judul', 'proposal')) {
                return null;
            }
            $sks = $m->sks_lulus;
            $ipk = $m->ipk !== null ? (float) $m->ipk : null;
            if ($sks === null) {
                return ['teks' => 'Data SKS Anda belum tercatat. Isi data akademik dan transkrip dulu, lalu disahkan Dosen PA.', 'tautan' => [$this->rute('Data akademik', 'mahasiswa.akademik')]];
            }
            $sendiri = true;
        } elseif (! $tanyaBisa && ! $this->ada($k, 'skripsi', 'kompre', 'sempro', 'semhas', 'sidang', 'daftar')) {
            return null;
        }

        [$tujuan, $kunci] = match (true) {
            $this->ada($k, 'sempro', 'proposal') => ['Sempro', 'sempro.sks_min'],
            $this->ada($k, 'semhas') || ($this->ada($k, 'hasil') && $this->ada($k, 'seminar')) => ['Semhas', 'semhas.sks_min'],
            $this->ada($k, 'sidang') => ['Sidang', 'sidang.sks_min'],
            default => ['mulai skripsi (daftar Kompre)', 'kompre.sks_min'],
        };
        $min = (int) pengaturan($kunci);
        $baris = [];
        $kurang = false;
        if ($sks !== null) {
            $kurang = $sks < $min;
            $baris[] = $kurang ? "Untuk {$tujuan} minimal {$min} SKS; ".(isset($sendiri) ? 'SKS Anda ' : '')."{$sks} SKS berarti kurang ".($min - $sks).' SKS.'
                : "Dari sisi SKS sudah cukup ({$sks} ≥ {$min} SKS untuk {$tujuan}).";
        }
        if ($ipk !== null && $kunci === 'kompre.sks_min') {
            $minIpk = (float) pengaturan('kompre.ipk_min');
            $kurang = $kurang || $ipk < $minIpk;
            $baris[] = $ipk < $minIpk ? 'IPK minimal '.number_format($minIpk, 2).', IPK '.number_format($ipk, 2).' belum memenuhi.' : 'IPK '.number_format($ipk, 2).' memenuhi (min. '.number_format($minIpk, 2).').';
        }
        $lanjut = match ($kunci) {
            'kompre.sks_min' => 'Syarat lain: tidak ada nilai D/E. Kompre didaftarkan tiap akhir bulan; setelah lulus Kompre Anda bisa mengajukan judul.',
            'sempro.sks_min' => 'Syarat lain: lulus Kompre, minimal '.pengaturan('bimbingan.min_log').' log bimbingan disetujui, ACC proposal, dan berkas lengkap.',
            'semhas.sks_min' => 'Syarat lain: revisi Sempro selesai, rekomendasi PU & PP, dan berkas lengkap.',
            default => 'Syarat lain: TOEFL ≥ '.pengaturan('sidang.toefl_min').', Turnitin ≤ '.pengaturan('sidang.turnitin_maks').'%, rekomendasi pembimbing, dan berkas lengkap.',
        };

        return ['teks' => ($kurang ? 'Belum. ' : 'Bisa, ').implode(' ', $baris)."\n".$lanjut,
            'tautan' => $m ? [$kunci === 'kompre.sks_min' ? $this->rute('Kompre', 'mahasiswa.kompre') : $this->rute('Seminar & sidang', 'mahasiswa.ujian')] : []];
    }

    /**
     * Kontak dosen ("minta nomor dosen", "wa pembimbing", "email pak budi") sesuai aturan siapa boleh melihat.
     *
     * @param  list<string>  $k
     * @return array{teks: string, tautan: list<array{0: string, 1: string}>}|null
     */
    protected function kontak(string $rapi, array $k, ?User $user): ?array
    {
        if (! $this->ada($k, 'nomor', 'kontak', 'wa', 'hp', 'telepon', 'email', 'whatsapp', 'hubungi', 'hubung', 'telpon', 'chat')) {
            return null;
        }
        $peranDisebut = array_filter([
            $this->ada($k, 'pembimbing', 'bimbing') ? ['PU', 'PP'] : null,
            $this->ada($k, 'pu') ? ['PU'] : null,
            $this->ada($k, 'pp') ? ['PP'] : null,
            $this->ada($k, 'pa', 'wali') ? ['PA'] : null,
            $this->ada($k, 'koordinator', 'kaprodi', 'koord') ? ['KS', 'KP'] : null,
        ]);
        $nama = $this->dosenDisebut($k);
        if (! $peranDisebut && $nama->isEmpty() && ! $this->ada($k, 'dosen')) {
            return null;
        }
        if (! $user) {
            return ['teks' => 'Kontak dosen hanya bisa dilihat setelah masuk, oleh mahasiswa bimbingannya. Silakan masuk dulu.', 'tautan' => [$this->rute('Masuk', 'login')]];
        }
        $m = $user->mahasiswa;
        if (! $m) {
            $daftar = $nama->filter(fn (Dosen $d) => $this->kontak->bolehLihat($user, $d));
            if ($daftar->isEmpty()) {
                return ['teks' => 'Kontak dosen ada di Direktori dosen.', 'tautan' => [$this->rute('Direktori dosen', 'dosen.direktori')]];
            }

            return $this->kartuKontak($daftar->map(fn ($d) => ['dosen' => $d, 'peran' => []]), null);
        }

        $milik = $this->kontak->dosenSaya($m);
        $daftar = $milik;
        if ($peranDisebut) {
            $peran = array_merge(...array_values($peranDisebut));
            $daftar = $daftar->filter(fn ($r) => array_intersect($r['peran'], $peran));
        }
        if ($nama->isNotEmpty()) {
            $ids = $nama->pluck('id')->all();
            $daftar = $milik->filter(fn ($r) => in_array($r['dosen']->id, $ids, true));
            if ($daftar->isEmpty()) {
                return ['teks' => 'Kontak '.$nama->first()->nama_lengkap.' hanya tampil untuk mahasiswa bimbingannya. Anda bisa melihat kontak pembimbing, Dosen PA, dan koordinator Anda.', 'tautan' => [$this->rute('Dosen & jadwal', 'mahasiswa.dosen')]];
            }
        }
        if ($daftar->isEmpty()) {
            return ['teks' => $peranDisebut ? 'Anda belum memiliki dosen dengan peran itu.' : 'Anda belum memiliki pembimbing atau Dosen PA yang tercatat.', 'tautan' => [$this->rute('Dosen & jadwal', 'mahasiswa.dosen')]];
        }

        return $this->kartuKontak($daftar->values(), $m);
    }

    /**
     * Kontak & media sosial prodi ("ig informatika apa?", "website prodi", "email prodi").
     *
     * @param  list<string>  $k
     * @return array{teks: string, tautan: list<array{0: string, 1: string}>}|null
     */
    protected function kontakProdi(string $rapi, array $k, ?User $user): ?array
    {
        $medsos = $this->ada($k, 'instagram', 'website', 'youtube', 'facebook', 'medsos', 'tiktok', 'twitter');
        $umum = $this->ada($k, 'email', 'telepon', 'nomor', 'kontak', 'alamat', 'hubungi', 'wa', 'hp', 'kantor', 'ruang', 'lokasi')
            && $this->ada($k, 'prodi', 'staf', 'admin', 'tu', 'kantor');
        if ((! $medsos && ! $umum) || $this->ada($k, 'dosen', 'pembimbing', 'bimbing', 'pu', 'pp', 'pa', 'wali')) {
            return null;
        }
        $baris = [];
        $tautan = [];
        if ($ig = KontakProdi::instagram()) {
            $baris[] = "Instagram: {$ig[0]}";
            $tautan[] = ['Instagram', $ig[1]];
        }
        if ($web = KontakProdi::website()) {
            $baris[] = "Website: {$web[0]}";
            $tautan[] = ['Website', $web[1]];
        }
        if ($email = pengaturan('prodi.email')) {
            $baris[] = "Email: {$email}";
            $tautan[] = ['Email prodi', 'mailto:'.$email];
        }
        if ($tel = pengaturan('prodi.telepon')) {
            $baris[] = "Telepon/WA: {$tel}";
            if ($wa = KontakProdi::wa()) {
                $tautan[] = ['WhatsApp prodi', 'https://wa.me/'.$wa];
            }
        }
        if ($alamat = pengaturan('prodi.alamat')) {
            $baris[] = "Alamat: {$alamat}";
        }
        $diminta = match (true) {
            $this->ada($k, 'instagram') => ['Instagram', (bool) KontakProdi::instagram()],
            $this->ada($k, 'website') => ['Website', (bool) KontakProdi::website()],
            $this->ada($k, 'youtube') => ['YouTube', false],
            $this->ada($k, 'facebook') => ['Facebook', false],
            $this->ada($k, 'tiktok', 'twitter') => ['Akun itu', false],
            default => null,
        };
        $pembuka = $diminta && ! $diminta[1] ? "{$diminta[0]} prodi belum dicantumkan di SIMTAMA. Kontak yang tersedia:" : 'Kontak Prodi '.pengaturan('prodi.nama').':';
        if (! $baris) {
            return ['teks' => 'Kontak prodi belum dicantumkan di SIMTAMA. Silakan datang ke ruang Staf Prodi pada hari kerja.', 'tautan' => []];
        }

        return ['teks' => $pembuka."\n".implode("\n", $baris), 'tautan' => $tautan];
    }

    /** @return array{teks: string, tautan: list<array{0: string, 1: string}>} */
    protected function kartuKontak(Collection $daftar, ?Mahasiswa $m): array
    {
        $tautan = [];
        $teks = $daftar->take(5)->map(function ($r) use ($m, &$tautan) {
            $d = $r['dosen'];
            $t = $this->kontak->tautan($d, $m);
            $pendek = Str::of($d->nama)->explode(' ')->first();
            foreach (['wa' => 'WhatsApp', 'email' => 'Email'] as $kanal => $label) {
                if (isset($t[$kanal])) {
                    $tautan[] = ["{$label} {$pendek}", $t[$kanal]];
                }
            }
            $cara = array_map(fn ($kanal) => $kanal === 'wa' ? 'WhatsApp' : 'email', array_keys($t));

            return '• '.$d->nama_lengkap.($r['peran'] ? ' ('.implode(', ', $r['peran']).')' : '').': '
                .($cara ? 'lewat '.implode(' atau ', $cara) : 'belum mencantumkan kontak')
                .($d->kontak_jam ? ", {$d->kontak_jam}" : '').($d->sedangCuti() ? ' (sedang tidak tersedia)' : '');
        })->implode("\n");
        if ($m) {
            $tautan[] = $this->rute('Jadwal & kontak lengkap', 'mahasiswa.dosen');
        }

        return ['teks' => $teks, 'tautan' => array_slice($tautan, 0, 7)];
    }

    /** Dosen aktif yang namanya disebut (kata ≥ 3 huruf yang sama dengan bagian nama). @param list<string> $k */
    protected function dosenDisebut(array $k): Collection
    {
        $kata = array_diff(array_filter($k, fn ($w) => strlen($w) >= 3 && ! ctype_digit($w)), self::KOSAKATA, ['dosen', 'nomor', 'kontak', 'pak', 'ibu']);
        if (! $kata) {
            return collect();
        }

        return Dosen::query()->aktif()->with('user')->get()->filter(function (Dosen $d) use ($kata) {
            $bagian = preg_split('/[^a-z]+/', Str::lower(Str::ascii(Str::before($d->nama, ','))), -1, PREG_SPLIT_NO_EMPTY) ?: [];

            return (bool) array_intersect($kata, array_filter($bagian, fn ($b) => strlen($b) >= 3));
        })->values();
    }

    /**
     * Ide judul: tawaran dosen yang masih terbuka + contoh arsip, diurutkan menurut topik bila disebut.
     *
     * @param  list<string>  $k
     * @return array{teks: string, tautan: list<array{0: string, 1: string}>}|null
     */
    protected function ideJudul(string $rapi, array $k, ?User $user): ?array
    {
        if (! $this->ada($k, 'judul', 'topik', 'tema') || ! $this->ada($k, 'kasih', 'beri', 'berikan', 'kasi', 'rekomendasi', 'rekomendasikan', 'saran', 'sarankan', 'usul', 'usulkan', 'ide', 'contoh', 'cari', 'carikan', 'butuh', 'bingung', 'referensi', 'inspirasi', 'bagus', 'menarik')
            || $this->ada($k, 'ganti', 'ubah', 'ajukan', 'aju', 'mirip', 'tolak', 'revisi', 'syarat', 'daftar')) {
            return null;
        }
        $topik = array_values(array_diff(TeksIndonesia::token($rapi), array_map(fn ($w) => TeksIndonesia::dasar($w), self::BUKAN_TOPIK), self::BUKAN_TOPIK));

        $tawaran = TawaranJudul::query()->tampil()->with('dosen')->withCount(['minat as terpilih_count' => fn ($q) => $q->where('status', 'dipilih')])->latest('id')->limit(200)->get()
            ->reject(fn (TawaranJudul $t) => $t->penuh());
        $arsip = ArsipController::query()->latest('tgl_lulus')->limit(300)->get();
        $tok = fn ($x) => $x->token !== null ? TeksIndonesia::dariTeks($x->token) : TeksIndonesia::token($x->judul);

        if ($topik) {
            $idf = TeksIndonesia::idf($tawaran->map($tok)->concat($arsip->map($tok))->push($topik));
            $q = TeksIndonesia::vektor($topik, $idf);
            $skor = fn ($x) => TeksIndonesia::cosine($q, TeksIndonesia::vektor($tok($x), $idf));
            $tawaran = $tawaran->map(fn ($t) => [$t, $skor($t)])->filter(fn ($r) => $r[1] > 0)->sortByDesc(1)->pluck(0);
            $arsip = $arsip->map(fn ($a) => [$a, $skor($a)])->filter(fn ($r) => $r[1] > 0)->sortByDesc(1)->pluck(0);
        }
        $topikTeks = $topik ? ' tentang "'.implode(' ', $topik).'"' : '';
        $baris = [];
        if ($tawaran->isNotEmpty()) {
            $baris[] = "Judul tawaran dosen yang masih terbuka{$topikTeks}:";
            foreach ($tawaran->take(5) as $t) {
                $baris[] = '• '.$t->judul.' (dosen: '.$t->dosen?->nama_lengkap.')';
            }
        }
        if ($arsip->isNotEmpty()) {
            $baris[] = ($baris ? "\n" : '')."Contoh judul dari arsip skripsi{$topikTeks}:";
            foreach ($arsip->take(3) as $a) {
                $baris[] = '• '.$a->judul;
            }
        }
        if (! $baris) {
            $baris[] = $topik ? "Belum ada tawaran dosen atau arsip skripsi{$topikTeks}. Coba kata lain, atau diskusikan dengan calon pembimbing." : 'Belum ada tawaran judul dari dosen saat ini. Lihat arsip skripsi untuk inspirasi, atau diskusikan dengan calon pembimbing.';
        }
        $baris[] = "\nJudul tetap diajukan dan disetujui Koordinator Skripsi.";
        $tautan = [];
        if ($user?->mahasiswa && Route::has('mahasiswa.tawaran')) {
            $tautan[] = ['Judul tawaran', route('mahasiswa.tawaran')];
        }
        if (Route::has('arsip')) {
            $tautan[] = ['Arsip skripsi', route('arsip', $topik ? ['q' => implode(' ', $topik)] : [])];
        }

        return ['teks' => implode("\n", $baris), 'tautan' => $tautan];
    }

    /** @return Collection<int, array{faq: Faq, skor: float}> urut menurun */
    public function cariFaq(string $tanya, bool $publik = false): Collection
    {
        $faq = Faq::query()->where('aktif', true)->when($publik, fn ($q) => $q->where('publik', true))->get();
        if ($faq->isEmpty()) {
            return collect();
        }
        $token = fn (string $t) => array_values(array_merge(array_diff(TeksIndonesia::token($t), self::KATA_TANYA),
            array_intersect(preg_split('/[^a-z0-9]+/', Str::lower(Str::ascii($t)), -1, PREG_SPLIT_NO_EMPTY) ?: [], self::KATA_PENDEK)));
        $kalimat = $faq->mapWithKeys(fn (Faq $f) => [$f->id => array_map($token, $f->kalimat())]);
        $idf = TeksIndonesia::idf($kalimat->flatten(1));
        $q = TeksIndonesia::vektor($token($tanya), $idf);
        if (! $q) {
            return collect();
        }

        return $faq->map(fn (Faq $f) => ['faq' => $f, 'skor' => max(array_map(fn ($t) => TeksIndonesia::cosine($q, TeksIndonesia::vektor($t, $idf)), $kalimat[$f->id]) ?: [0])])
            ->sortByDesc('skor')->values();
    }

    /** @param list<string> $k kata asli + kata dasar */
    protected function ada(array $k, string ...$cari): bool
    {
        return (bool) array_intersect($k, $cari);
    }

    /**
     * Status pribadi mahasiswa dari data.
     *
     * @param  list<string>  $k
     * @return array{teks: string, tautan: list<array{0: string, 1: string}>}|null
     */
    protected function statusPribadi(Mahasiswa $m, array $k): ?array
    {
        $s = $m->skripsiAktif;
        $saya = $this->ada($k, 'saya', 'aku', 'ku', 'gue', 'gw', 'sy', 'akun');
        $jenis = match (true) {
            $this->ada($k, 'sempro', 'proposal') => JenisUjian::Sempro,
            $this->ada($k, 'semhas', 'hasil') => JenisUjian::Semhas,
            $this->ada($k, 'sidang') => JenisUjian::Sidang,
            default => null,
        };

        // "aku kurang apa untuk sempro" / "syarat saya" / "bisa daftar belum"
        if (($this->ada($k, 'kurang', 'belum', 'bisa', 'boleh') || ($saya && $this->ada($k, 'syarat'))) && ($jenis || $this->ada($k, 'daftar', 'ujian', 'seminar', 'syarat'))) {
            if (! $s) {
                return ['teks' => "Anda belum punya skripsi aktif. Langkah berikutnya: lulus Kompre, lalu ajukan judul dan usulan pembimbing.\nStatus Kompre: ".($m->lulusKompre() ? 'sudah lulus ✓' : 'belum lulus ✗'),
                    'tautan' => [$this->rute('Ajukan judul', 'mahasiswa.skripsi'), $this->rute('Kompre', 'mahasiswa.kompre')]];
            }
            $jenis ??= $this->ujian->jenisUntuk($s);
            $periode = Periode::ujianDibuka() ?? Periode::ujianBerikutnya();
            $cek = $this->ujian->cek($m, $jenis);
            $hambatan = $this->ujian->hambatan($m, $jenis, $periode);
            $baris = array_map(fn ($c) => ($c[1] ? '✓ ' : '✗ ').$c[0].($c[2] ? " ({$c[2]})" : ''), $cek);
            $kurang = count(array_filter($cek, fn ($c) => ! $c[1]));
            $pembuka = $kurang ? "Untuk {$jenis->label()} masih kurang {$kurang} syarat:" : ($hambatan ? "Syarat utama {$jenis->label()} sudah terpenuhi, tetapi:" : "Semua syarat {$jenis->label()} terpenuhi. Anda bisa mendaftar saat periode dibuka.");
            $catatan = $kurang ? '' : implode("\n", array_map(fn ($h) => '• '.$h, $hambatan));

            return ['teks' => trim($pembuka."\n".implode("\n", $baris)."\n".$catatan), 'tautan' => [$this->rute('Buka Seminar & sidang', 'mahasiswa.ujian')]];
        }

        // Batas revisi
        if ($this->ada($k, 'revisi') && ($saya || $this->ada($k, 'batas', 'kapan', 'sampai', 'tenggat', 'deadline'))) {
            $u = $s ? Ujian::query()->where('skripsi_id', $s->id)->where('status', StatusUjian::Selesai)->whereIn('hasil', [HasilUjian::Minor, HasilUjian::Major])->latest('id')->first() : null;
            if (! $u) {
                return ['teks' => 'Anda tidak sedang dalam masa revisi seminar/sidang.', 'tautan' => []];
            }
            $sisa = $u->batas_revisi ? (int) today()->diffInDays($u->batas_revisi, false) : null;

            return ['teks' => "Revisi {$u->jenis->label()} ({$u->hasil->label()})".($u->batas_revisi ? ' paling lambat '.$u->batas_revisi->translatedFormat('l, j F Y').($sisa >= 0 ? " ({$sisa} hari lagi)." : ' (sudah lewat).') : '.').' Revisi diperiksa PU dan PP.',
                'tautan' => [$this->rute('Unggah revisi', 'mahasiswa.ujian')]];
        }

        // Tahap skripsi
        if ($this->ada($k, 'tahap', 'posisi', 'progres', 'progress', 'status') && ! $this->ada($k, 'kompre')) {
            if (! $s) {
                return ['teks' => 'Anda belum punya skripsi aktif. Status Kompre: '.($m->lulusKompre() ? 'sudah lulus.' : 'belum lulus.'), 'tautan' => [$this->rute('Skripsi & judul', 'mahasiswa.skripsi')]];
            }
            $pb = $s->pembimbingAktif()->with('dosen')->get()->map(fn ($p) => strtoupper($p->peran).': '.$p->dosen->nama_lengkap)->implode("\n");

            return ['teks' => "Judul: {$s->judul}\nJalur: {$s->jalur->label()}\nTahap sekarang: {$s->tahap->label()}\n{$pb}\nBerikutnya: ".$this->ujian->jenisUntuk($s)->label().'.',
                'tautan' => [$this->rute('Skripsi & judul', 'mahasiswa.skripsi'), $this->rute('Seminar & sidang', 'mahasiswa.ujian')]];
        }

        // Pembimbing & jadwal bimbingan
        if ($this->ada($k, 'bimbing', 'pembimbing', 'pa', 'wali') && ($saya || $this->ada($k, 'jadwal', 'siapa', 'kontak', 'hubung', 'temu'))) {
            $daftar = $this->kontak->dosenSaya($m);
            if ($daftar->isEmpty()) {
                return ['teks' => 'Anda belum memiliki pembimbing atau Dosen PA yang tercatat.', 'tautan' => []];
            }
            $teks = $daftar->map(function ($r) {
                $d = $r['dosen'];
                $jadwal = $d->jadwalBimbingan->map(fn ($j) => $j->hariLabel().' '.$j->jam().($j->tempat ? ' di '.$j->tempat : ''))->implode('; ');

                return '• '.$d->nama_lengkap.($r['peran'] ? ' ('.implode(', ', $r['peran']).')' : '').': '.($jadwal ?: 'jadwal belum diisi').($d->sedangCuti() ? ' (sedang tidak tersedia)' : '');
            })->implode("\n");

            return ['teks' => $teks, 'tautan' => [$this->rute('Kontak & jadwal lengkap', 'mahasiswa.dosen')]];
        }

        // Periode pendaftaran
        if ($this->ada($k, 'periode', 'buka', 'tutup') || ($this->ada($k, 'kapan') && $this->ada($k, 'daftar'))) {
            $baris = [];
            foreach ([['ujian', 'Sempro/Semhas/Sidang'], ['kompre', 'Kompre']] as [$j, $label]) {
                $buka = $j === 'ujian' ? Periode::ujianDibuka() : Periode::kompreDibuka();
                $next = $j === 'ujian' ? Periode::ujianBerikutnya() : Periode::kompreBerikutnya();
                $baris[] = $buka
                    ? "{$label}: sedang dibuka sampai ".$buka->tutup->translatedFormat('j F Y').'.'
                    : ($next ? "{$label}: berikutnya ".$next->buka->translatedFormat('j').'–'.$next->tutup->translatedFormat('j F Y').'.' : "{$label}: belum dijadwalkan.");
            }

            return ['teks' => implode("\n", $baris), 'tautan' => [$this->rute('Seminar & sidang', 'mahasiswa.ujian')]];
        }

        // Status Kompre
        if ($this->ada($k, 'kompre', 'komprehensif') && ($saya || $this->ada($k, 'status', 'nilai', 'lulus'))) {
            $k1 = $m->kompre()->latest('id')->first();

            return ['teks' => $m->lulusKompre() ? 'Anda sudah lulus Kompre ✓' : ($k1 ? 'Pendaftaran Kompre terakhir: '.($k1->status?->label() ?? $k1->status).'.' : 'Anda belum mendaftar Kompre.'),
                'tautan' => [$this->rute('Kompre', 'mahasiswa.kompre')]];
        }

        return null;
    }

    /**
     * @param  list<string>  $kata  kata asli
     * @param  list<string>  $k  kata asli + kata dasar
     * @return array{teks: string, tautan: list<array{0: string, 1: string}>}|null
     */
    protected function navigasi(array $kata, array $k, User $user): ?array
    {
        if (! $this->ada($kata, 'mana', 'dimana', 'halaman', 'menu', 'unggah', 'upload', 'buka', 'cara', 'isi', 'lihat', 'cek', 'ganti', 'ubah')) {
            return null;
        }
        $mhs = (bool) $user->mahasiswa;
        foreach (self::NAVIGASI as [$kunci, $label, $rute]) {
            if (! $this->ada($k, ...$kunci) || ! Route::has($rute) || (str_starts_with($rute, 'mahasiswa.') && ! $mhs)) {
                continue;
            }

            return ['teks' => "Silakan buka halaman {$label}.", 'tautan' => [[$label, route($rute)]]];
        }

        return null;
    }

    /** @return array{0: string, 1: string} */
    protected function rute(string $label, string $rute): array
    {
        return [$label, Route::has($rute) ? route($rute) : url('/')];
    }

    /** @param list<string> $dasar */
    protected function catat(string $tanya, array $dasar, ?User $user): void
    {
        $kunci = Str::limit(implode(' ', array_unique($dasar)) ?: Str::lower($tanya), 290, '');
        if ($kunci === '') {
            return;
        }
        $ada = TanyaTakTerjawab::query()->where('kunci', $kunci)->first();
        if ($ada) {
            $ada->update(['jumlah' => $ada->jumlah + 1, 'terakhir_at' => now(), 'pertanyaan' => $tanya]);
        } else {
            TanyaTakTerjawab::query()->create(['pertanyaan' => $tanya, 'kunci' => $kunci, 'user_id' => $user?->id, 'terakhir_at' => now()]);
        }
    }

    /** @return list<string> */
    public function saranAwal(?User $user): array
    {
        return $user?->mahasiswa ? self::SARAN_MAHASISWA : self::SARAN_UMUM;
    }
}
