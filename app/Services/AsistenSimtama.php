<?php

namespace App\Services;

use App\Enums\HasilUjian;
use App\Enums\JenisUjian;
use App\Enums\StatusUjian;
use App\Models\Faq;
use App\Models\Mahasiswa;
use App\Models\Periode;
use App\Models\TanyaTakTerjawab;
use App\Models\Ujian;
use App\Models\User;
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

    public const MUNGKIN = 0.2;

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
        $kata = preg_split('/[^a-z0-9]+/', Str::lower(Str::ascii($tanya)), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $dasar = TeksIndonesia::token($tanya);
        $semua = array_unique(array_merge($kata, $dasar));
        $mhs = $user?->mahasiswa;

        if ($mhs && ($j = $this->statusPribadi($mhs, $semua))) {
            return $j + ['jenis' => 'status', 'saran' => []];
        }

        $faq = $this->cariFaq($tanya, $user === null);
        if ($faq->isNotEmpty() && $faq[0]['skor'] >= self::COCOK) {
            $f = $faq[0]['faq'];
            if ($catat) {
                $f->increment('dipakai');
            }

            return ['teks' => $f->jawaban, 'tautan' => array_values(array_filter([$user ? $f->tautan() : null])), 'saran' => [], 'jenis' => 'faq'];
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

    /** @return Collection<int, array{faq: Faq, skor: float}> urut menurun */
    public function cariFaq(string $tanya, bool $publik = false): Collection
    {
        $faq = Faq::query()->where('aktif', true)->when($publik, fn ($q) => $q->where('publik', true))->get();
        if ($faq->isEmpty()) {
            return collect();
        }
        $kalimat = $faq->mapWithKeys(fn (Faq $f) => [$f->id => array_map(fn ($k) => TeksIndonesia::token($k), $f->kalimat())]);
        $idf = TeksIndonesia::idf($kalimat->flatten(1));
        $q = TeksIndonesia::vektor(TeksIndonesia::token($tanya), $idf);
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
