<?php

namespace App\Services;

use App\Enums\HasilUjian;
use App\Enums\Izin;
use App\Enums\JenisUjian;
use App\Enums\Peran;
use App\Enums\StatusUjian;
use App\Http\Controllers\Publik\ArsipController;
use App\Models\AsistenLog;
use App\Models\Dosen;
use App\Models\Faq;
use App\Models\Mahasiswa;
use App\Models\Panduan;
use App\Models\Periode;
use App\Models\TanyaTakTerjawab;
use App\Models\TawaranJudul;
use App\Models\Ujian;
use App\Models\User;
use App\Support\AkunTerdata;
use App\Support\KontakProdi;
use App\Support\RapikanTanya;
use App\Support\TeksIndonesia;
use App\Support\Tur;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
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

    /** Di antara ini dan COCOK: dijawab dengan awalan "Mungkin maksud kamu". */
    public const MUNGKIN_JAWAB = 0.3;

    public const MUNGKIN = 0.2;

    /** Bobot skor FAQ: kemiripan kata (TF-IDF) + kemiripan huruf (trigram); gabungan semua kalimat satu FAQ sedikit diturunkan. */
    public const BOBOT_KATA = 0.7;

    public const BOBOT_HURUF = 0.3;

    public const BOBOT_GABUNG = 0.9;

    /** Kata yang dipakai aturan asisten (ikut jadi kosakata koreksi salah ketik). */
    public const KOSAKATA = [
        'saya', 'kurang', 'belum', 'sudah', 'bisa', 'boleh', 'syarat', 'daftar', 'ujian', 'seminar', 'sempro', 'proposal', 'semhas', 'hasil', 'sidang', 'revisi',
        'batas', 'kapan', 'sampai', 'tahap', 'posisi', 'progres', 'status', 'bimbingan', 'pembimbing', 'jadwal', 'siapa', 'kontak', 'hubungi', 'temu', 'periode',
        'buka', 'tutup', 'kompre', 'komprehensif', 'nilai', 'lulus', 'nomor', 'dosen', 'telepon', 'email', 'whatsapp', 'skripsi', 'ikut', 'mulai', 'sks', 'ipk',
        'koordinator', 'kaprodi', 'dimana', 'halaman', 'menu', 'unggah', 'lihat', 'ganti', 'ubah', 'cara', 'transkrip', 'artikel', 'jurnal', 'judul', 'tawaran',
        'berkas', 'naskah', 'foto', 'sandi', 'password', 'profil', 'notifikasi', 'akademik', 'topik', 'tema', 'rekomendasi', 'saran', 'contoh', 'kasih', 'berikan',
        'tentang', 'bidang', 'berapa', 'bagaimana', 'apa', 'publikasi', 'prodi', 'instagram', 'website', 'youtube', 'facebook', 'medsos', 'alamat', 'staf', 'reguler', 'jalur', 'penguji', 'audiens', 'toefl', 'turnitin', 'minor', 'major', 'ulang',
    ];

    /** Topik untuk percakapan lanjutan (urutan = prioritas). */
    public const ENTITAS = ['kompre', 'sempro', 'semhas', 'sidang', 'publikasi', 'artikel', 'judul', 'revisi', 'bimbingan', 'pembimbing'];

    /** Kata tanya: tidak dihitung saat mencocokkan FAQ (jawaban wajib cocok minimal satu kata bermakna). */
    public const KATA_TANYA = ['apa', 'apakah', 'itu', 'ini', 'saja', 'aja', 'ada', 'kah', 'sih', 'ya', 'buat'];

    /** Kata yang ikut dihitung tetapi tidak cukup sendirian untuk menjawab ("kapan?"). */
    public const KATA_LEMAH = ['kapan', 'siapa', 'berapa', 'bagaimana', 'dimana', 'mana', 'kenapa', 'bisa', 'boleh', 'tidak', 'takbisa', 'sudah', 'belum', 'cara', 'harus', 'mau', 'ingin', 'tanya'];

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
        [['judul', 'proposal', 'skripsi'], 'Pengajuan judul', 'mahasiswa.skripsi'],
        [['tawar'], 'Judul tawaran', 'mahasiswa.tawaran'],
        [['kompre', 'komprehensif'], 'Kompre', 'mahasiswa.kompre'],
        [['revisi', 'berkas', 'sempro', 'semhas', 'sidang', 'seminar', 'naskah'], 'Seminar & sidang', 'mahasiswa.ujian'],
        [['kontak', 'jadwal', 'dosen', 'wa', 'whatsapp'], 'Dosen & jadwal', 'mahasiswa.dosen'],
        [['foto', 'sandi', 'password', 'profil', 'email'], 'Profil', 'profile.edit'],
        [['notifikasi'], 'Notifikasi', 'notifikasi.index'],
    ];

    /** Ambang kecocokan artikel Pusat Panduan untuk pertanyaan "cara …". */
    public const COCOK_PANDUAN = 0.35;

    /** Kata yang menandakan pertanyaan cara pakai. */
    public const KATA_CARA = ['cara', 'bagaimana', 'langkah', 'tutorial', 'panduan', 'tunjukkan', 'petunjuk', 'step', 'prosedur'];

    /** Aksi yang bisa ditanyakan "kenapa terkunci?" per halaman. */
    public const AKSI_HALAMAN = [
        'mahasiswa.kompre' => 'kompre', 'mahasiswa.skripsi' => 'judul', 'mahasiswa.tawaran' => 'judul', 'mahasiswa.bimbingan' => 'acc',
        'mahasiswa.artikel' => 'artikel', 'mahasiswa.akademik' => 'akademik', 'mahasiswa.ujian' => 'ujian',
    ];

    /** Halaman tempat percakapan terjadi (route aktif). */
    protected ?string $halaman = null;

    public function __construct(protected LayananUjian $ujian, protected LayananKontakDosen $kontak) {}

    /**
     * @param  array{tanya?: string, entitas?: string|null}  $konteks  pertanyaan sebelumnya (untuk "kalau semhas?", "syaratnya?")
     * @return array{teks: string, tautan: list<array{0: string, 1: string}>, saran: list<string>, jenis: string, konteks: array, log_id: int|null}
     */
    public function jawab(string $tanya, ?User $user = null, bool $catat = true, array $konteks = []): array
    {
        $tanya = trim(Str::limit($tanya, 300, ''));
        $this->halaman = $konteks['halaman'] ?? null;
        $rapi = RapikanTanya::rapikan($tanya, $this->kosakata());
        $j = null;
        if ($gabung = $this->lanjutan($rapi, $konteks)) {
            $j = $this->jawabInti($gabung, $user, false);
            $j = $j['jenis'] === 'tidak' ? null : $j;
            $dasarKonteks = $gabung;
        }
        $j ??= $this->jawabInti($tanya, $user, $catat);
        $rapiAkhir = $dasarKonteks ?? $rapi;

        // Tombol ke halaman mahasiswa hanya untuk akun mahasiswa.
        if (! $user?->mahasiswa) {
            $j['tautan'] = array_values(array_filter($j['tautan'], fn ($t) => ! str_starts_with($t[1], url('/mahasiswa/'))));
        }
        $j['tunjuk'] ??= null;
        $j['konteks'] = ['tanya' => $rapiAkhir, 'entitas' => $this->entitas($rapiAkhir) ?? ($konteks['entitas'] ?? null), 'halaman' => $this->halaman];
        $j['log_id'] = $catat ? AsistenLog::query()->create([
            'pertanyaan' => $tanya, 'jenis' => $j['jenis'], 'faq_id' => isset($j['faq']) ? Faq::query()->where('pertanyaan', $j['faq'])->value('id') : null, 'user_id' => $user?->id,
        ])->id : null;

        return $j;
    }

    /** Topik utama kalimat (jenis ujian dsb.) untuk percakapan lanjutan. */
    public function entitas(string $rapi): ?string
    {
        foreach (self::ENTITAS as $e) {
            if (preg_match('/\\b'.$e.'\\b/', $rapi)) {
                return $e;
            }
        }

        return null;
    }

    /** Pertanyaan lanjutan pendek digabung dengan pertanyaan sebelumnya. */
    protected function lanjutan(string $rapi, array $konteks): ?string
    {
        $lalu = $konteks['tanya'] ?? null;
        $kata = preg_split('/\\s+/', $rapi, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        if (! $lalu || ! $kata || count($kata) > 4) {
            return null;
        }
        $penghubung = ['kalau', 'terus', 'lalu', 'trus', 'kemudian', 'gimana', 'bagaimana', 'dengan', 'untuk', 'yang', 'kalo', 'nah', 'oh', 'oke', 'kak'];
        $inti = array_values(array_diff($kata, $penghubung));
        $baru = $this->entitas($rapi);
        $lama = $konteks['entitas'] ?? $this->entitas($lalu);
        // "kalau semhas?" → pertanyaan lalu dengan topik diganti.
        if ($baru && $lama && $baru !== $lama && count($inti) <= 2) {
            return trim(preg_replace('/\\b'.$lama.'\\b/', $baru, $lalu).(count($inti) > 1 ? ' '.implode(' ', array_diff($inti, [$baru])) : ''));
        }
        // "syaratnya?", "berkasnya?", "kapan?" → kata itu + topik lalu.
        if (! $baru && $lama && count($inti) <= 2 && (array_intersect($kata, $penghubung) || count($kata) <= 2)) {
            return implode(' ', $inti ?: $kata).' '.$lama;
        }

        return null;
    }

    /** @return array{teks: string, tautan: list<array{0: string, 1: string}>, saran: list<string>, jenis: string} */
    protected function jawabInti(string $tanya, ?User $user = null, bool $catat = true): array
    {
        $mhs = $user?->mahasiswa;
        if ($j = $this->obrolan($tanya, $user)) {
            return $j + ['jenis' => 'obrolan', 'tautan' => []];
        }

        $this->tanyaAsli = $tanya;
        $rapi = RapikanTanya::rapikan($tanya, $this->kosakata());
        $kata = preg_split('/\s+/', $rapi, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $dasar = TeksIndonesia::token($rapi);
        $semua = array_values(array_unique(array_merge($kata, $dasar)));

        foreach (['belumTerdata', 'terkunci', 'tunjukkanHalaman', 'laporMasalah', 'kelayakan', 'kontakProdi', 'kontak', 'ideJudul', 'peranLain', 'cariMahasiswa'] as $aturan) {
            if ($j = $this->{$aturan}($rapi, $semua, $user)) {
                return $j + ['jenis' => 'status', 'saran' => []];
            }
        }

        if ($mhs && ($j = $this->statusPribadi($mhs, $semua))) {
            return $j + ['jenis' => 'status', 'saran' => []];
        }

        // Pertanyaan cara pakai: artikel Pusat Panduan (langkah + tombol halaman + Tunjukkan).
        $panduan = $user ? $this->cariPanduan($rapi, $user) : null;
        $minta = (bool) array_intersect($semua, self::KATA_CARA);
        $faq = $this->cariFaq($rapi, $user === null);
        $skorFaq = $faq[0]['skor'] ?? 0;
        if ($panduan && (($minta && $panduan['skor'] >= self::COCOK_PANDUAN && ($skorFaq < self::COCOK || in_array('tunjukkan', $semua, true) || in_array('panduan', $semua, true)))
            || ($skorFaq < self::MUNGKIN_JAWAB && $panduan['skor'] >= self::COCOK_PANDUAN))) {
            return $this->jawabPanduan($panduan['panduan']);
        }
        if ($faq->isNotEmpty() && $faq[0]['skor'] >= self::MUNGKIN_JAWAB) {
            $f = $faq[0]['faq'];
            $yakin = $faq[0]['skor'] >= self::COCOK;
            if ($catat) {
                DB::table('faq')->where('id', $f->id)->increment('dipakai'); // tanpa updated_at: FAQ bawaan tetap dianggap belum diubah staf
                if (! $yakin) {
                    $this->catat($tanya, $dasar, $user);
                }
            }

            $tambahan = $panduan && $minta && $panduan['skor'] >= self::COCOK_PANDUAN ? $panduan['panduan'] : null;

            return ['teks' => ($yakin ? '' : "Mungkin maksud kamu: \"{$f->pertanyaan}\"\n").$f->jawabanTampil(),
                'tautan' => array_values(array_filter([$user ? $f->tautan() : null, $tambahan ? ['Panduan langkah demi langkah', route('panduan.show', $tambahan)] : null])),
                'tunjuk' => $tambahan ? $this->tunjuk($tambahan) : null,
                'saran' => $yakin ? [] : $faq->slice(1)->filter(fn ($r) => $r['skor'] >= self::MUNGKIN)->take(2)->map(fn ($r) => $r['faq']->pertanyaan)->values()->all(),
                'jenis' => 'faq', 'faq' => $f->pertanyaan];
        }

        if ($user && ($nav = $this->navigasi($kata, $semua, $user))) {
            return $nav + ['jenis' => 'navigasi', 'saran' => []];
        }

        if ($catat) {
            $this->catat($tanya, $dasar, $user);
        }

        return [
            'teks' => 'Maaf, aku belum paham pertanyaan itu. Mungkin maksud kamu salah satu ini? Pertanyaanmu juga sudah kucatat untuk Staf Prodi.',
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
            return ['teks' => 'Aku Asisten SIMTAMA, penjawab otomatis untuk pertanyaan seputar skripsi Informatika UNIB: syarat, jadwal, tahap, pembimbing, sampai kelulusan. Bila ada yang belum bisa kujawab, pertanyaanmu dicatat untuk Staf Prodi.', 'saran' => $saran];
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

            return ['teks' => "Selamat {$waktu}".($nama ? ", {$nama}" : '').'! Aku Asisten SIMTAMA. Silakan tanya seputar skripsi, misalnya:', 'saran' => $saran];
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
                return ['teks' => 'Data SKS kamu belum tercatat. Isi data akademik dan transkrip dulu, lalu disahkan Dosen PA.', 'tautan' => [$this->rute('Data akademik', 'mahasiswa.akademik')]];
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
            $baris[] = $kurang ? "Untuk {$tujuan} minimal {$min} SKS; ".(isset($sendiri) ? 'SKS kamu ' : '')."{$sks} SKS berarti kurang ".($min - $sks).' SKS.'
                : "Dari sisi SKS sudah cukup ({$sks} ≥ {$min} SKS untuk {$tujuan}).";
        }
        if ($ipk !== null && $kunci === 'kompre.sks_min') {
            $minIpk = (float) pengaturan('kompre.ipk_min');
            $kurang = $kurang || $ipk < $minIpk;
            $baris[] = $ipk < $minIpk ? 'IPK minimal '.number_format($minIpk, 2).', IPK '.number_format($ipk, 2).' belum memenuhi.' : 'IPK '.number_format($ipk, 2).' memenuhi (min. '.number_format($minIpk, 2).').';
        }
        $lanjut = match ($kunci) {
            'kompre.sks_min' => 'Syarat lain: tidak ada nilai D/E. Kompre didaftarkan tiap akhir bulan. Kompre tidak wajib sebelum pengajuan judul, Sempro, atau Semhas, tetapi wajib lulus sebelum mendaftar Sidang.',
            'sempro.sks_min' => 'Syarat lain: minimal '.pengaturan('bimbingan.min_log').' log bimbingan disetujui, ACC proposal, dan berkas lengkap. Kompre bukan syarat Sempro; Kompre wajib lulus sebelum Sidang.',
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
                return ['teks' => 'Kontak '.$nama->first()->nama_lengkap.' hanya tampil untuk mahasiswa bimbingannya. Kamu bisa melihat kontak pembimbing, Dosen PA, dan koordinator kamu.', 'tautan' => [$this->rute('Dosen & jadwal', 'mahasiswa.dosen')]];
            }
        }
        if ($daftar->isEmpty()) {
            return ['teks' => $peranDisebut ? 'kamu belum memiliki dosen dengan peran itu.' : 'kamu belum memiliki pembimbing atau Dosen PA yang tercatat.', 'tautan' => [$this->rute('Dosen & jadwal', 'mahasiswa.dosen')]];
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
        $kosakata = $this->kosakata();
        $siap = fn (string $t) => $this->tokenFaq(RapikanTanya::rapikan($t, $kosakata));
        $kalimat = $faq->mapWithKeys(fn (Faq $f) => [$f->id => array_map($siap, $f->kalimat())]);
        $idf = TeksIndonesia::idf($kalimat->flatten(1));
        $tq = $this->tokenFaq($tanya);
        $q = TeksIndonesia::vektor($tq, $idf);
        if (! $q || ! array_diff($tq, self::KATA_LEMAH)) {
            return collect();
        }
        $triQ = self::trigram($tq);
        // Kata yang sama sekali tidak dikenal FAQ ("jadwal kereta") menurunkan keyakinan.
        $kenal = count(array_filter(array_unique($tq), fn ($t) => isset($idf[$t])));
        $cakupan = $kenal / max(1, count(array_unique($tq)));
        $faktor = $cakupan >= 0.6 ? 1.0 : ($cakupan >= 0.5 ? 0.85 : 0.6);

        return $faq->map(function (Faq $f) use ($kalimat, $idf, $q, $triQ, $faktor) {
            $per = array_map(fn ($t) => self::BOBOT_KATA * TeksIndonesia::cosine($q, TeksIndonesia::vektor($t, $idf)) + self::BOBOT_HURUF * self::dice($triQ, self::trigram($t)), $kalimat[$f->id]);
            $gabung = array_merge(...$kalimat[$f->id]);
            $semua = self::BOBOT_KATA * TeksIndonesia::cosine($q, TeksIndonesia::vektor($gabung, $idf)) + self::BOBOT_HURUF * self::dice($triQ, self::trigram($gabung));

            return ['faq' => $f, 'skor' => $faktor * max(max($per ?: [0]), self::BOBOT_GABUNG * $semua)];
        })->sortByDesc('skor')->values();
    }

    /** Token pencocokan FAQ: kata dasar tanpa kata tanya + singkatan pendek bermakna. @return list<string> */
    protected function tokenFaq(string $t): array
    {
        return array_values(array_merge(array_diff(TeksIndonesia::token($t), self::KATA_TANYA),
            array_intersect(preg_split('/[^a-z0-9]+/', Str::lower(Str::ascii($t)), -1, PREG_SPLIT_NO_EMPTY) ?: [], self::KATA_PENDEK)));
    }

    /** Trigram huruf per kata (dengan batas kata), tahan salah ketik. @param list<string> $token @return array<string, true> */
    protected static function trigram(array $token): array
    {
        $hasil = [];
        foreach (array_unique($token) as $k) {
            $k = " {$k} ";
            for ($i = 0, $n = strlen($k) - 2; $i < $n; $i++) {
                $hasil[substr($k, $i, 3)] = true;
            }
        }

        return $hasil;
    }

    /** @param array<string, true> $a @param array<string, true> $b */
    protected static function dice(array $a, array $b): float
    {
        return $a && $b ? 2 * count(array_intersect_key($a, $b)) / (count($a) + count($b)) : 0.0;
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
                return ['teks' => "Kamu belum punya skripsi aktif. Kamu dapat mengajukan judul dan usulan pembimbing tanpa menunggu lulus Kompre. Kompre wajib lulus sebelum mendaftar Sidang.\nStatus Kompre: ".($m->lulusKompre() ? 'sudah lulus ✓' : 'belum lulus ✗'),
                    'tautan' => [$this->rute('Ajukan judul', 'mahasiswa.skripsi'), $this->rute('Kompre', 'mahasiswa.kompre')]];
            }
            $jenis ??= $this->ujian->jenisUntuk($s);
            $periode = Periode::ujianDibuka() ?? Periode::ujianBerikutnya();
            $cek = $this->ujian->cek($m, $jenis);
            $hambatan = $this->ujian->hambatan($m, $jenis, $periode);
            $baris = array_map(fn ($c) => ($c[1] ? '✓ ' : '✗ ').$c[0].($c[2] ? " ({$c[2]})" : ''), $cek);
            $kurang = count(array_filter($cek, fn ($c) => ! $c[1]));
            $pembuka = $kurang ? "Untuk {$jenis->label()} masih kurang {$kurang} syarat:" : ($hambatan ? "Syarat utama {$jenis->label()} sudah terpenuhi, tetapi:" : "Semua syarat {$jenis->label()} terpenuhi. Kamu bisa mendaftar saat periode dibuka.");
            $catatan = $kurang ? '' : implode("\n", array_map(fn ($h) => '• '.$h, $hambatan));

            return ['teks' => trim($pembuka."\n".implode("\n", $baris)."\n".$catatan), 'tautan' => [$this->rute('Buka Seminar & sidang', 'mahasiswa.ujian')]];
        }

        // Batas revisi
        if ($this->ada($k, 'revisi') && ($saya || $this->ada($k, 'batas', 'kapan', 'sampai', 'tenggat', 'deadline'))) {
            $u = $s ? Ujian::query()->where('skripsi_id', $s->id)->where('status', StatusUjian::Selesai)->whereIn('hasil', [HasilUjian::Minor, HasilUjian::Major])->latest('id')->first() : null;
            if (! $u) {
                return ['teks' => 'kamu tidak sedang dalam masa revisi seminar/sidang.', 'tautan' => []];
            }
            $sisa = $u->batas_revisi ? (int) today()->diffInDays($u->batas_revisi, false) : null;

            return ['teks' => "Revisi {$u->jenis->label()} ({$u->hasil->label()})".($u->batas_revisi ? ' paling lambat '.$u->batas_revisi->translatedFormat('l, j F Y').($sisa >= 0 ? " ({$sisa} hari lagi)." : ' (sudah lewat).') : '.').' Revisi diperiksa PU dan PP.',
                'tautan' => [$this->rute('Unggah revisi', 'mahasiswa.ujian')]];
        }

        // Tahap skripsi
        if ($this->ada($k, 'tahap', 'posisi', 'progres', 'progress', 'status') && ! $this->ada($k, 'kompre')) {
            if (! $s) {
                return ['teks' => 'kamu belum punya skripsi aktif. Kamu dapat mengajukan judul tanpa menunggu Kompre; Kompre wajib lulus sebelum Sidang. Status Kompre: '.($m->lulusKompre() ? 'sudah lulus.' : 'belum lulus.'), 'tautan' => [$this->rute('Pengajuan judul', 'mahasiswa.skripsi')]];
            }
            $pb = $s->pembimbingAktif()->with('dosen')->get()->map(fn ($p) => strtoupper($p->peran).': '.$p->dosen->nama_lengkap)->implode("\n");

            return ['teks' => "Judul: {$s->judul}\nJalur: {$s->jalur->label()}\nTahap sekarang: {$s->tahap->label()}\n{$pb}\nBerikutnya: ".$this->ujian->jenisUntuk($s)->label().'.',
                'tautan' => [$this->rute('Pengajuan judul', 'mahasiswa.skripsi'), $this->rute('Seminar & sidang', 'mahasiswa.ujian')]];
        }

        // Pembimbing & jadwal bimbingan
        if ($this->ada($k, 'bimbing', 'pembimbing', 'pa', 'wali') && ($saya || $this->ada($k, 'jadwal', 'siapa', 'kontak', 'hubung', 'temu'))) {
            $daftar = $this->kontak->dosenSaya($m);
            if ($daftar->isEmpty()) {
                return ['teks' => 'kamu belum memiliki pembimbing atau Dosen PA yang tercatat.', 'tautan' => []];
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

            return ['teks' => $m->lulusKompre() ? 'kamu sudah lulus Kompre ✓' : ($k1 ? 'Pendaftaran Kompre terakhir: '.($k1->status?->label() ?? $k1->status).'.' : 'kamu belum mendaftar Kompre.'),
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
    public function saranAwal(?User $user, ?string $halaman = null): array
    {
        $umum = match (true) {
            (bool) $user?->mahasiswa => self::SARAN_MAHASISWA,
            (bool) $user?->dosen => ['Siapa mahasiswa bimbinganku?', 'Mahasiswa waliku', 'Bagaimana alur jalur publikasi?', 'Apa syarat Sidang?'],
            $user !== null && $user->can(Izin::LihatMaster->value) => ['Cek mahasiswa (ketik nama atau NPM)', 'Kapan periode pendaftaran berikutnya?', 'Apa syarat Sempro?', 'Bagaimana nilai akhir dihitung?'],
            default => self::SARAN_UMUM,
        };
        if (! $user || ! $halaman) {
            return $umum;
        }
        // Saran khusus halaman yang sedang dibuka dulu.
        $khusus = [];
        if ($user->mahasiswa && isset(self::AKSI_HALAMAN[$halaman])) {
            $khusus[] = 'Kenapa tombolnya terkunci?';
        }
        if (Tur::halaman($halaman)) {
            $khusus[] = 'Tunjukkan bagian halaman ini';
        }
        foreach (Panduan::untuk($user)->filter(fn ($p) => in_array($halaman, $p->halaman ?? [], true))->take(2) as $p) {
            $khusus[] = 'Cara '.Str::lcfirst($p->judul).'?';
        }

        return array_values(array_unique(array_slice([...$khusus, ...$umum], 0, 5)));
    }

    /** Nama peran untuk kalimat. */
    protected function namaPeran(User $u): string
    {
        $peran = $u->getRoleNames()->first();

        return $peran ? (Peran::tryFrom($peran)?->label() ?? $peran) : 'pengguna';
    }

    /**
     * Pertanyaan pribadi mahasiswa ("pembimbingku", "tahap skripsiku") dari akun bukan mahasiswa; dosen: daftar bimbingan/wali.
     *
     * @param  list<string>  $k
     * @return array{teks: string, tautan: list<array{0: string, 1: string}>}|null
     */
    /** Akun berperan Mahasiswa/Dosen tanpa data master: menu belum lengkap, arahkan ke staf prodi. */
    protected function belumTerdata(string $rapi, array $k, ?User $user): ?array
    {
        if (! $user || ! AkunTerdata::belum($user)) {
            return null;
        }
        $soalMenu = $this->ada($k, 'menu', 'kosong', 'sedikit', 'hilang', 'muncul', 'tampil', 'lengkap', 'data', 'terdata', 'fitur', 'halaman');
        $pribadi = $this->ada($k, 'saya', 'aku') && $this->ada($k, 'skripsi', 'judul', 'kompre', 'sempro', 'semhas', 'sidang', 'bimbing', 'bimbingan', 'pembimbing', 'tahap', 'akademik', 'jadwal', 'nilai', 'status');
        if (! $soalMenu && ! $pribadi) {
            return null;
        }
        $kontak = array_values(array_filter([
            ($wa = KontakProdi::wa()) ? ['WhatsApp prodi', 'https://wa.me/'.$wa] : null,
            ($email = pengaturan('prodi.email')) ? ['Email prodi', 'mailto:'.$email] : null,
        ]));

        return ['teks' => 'Data kamu belum lengkap di sistem, jadi menu kamu belum muncul semua. Hubungi staf prodi agar datamu dilengkapi; setelah itu menunya langsung tampil.', 'tautan' => $kontak];
    }

    protected function peranLain(string $rapi, array $k, ?User $user): ?array
    {
        if (! $user || $user->mahasiswa) {
            return null;
        }
        $d = $user->dosen;
        if ($d && $this->ada($k, 'bimbing', 'bimbingan', 'wali', 'pa') && $this->ada($k, 'mahasiswa', 'saya', 'siapa', 'daftar', 'berapa')) {
            $kelompok = $this->ada($k, 'wali', 'pa') && ! $this->ada($k, 'bimbing', 'bimbingan') ? 'wali' : ($this->ada($k, 'wali', 'pa') ? 'semua' : 'skripsi');
            $daftar = $this->kontak->mahasiswaBimbingan($d, $kelompok)->load('skripsiAktif');
            if ($daftar->isEmpty()) {
                return ['teks' => $kelompok === 'wali' ? 'Kamu belum memiliki mahasiswa wali yang aktif.' : 'Kamu belum memiliki mahasiswa bimbingan skripsi yang aktif.', 'tautan' => []];
            }
            $baris = $daftar->take(15)->map(fn ($m) => '• '.$m->nama.' ('.$m->nim.')'.($m->skripsiAktif ? ' – '.$m->skripsiAktif->tahap->label() : ''))->implode("\n");

            return ['teks' => ($kelompok === 'wali' ? 'Mahasiswa wali' : 'Mahasiswa bimbingan')." kamu ({$daftar->count()}):\n{$baris}".($daftar->count() > 15 ? "\n…dan lainnya." : ''),
                'tautan' => array_values(array_filter([Route::has('dosen.bimbingan') ? ['Bimbingan', route('dosen.bimbingan')] : null]))];
        }
        $pribadi = $this->ada($k, 'saya') && $this->ada($k, 'pembimbing', 'bimbing', 'tahap', 'skripsi', 'judul', 'revisi', 'sempro', 'semhas', 'sidang', 'kompre', 'pa', 'nilai', 'syarat', 'kurang', 'jadwal', 'ujian', 'transkrip', 'akademik');
        if (! $pribadi || ($d && $this->ada($k, 'jadwal', 'kontak'))) {
            return null;
        }
        $bisaCari = $user->can(Izin::LihatMaster->value) || $d;

        return ['teks' => 'Kamu masuk sebagai '.$this->namaPeran($user).', jadi tidak punya skripsi atau pembimbing sendiri.'.($bisaCari ? ' Mau cek mahasiswa tertentu? Ketik nama atau NPM-nya.' : ''), 'tautan' => []];
    }

    /**
     * Cari mahasiswa (nama/NPM) untuk staf/admin/koordinator (semua) dan dosen (bimbingan & wali sendiri).
     *
     * @param  list<string>  $k
     * @return array{teks: string, tautan: list<array{0: string, 1: string}>}|null
     */
    protected function cariMahasiswa(string $rapi, array $k, ?User $user): ?array
    {
        if (! $user || $user->mahasiswa || (! $user->dosen && ! $user->can(Izin::LihatMaster->value))) {
            return null;
        }
        $asli = Str::lower(Str::ascii($this->tanyaAsli));
        $npm = preg_match('/\\b(g\\d[a-z]\\d{6,7})\\b/', $asli, $m) ? strtoupper($m[1]) : null;
        $kata = array_values(array_diff(array_filter(preg_split('/[^a-z]+/', $asli, -1, PREG_SPLIT_NO_EMPTY) ?: [], fn ($w) => strlen($w) >= 3),
            ['mahasiswa', 'mhs', 'cek', 'cari', 'status', 'tahap', 'pembimbing', 'siapa', 'nama', 'npm', 'skripsi', 'data', 'info', 'tentang', 'yang', 'dong', 'tolong', 'gimana', 'bagaimana', 'sekarang', 'apa', 'dia']));
        $minta = $npm || $this->ada($k, 'mahasiswa', 'mhs', 'cek', 'cari', 'npm');
        if (! $npm && (! $minta || ! $kata)) {
            return null;
        }
        $q = Mahasiswa::query()->with(['skripsiAktif.pembimbingAktif.dosen', 'dosenPa']);
        if ($npm) {
            $q->where('nim', $npm);
        } else {
            foreach ($kata as $w) {
                $q->where('nama', 'like', '%'.$w.'%');
            }
        }
        if (! $user->can(Izin::LihatMaster->value) && ($d = $user->dosen)) {
            $ids = $this->kontak->mahasiswaBimbingan($d)->pluck('id');
            $q->whereIn('id', $ids);
        }
        $hasil = $q->limit(6)->get();
        if ($hasil->isEmpty()) {
            return ['teks' => 'Mahasiswa itu tidak ditemukan'.($user->can(Izin::LihatMaster->value) ? '.' : ' di antara mahasiswa bimbingan dan wali kamu.').' Coba ketik NPM lengkap.', 'tautan' => []];
        }
        $teks = $hasil->take(5)->map(function (Mahasiswa $m) {
            $s = $m->skripsiAktif;
            $pb = $s ? $s->pembimbingAktif->map(fn ($p) => strtoupper($p->peran).': '.$p->dosen?->nama_lengkap)->implode(', ') : '';

            return '• '.$m->nama.' ('.$m->nim.')'."\n  ".($s ? 'Tahap '.$s->tahap->label().', jalur '.$s->jalur->label().($pb ? "\n  {$pb}" : '') : 'Belum punya skripsi aktif.')
                .($m->dosenPa ? "\n  PA: ".$m->dosenPa->nama_lengkap : '');
        })->implode("\n");
        $tautan = $user->can(Izin::LihatMaster->value) && Route::has('master.mahasiswa') ? [['Data mahasiswa', route('master.mahasiswa', ['q' => $npm ?? implode(' ', $kata)])]] : [];

        return ['teks' => $teks, 'tautan' => $tautan];
    }

    /**
     * Artikel Pusat Panduan paling cocok untuk akun ini.
     *
     * @return array{panduan: Panduan, skor: float}|null
     */
    public function cariPanduan(string $rapi, User $user): ?array
    {
        $daftar = Panduan::untuk($user);
        $q = TeksIndonesia::token($rapi);
        $q = array_values(array_diff($q, ['cara', 'langkah', 'tutorial', 'panduan', 'tunjuk', 'petunjuk', 'bagaimana', 'saya', 'mau', 'ingin']));
        if ($daftar->isEmpty() || ! $q) {
            return null;
        }
        $dok = $daftar->mapWithKeys(fn (Panduan $p) => [$p->id => array_map(
            fn ($baris) => TeksIndonesia::token(RapikanTanya::rapikan($baris, [])),
            array_filter([$p->judul, ...preg_split('/\R/', (string) $p->variasi)], fn ($b) => trim($b) !== '')
        )]);
        $idf = TeksIndonesia::idf($dok->flatten(1)->all());
        $vq = TeksIndonesia::vektor($q, $idf);
        $terbaik = null;
        foreach ($daftar as $p) {
            $skor = 0.0;
            foreach ($dok[$p->id] as $t) {
                $skor = max($skor, TeksIndonesia::cosine($vq, TeksIndonesia::vektor($t, $idf)));
            }
            // Panduan untuk halaman yang sedang dibuka sedikit diutamakan.
            if ($this->halaman && in_array($this->halaman, $p->halaman ?? [], true)) {
                $skor *= 1.1;
            }
            if (! $terbaik || $skor > $terbaik['skor']) {
                $terbaik = ['panduan' => $p, 'skor' => $skor];
            }
        }

        return $terbaik;
    }

    /** @return array{teks: string, tautan: list<array{0: string, 1: string}>, saran: list<string>, jenis: string, tunjuk: ?array} */
    protected function jawabPanduan(Panduan $p): array
    {
        $langkah = array_slice($p->langkah(), 0, 7);
        $teks = $p->judul.($p->ringkasan ? "\n".Faq::isiAngka($p->ringkasan) : '')."\n".implode("\n", $langkah);

        return ['teks' => $teks, 'jenis' => 'panduan', 'saran' => [], 'tunjuk' => $this->tunjuk($p),
            'tautan' => array_values(array_filter([
                $p->urlHalaman() && $p->rute !== $this->halaman ? ['Buka halaman', $p->urlHalaman()] : null,
                ['Baca panduan', route('panduan.show', $p)],
            ]))];
    }

    /** Tombol "Tunjukkan": kunci tur + halaman tujuan. @return array{kunci: string, url: string, sini: bool}|null */
    protected function tunjuk(Panduan $p): ?array
    {
        if (! $p->tur || ! Tur::ada($p->tur)) {
            return null;
        }
        $rute = str_starts_with($p->tur, 'hal.') ? substr($p->tur, 4) : null;

        return ['kunci' => $p->tur, 'url' => (string) $p->urlTunjukkan(), 'sini' => $rute !== null && $rute === $this->halaman];
    }

    /** "Tunjukkan halaman ini" / "ulangi tur" tanpa topik lain. */
    protected function tunjukkanHalaman(string $rapi, array $k, ?User $user): ?array
    {
        if (! $user) {
            return null;
        }
        if ($this->ada($k, 'tur') && $this->ada($k, 'ulang', 'ulangi', 'pengenalan', 'awal', 'mulai')) {
            $kunci = Tur::awal($user);

            return $kunci ? ['teks' => 'Tekan tombol di bawah untuk memulai tur pengenalan.', 'tautan' => [], 'tunjuk' => ['kunci' => $kunci, 'url' => route('dashboard').'?tur='.$kunci, 'sini' => true]] : null;
        }
        $kata = preg_split('/\s+/', $rapi, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $sisa = array_diff($kata, ['tunjukkan', 'tunjuk', 'halaman', 'ini', 'bagian', 'cara', 'pakai', 'dong', 'tolong', 'saya', 'di', 'layar', 'sini', 'menu', 'fungsi', 'apa', 'saja', 'jelaskan', 'bagaimana']);
        if (! $this->ada($kata, 'tunjukkan', 'jelaskan') || count($sisa) > 0 || ! ($kunci = Tur::halaman($this->halaman))) {
            return null;
        }

        return ['teks' => 'Aku sorot bagian penting halaman ini satu per satu. Tekan tombol di bawah.', 'tautan' => [], 'tunjuk' => ['kunci' => $kunci, 'url' => url()->current(), 'sini' => true]];
    }

    /**
     * "Kenapa tombol daftar terkunci?" → alasan dari pengecekan asli.
     *
     * @param  list<string>  $k
     */
    /** Kalimat tentang galat/bug sistem → tawarkan Laporkan masalah (bukan untuk urusan administrasi). */
    protected function laporMasalah(string $rapi, array $k, ?User $user): ?array
    {
        if (! $user || ! pengaturan('masalah.aktif')) {
            return null;
        }
        $kata = preg_split('/\s+/', $rapi, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $galat = (bool) array_intersect($kata, ['error', 'eror', 'err', 'errornya', 'bug', 'ngebug', 'bugnya', 'crash', 'hang', 'ngehang', 'blank', 'lemot', 'ngelag', 'lag', 'macet', 'loading', 'rusak', 'berantakan', '500', '419', 'expired'])
            || ($this->ada($k, 'takbisa', 'tidak') && (bool) array_intersect($kata, ['diklik', 'klik', 'pencet', 'dipencet', 'ditekan', 'login', 'logout', 'dibuka', 'kebuka', 'upload', 'diupload', 'loading']))
            || ($this->ada($k, 'lapor', 'laporkan', 'melapor', 'laporan') && $this->ada($k, 'masalah', 'bug', 'error', 'eror', 'sistem', 'galat'));
        if (! $galat) {
            return null;
        }

        return ['teks' => 'Kalau ini masalah sistem (error, tombol tidak jalan, tampilan rusak, atau lambat), laporkan ke admin lewat tombol di bawah. Untuk masalah berkas, nilai, jadwal, atau data, hubungi staf prodi.',
            'tautan' => [['Laporkan masalah', route('laporan.masalah', ['baru' => 1])]]];
    }

    protected function terkunci(string $rapi, array $k, ?User $user): ?array
    {
        $kunci = $this->ada($k, 'terkunci', 'kunci', 'nonaktif', 'abu', 'takbisa', 'disable', 'mati', 'redup') || ($this->ada($k, 'tidak', 'belum') && $this->ada($k, 'bisa', 'muncul', 'aktif', 'klik'));
        if (! $user || ! $kunci || ! $this->ada($k, 'kenapa', 'mengapa', 'napa', 'knp', 'alasan', 'sebab', 'tombol', 'terkunci', 'kunci', 'saya', 'takbisa')) {
            return null;
        }
        $m = $user->mahasiswa;
        if (! $m) {
            if (! $this->ada($k, 'tombol', 'terkunci', 'kunci', 'nonaktif', 'abu')) {
                return null;
            }

            return ['teks' => 'Tombol terkunci bila syaratnya belum terpenuhi, bukan giliran peranmu, atau datanya sudah dikunci. Buka tombol ? di kanan atas untuk panduan halaman ini, atau hubungi admin bila perlu dikoreksi.', 'tautan' => []];
        }

        $aksi = match (true) {
            $this->ada($k, 'sempro', 'proposal') && ! $this->ada($k, 'acc') => 'sempro',
            $this->ada($k, 'semhas', 'hasil') => 'semhas',
            $this->ada($k, 'sidang') => 'sidang',
            $this->ada($k, 'kompre', 'komprehensif') => 'kompre',
            $this->ada($k, 'judul', 'tawaran', 'minat', 'berminat') => 'judul',
            $this->ada($k, 'acc', 'rekomendasi', 'permohonan') => 'acc',
            $this->ada($k, 'artikel', 'jurnal') => 'artikel',
            $this->ada($k, 'akademik', 'transkrip') => 'akademik',
            default => self::AKSI_HALAMAN[$this->halaman] ?? null,
        };
        $langkah = app(LangkahBerikutnya::class);
        if ($aksi === 'ujian') {
            $aksi = $m->skripsiAktif ? $this->ujian->jenisUntuk($m->skripsiAktif)->value : 'judul';
        }
        if (! $aksi) {
            $l = $langkah->untuk($m);

            return ['teks' => "Langkah kamu sekarang: {$l['judul']}.\n{$l['teks']}".($l['kendala'] ? "\nYang masih menghalangi:\n• ".implode("\n• ", $l['kendala']) : ''),
                'tautan' => array_values(array_filter([$l['tombol']]))];
        }
        $nama = ['sempro' => 'Daftar Seminar Proposal', 'semhas' => 'Daftar Seminar Hasil', 'sidang' => 'Daftar Sidang', 'kompre' => 'Daftar Kompre', 'judul' => 'Ajukan judul',
            'acc' => 'Minta ACC pembimbing', 'artikel' => 'Catat artikel', 'akademik' => 'Ubah data akademik'][$aksi];
        $rute = ['sempro' => 'mahasiswa.ujian', 'semhas' => 'mahasiswa.ujian', 'sidang' => 'mahasiswa.ujian', 'kompre' => 'mahasiswa.kompre', 'judul' => 'mahasiswa.skripsi',
            'acc' => 'mahasiswa.bimbingan', 'artikel' => 'mahasiswa.artikel', 'akademik' => 'mahasiswa.akademik'][$aksi];
        $alasan = $langkah->kendala($m, $aksi);
        $tautan = $rute !== $this->halaman ? [$this->rute('Buka halamannya', $rute)] : [];
        if (! $alasan) {
            return ['teks' => "\"{$nama}\" tidak terkunci: semua syaratnya sudah terpenuhi. Kalau tombolnya masih tidak aktif, muat ulang halaman atau hubungi Staf Prodi.", 'tautan' => $tautan];
        }

        return ['teks' => "\"{$nama}\" belum bisa karena:\n• ".implode("\n• ", $alasan), 'tautan' => $tautan];
    }
}
