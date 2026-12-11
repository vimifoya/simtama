<?php

namespace App\Services;

use App\Enums\HasilUjian;
use App\Enums\Izin;
use App\Enums\Jalur;
use App\Enums\Peran;
use App\Enums\TahapSkripsi;
use App\Models\Artikel;
use App\Models\Berkas;
use App\Models\Dosen;
use App\Models\Mahasiswa;
use App\Models\Periode;
use App\Models\RiwayatTransisi;
use App\Models\Skripsi;
use App\Models\User;
use App\Notifications\Pemberitahuan;
use App\Support\BatasUnggah;
use App\Support\FormatData;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Riwayat skripsi mahasiswa transisi (skripsi sudah berjalan sebelum SIMTAMA).
 * Langkah 1 (akun) lewat QR transisi (`AktivasiAkun` jenis transisi) atau dibuat staf; langkah 2–5 diisi mahasiswa
 * setelah masuk, bisa disimpan sebagai draf. Verifikator: Koordinator Skripsi, staf, admin, Dosen PA, atau PU (cukup satu).
 * Setelah sah, skripsi & ujian lama dibentuk lewat `ImporMigrasi::bentuk` (data_migrasi, transisi = true).
 */
class LayananTransisi
{
    public const LANGKAH = [2 => 'Akademik', 3 => 'Skripsi', 4 => 'Tahap terakhir', 5 => 'Ringkasan'];

    /** Tahap terakhir yang bisa dipilih per jalur. */
    public const TAHAP = [
        'reguler' => ['proposal' => 'Masih bimbingan proposal', 'sempro' => 'Sudah Seminar Proposal', 'semhas' => 'Sudah Seminar Hasil'],
        'publikasi' => ['proposal' => 'Masih bimbingan proposal', 'sempro' => 'Sudah Seminar Proposal'],
    ];

    public const STATUS_ARTIKEL = ['belum' => 'Belum dikirim ke jurnal', 'disubmit' => 'Disubmit', 'review' => 'Dalam review', 'revisi' => 'Revisi dari jurnal', 'diterima' => 'Diterima (LoA)', 'terbit' => 'Terbit'];

    /** Berkas pendukung: kunci => label. */
    public const BERKAS = [
        'transkrip' => 'Transkrip nilai',
        'kompre_bukti' => 'Bukti lulus Kompre',
        'sk' => 'SK pembimbing / persetujuan judul',
        'kartu' => 'Scan kartu bimbingan',
        'sempro_ba' => 'Scan berita acara Sempro',
        'semhas_ba' => 'Scan berita acara Semhas',
        'loa' => 'Letter of Acceptance (LoA)',
    ];

    public function __construct(
        protected PenyimpananBerkas $penyimpanan,
        protected ImporMigrasi $migrasi,
        protected LayananKompre $kompre,
        protected AkunOtomatis $akun,
    ) {}

    // ---------------------------------------------------------------- Akun oleh staf

    /**
     * Mahasiswa transisi yang tidak hadir sosialisasi: staf membuat akunnya (sandi sementara) lalu mahasiswa
     * melengkapi riwayat sendiri. NPM yang sudah punya akun cukup ditandai transisi (formulir riwayat dibuka).
     *
     * @param  array{nim: string, nama: string, tgl_lahir: string, email?: ?string, phone?: ?string, dosen_pa_id: int}  $d
     * @return array{0: Mahasiswa, 1: ?string} mahasiswa dan sandi sementara (null bila akun sudah ada)
     */
    public function buatOlehStaf(array $d, User $staf): array
    {
        $nim = FormatData::npm($d['nim']);
        if (! FormatData::npmSah($nim)) {
            throw ValidationException::withMessages(['akun.nim' => 'Format NPM tidak sesuai. Contoh: '.config('simtama.npm.contoh').'.']);
        }
        $m = Mahasiswa::query()->where('nim', $nim)->first();
        if ($m?->skripsiAktif()->exists()) {
            throw ValidationException::withMessages(['akun.nim' => 'Skripsi NPM ini sudah tercatat di SIMTAMA.']);
        }
        if ($m?->riwayatTransisi()->exists()) {
            throw ValidationException::withMessages(['akun.nim' => 'NPM ini sudah punya formulir riwayat transisi.']);
        }
        $email = filled($d['email'] ?? null) ? strtolower(trim($d['email'])) : null;
        if ($email && User::query()->where('email', $email)->when($m?->user_id, fn ($q, $id) => $q->whereKeyNot($id))->exists()) {
            throw ValidationException::withMessages(['akun.email' => 'Email ini sudah dipakai akun lain.']);
        }

        return DB::transaction(function () use ($m, $nim, $d, $email, $staf) {
            $m ??= new Mahasiswa(['nim' => $nim, 'status' => 'aktif']);
            $m->fill([
                'nama' => FormatData::nama($d['nama']),
                'angkatan' => $m->angkatan ?? FormatData::angkatan($nim) ?? (int) date('Y'),
                'tgl_lahir' => $d['tgl_lahir'],
                'email' => $email ?? $m->email,
                'phone' => filled($d['phone'] ?? null) ? preg_replace('/[^\d+]/', '', $d['phone']) : $m->phone,
                'dosen_pa_id' => $d['dosen_pa_id'],
            ])->save();

            $sandi = null;
            if (! $m->user_id) {
                [$user, $sandi] = $this->akun->pastikan($m->nim, $m->nama, $m->email, Peran::Mahasiswa);
                $m->update(['user_id' => $user->id]);
            }
            $m->riwayatTransisi()->create(['status' => 'draf', 'langkah' => 2, 'sumber' => 'staf', 'dibuat_oleh' => $staf->id]);

            return [$m, $sandi];
        });
    }

    // ---------------------------------------------------------------- Isian

    /**
     * Aturan validasi satu langkah. Kunci isian `isi.*`, unggahan `unggah.*`.
     *
     * @param  array<string, mixed>  $isi
     */
    public function aturan(int $langkah, array $isi, RiwayatTransisi $r): array
    {
        $file = fn (string $kunci, bool $wajib = true) => [
            $wajib && ! $r->berkasId($kunci) ? 'required' : 'nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:'.BatasUnggah::kb('riwayat_transisi'),
        ];
        $jalur = $isi['jalur'] ?? 'reguler';
        $tahap = $isi['tahap'] ?? null;
        $sudahSempro = in_array($tahap, ['sempro', 'semhas'], true);
        $dosen = ['required', 'integer', Rule::exists('dosen', 'id')];

        return match ($langkah) {
            2 => [
                'isi.sks_lulus' => ['required', 'integer', 'between:0,200'],
                'isi.ipk' => ['required', 'numeric', 'between:0,4'],
                'isi.kompre' => ['required', Rule::in(['belum', 'lulus'])],
                'isi.kompre_tgl' => ['exclude_unless:isi.kompre,lulus', 'required', 'date', 'before_or_equal:today'],
                'isi.kompre_nilai' => ['exclude_unless:isi.kompre,lulus', 'required', 'numeric', 'between:0,100'],
                'unggah.transkrip' => $file('transkrip'),
                'unggah.kompre_bukti' => ($isi['kompre'] ?? null) === 'lulus' ? $file('kompre_bukti') : ['nullable'],
            ],
            3 => [
                'isi.judul' => ['required', 'string', 'min:10', 'max:255'],
                'isi.kbk' => ['required', Rule::in(config('simtama.kbk'))],
                'isi.jalur' => ['required', Rule::in(['reguler', 'publikasi'])],
                'isi.tgl_mulai' => ['required', 'date', 'before_or_equal:today'],
                'isi.pu_id' => $dosen,
                'isi.pp_id' => [...$dosen, 'different:isi.pu_id'],
                'unggah.sk' => $file('sk'),
            ],
            4 => array_merge(
                ['isi.tahap' => ['required', Rule::in(array_keys(self::TAHAP[$jalur] ?? self::TAHAP['reguler']))]],
                $tahap === 'proposal' ? [
                    'isi.jumlah_bimbingan' => ['required', 'integer', 'between:0,50'],
                    'unggah.kartu' => (int) ($isi['jumlah_bimbingan'] ?? 0) > 0 ? $file('kartu') : ['nullable'],
                ] : [],
                $sudahSempro ? $this->aturanUjian('sempro', $isi, $file, $tahap === 'semhas') : [],
                $tahap === 'semhas' ? $this->aturanUjian('semhas', $isi, $file) : [],
                $jalur === 'publikasi' && $tahap === 'sempro' ? $this->aturanArtikel($isi, $file) : [],
            ),
            5 => ['pernyataan' => ['accepted']],
            default => [],
        };
    }

    protected function aturanUjian(string $j, array $isi, \Closure $file, bool $wajibSelesai = false): array
    {
        $beda = array_filter([$isi['pu_id'] ?? null, $isi['pp_id'] ?? null]);
        $setelah = $j === 'semhas' ? 'after:isi.sempro.tgl' : 'after_or_equal:isi.tgl_mulai';

        return [
            "isi.{$j}.tgl" => ['required', 'date', 'before_or_equal:today', $setelah],
            "isi.{$j}.ketua_id" => ['required', 'integer', Rule::exists('dosen', 'id'), Rule::notIn($beda)],
            "isi.{$j}.anggota_id" => ['required', 'integer', Rule::exists('dosen', 'id'), Rule::notIn($beda), "different:isi.{$j}.ketua_id"],
            "isi.{$j}.hasil" => ['required', Rule::in(['minor', 'major'])],
            "isi.{$j}.nilai" => ['required', 'numeric', 'between:0,100'],
            "isi.{$j}.revisi" => ['required', Rule::in($wajibSelesai ? ['selesai'] : ['selesai', 'belum'])],
            "unggah.{$j}_ba" => $file("{$j}_ba"),
        ];
    }

    protected function aturanArtikel(array $isi, \Closure $file): array
    {
        $status = $isi['artikel']['status'] ?? 'belum';
        $aturan = ['isi.artikel.status' => ['required', Rule::in(array_keys(self::STATUS_ARTIKEL))]];
        if ($status !== 'belum') {
            $aturan += [
                'isi.artikel.judul' => ['required', 'string', 'max:500'],
                'isi.artikel.venue' => ['required', 'string', 'max:255'],
                'isi.artikel.jenis' => ['required', Rule::in(array_keys(Artikel::JENIS))],
                'isi.artikel.peringkat' => ['required', Rule::in(array_keys(config('simtama.peringkat_publikasi')))],
                'isi.artikel.tgl_submit' => ['required', 'date', 'before_or_equal:today'],
            ];
        }
        if (in_array($status, ['diterima', 'terbit'], true)) {
            $aturan += [
                'isi.artikel.tgl_diterima' => ['required', 'date', 'before_or_equal:today', 'after_or_equal:isi.artikel.tgl_submit'],
                'isi.sempro.revisi' => ['required', Rule::in(['selesai'])],
                'unggah.loa' => $file('loa'),
            ];
        }

        return $aturan;
    }

    public static function namaAtribut(): array
    {
        $a = [
            'isi.sks_lulus' => 'SKS lulus', 'isi.ipk' => 'IPK', 'isi.kompre' => 'status Kompre', 'isi.kompre_tgl' => 'tanggal lulus Kompre', 'isi.kompre_nilai' => 'nilai Kompre',
            'isi.judul' => 'judul', 'isi.kbk' => 'KBK', 'isi.jalur' => 'jalur', 'isi.tgl_mulai' => 'tanggal mulai skripsi', 'isi.pu_id' => 'PU', 'isi.pp_id' => 'PP',
            'isi.tahap' => 'tahap terakhir', 'isi.jumlah_bimbingan' => 'jumlah bimbingan',
            'isi.artikel.status' => 'status artikel', 'isi.artikel.judul' => 'judul artikel', 'isi.artikel.venue' => 'nama jurnal', 'isi.artikel.jenis' => 'jenis publikasi',
            'isi.artikel.peringkat' => 'peringkat', 'isi.artikel.tgl_submit' => 'tanggal submit', 'isi.artikel.tgl_diterima' => 'tanggal diterima', 'pernyataan' => 'pernyataan',
        ];
        foreach (['sempro' => 'Sempro', 'semhas' => 'Semhas'] as $j => $l) {
            $a += ["isi.{$j}.tgl" => "tanggal {$l}", "isi.{$j}.ketua_id" => "ketua penguji {$l}", "isi.{$j}.anggota_id" => "anggota penguji {$l}",
                "isi.{$j}.hasil" => "hasil {$l}", "isi.{$j}.nilai" => "nilai {$l}", "isi.{$j}.revisi" => "status revisi {$l}"];
        }
        foreach (self::BERKAS as $k => $l) {
            $a["unggah.{$k}"] = strtolower($l);
        }

        return $a;
    }

    public static function pesan(): array
    {
        return [
            'pernyataan.accepted' => 'Centang pernyataan ini untuk mengirim.',
            'isi.pp_id.different' => 'PU dan PP harus berbeda.',
            'isi.sempro.ketua_id.not_in' => 'Penguji tidak boleh PU atau PP.',
            'isi.sempro.anggota_id.not_in' => 'Penguji tidak boleh PU atau PP.',
            'isi.semhas.ketua_id.not_in' => 'Penguji tidak boleh PU atau PP.',
            'isi.semhas.anggota_id.not_in' => 'Penguji tidak boleh PU atau PP.',
            'isi.semhas.revisi.in' => 'Revisi Sempro harus sudah selesai sebelum Semhas.',
            'isi.sempro.revisi.in' => 'Revisi Sempro harus sudah selesai.',
        ];
    }

    /**
     * Simpan isian satu langkah (draf). Isian langkah lain tidak hilang. Berkas baru menggantikan yang lama.
     *
     * @param  array<string, mixed>  $isi  seluruh isian terbaru
     * @param  array<string, ?UploadedFile>  $unggah
     */
    public function simpan(RiwayatTransisi $r, int $langkah, array $isi, array $unggah, User $oleh, bool $periksa = true): void
    {
        if ($periksa) {
            Validator::make(['isi' => $isi, 'unggah' => $unggah], $this->aturan($langkah, $isi, $r), self::pesan(), self::namaAtribut())->validate();
        }
        $berkas = $r->berkas ?? [];
        $lama = [];
        DB::transaction(function () use ($r, $langkah, $isi, $unggah, $oleh, &$berkas, &$lama) {
            foreach ($unggah as $kunci => $file) {
                if ($file instanceof UploadedFile && isset(self::BERKAS[$kunci])) {
                    if ($berkas[$kunci] ?? null) {
                        $lama[] = $berkas[$kunci];
                    }
                    $berkas[$kunci] = $this->penyimpanan->simpan($file, 'transisi/'.$r->mahasiswa->nim, $r, $oleh->id)->id;
                }
            }
            $r->update(['isi' => $this->rapikan($isi), 'berkas' => $berkas, 'langkah' => max($r->langkah, min(5, $langkah + 1))]);
        });
        foreach ($lama as $id) {
            if ($b = Berkas::query()->find($id)) {
                $this->penyimpanan->hapus($b);
            }
        }
    }

    /** Buang isian yang tidak relevan dengan pilihan (mis. data Semhas saat tahap proposal). */
    protected function rapikan(array $isi): array
    {
        $tahap = $isi['tahap'] ?? null;
        if (($isi['kompre'] ?? null) !== 'lulus') {
            unset($isi['kompre_tgl'], $isi['kompre_nilai']);
        }
        if (! in_array($tahap, ['sempro', 'semhas'], true)) {
            unset($isi['sempro']);
        }
        if ($tahap !== 'semhas') {
            unset($isi['semhas']);
        }
        if (($isi['jalur'] ?? null) !== 'publikasi' || $tahap !== 'sempro') {
            unset($isi['artikel']);
        }
        if ($tahap !== 'proposal') {
            unset($isi['jumlah_bimbingan']);
        }
        $angka = fn ($v) => is_numeric($v) ? (int) $v : null;
        foreach (['pu_id', 'pp_id'] as $k) {
            if (array_key_exists($k, $isi)) {
                $isi[$k] = $angka($isi[$k]);
            }
        }
        foreach (['sempro', 'semhas'] as $j) {
            foreach (['ketua_id', 'anggota_id'] as $k) {
                if (isset($isi[$j]) && array_key_exists($k, $isi[$j])) {
                    $isi[$j][$k] = $angka($isi[$j][$k]);
                }
            }
        }

        return $isi;
    }

    /** Pesan galat semua langkah (dipakai sebelum kirim & sahkan). @return array<string, list<string>> */
    public function galat(RiwayatTransisi $r): array
    {
        $isi = $r->isi ?? [];
        $semua = [];
        foreach ([2, 3, 4] as $l) {
            $v = Validator::make(['isi' => $isi, 'unggah' => []], $this->aturan($l, $isi, $r), self::pesan(), self::namaAtribut());
            if ($v->fails()) {
                $semua += $v->errors()->toArray();
            }
        }

        return $semua;
    }

    /** Langkah pertama yang belum lengkap (2–4), atau null bila semua lengkap. */
    public function langkahBelumLengkap(RiwayatTransisi $r): ?int
    {
        foreach (array_keys($this->galat($r)) as $kunci) {
            foreach ([2, 3, 4] as $l) {
                if (array_key_exists($kunci, $this->aturan($l, $r->isi ?? [], $r))) {
                    return $l;
                }
            }
        }

        return null;
    }

    public function kirim(RiwayatTransisi $r): void
    {
        abort_unless($r->bisaDiubahMahasiswa(), 422);
        if ($g = $this->galat($r)) {
            throw ValidationException::withMessages(['kirim' => 'Masih ada isian yang belum lengkap: '.implode(' ', array_map(fn ($p) => $p[0], array_slice($g, 0, 3)))]);
        }
        $r->update(['status' => 'dikirim', 'dikirim_at' => now()]);
        $m = $r->mahasiswa;
        $penerima = $this->verifikatorUntuk($r);
        Notification::send($penerima, new Pemberitahuan('Riwayat skripsi transisi', "{$m->nama} ({$m->nim}) mengirim riwayat skripsi untuk diverifikasi.", route('transisi.verifikasi', ['r' => $r->id]), 'switch'));
    }

    // ---------------------------------------------------------------- Verifikasi

    /** Siapa saja boleh memverifikasi: Koordinator Skripsi, staf (kelola master), admin, Dosen PA, PU yang dipilih. */
    public function bolehVerifikasi(User $u, RiwayatTransisi $r): bool
    {
        if ($u->hasRole(Peran::Admin->value) || $u->can(Izin::KelolaMaster->value) || $u->can(Izin::PutuskanJudul->value)) {
            return true;
        }
        $d = $u->dosen;

        return $d && ($r->mahasiswa->dosen_pa_id === $d->id || (int) $r->nilai('pu_id') === $d->id);
    }

    public static function verifikatorUmum(User $u): bool
    {
        return $u->hasRole(Peran::Admin->value) || $u->can(Izin::KelolaMaster->value) || $u->can(Izin::PutuskanJudul->value);
    }

    /** Daftar riwayat yang boleh dilihat verifikator ini. */
    public function untuk(User $u): Builder
    {
        $q = RiwayatTransisi::query();
        if (self::verifikatorUmum($u)) {
            return $q;
        }
        $id = $u->dosen?->id ?? 0;

        return $q->where(fn ($w) => $w->whereHas('mahasiswa', fn ($m) => $m->where('dosen_pa_id', $id))->orWhere('isi->pu_id', $id));
    }

    /** @return Collection<int, User> */
    protected function verifikatorUntuk(RiwayatTransisi $r)
    {
        $m = $r->mahasiswa;
        $umum = User::permission(Izin::PutuskanJudul->value)->where('is_active', true)->get()
            ->merge(User::role(Peran::Staf->value)->where('is_active', true)->get());
        $dosen = Dosen::query()->with('user')->whereKey(array_filter([$m->dosen_pa_id, $r->nilai('pu_id')]))->get()->pluck('user')->filter();

        return $umum->merge($dosen)->unique('id')->values();
    }

    /** Verifikator mengoreksi isian (tanpa mengubah status). */
    public function koreksi(RiwayatTransisi $r, int $langkah, array $isi, array $unggah, User $oleh): void
    {
        abort_unless($this->bolehVerifikasi($oleh, $r) && $r->status !== 'sah', 403);
        $this->simpan($r, $langkah, $isi, $unggah, $oleh);
    }

    public function tolak(RiwayatTransisi $r, string $catatan, User $oleh): void
    {
        abort_unless($this->bolehVerifikasi($oleh, $r) && $r->status === 'dikirim', 403);
        if (mb_strlen(trim($catatan)) < 5) {
            throw ValidationException::withMessages(['catatan' => 'Tulis bagian yang perlu diperbaiki.']);
        }
        $r->update(['status' => 'ditolak', 'catatan' => trim($catatan)]);
        $r->mahasiswa->user?->notify(new Pemberitahuan('Riwayat skripsi perlu diperbaiki', trim($catatan), route('mahasiswa.transisi'), 'switch'));
    }

    /** Sahkan: bentuk skripsi transisi + ujian lama, Kompre lama, dan artikel. */
    public function sahkan(RiwayatTransisi $r, User $oleh): Skripsi
    {
        abort_unless($this->bolehVerifikasi($oleh, $r) && $r->status === 'dikirim', 403);
        if ($g = $this->galat($r)) {
            throw ValidationException::withMessages(['sahkan' => 'Isian belum lengkap: '.implode(' ', array_map(fn ($p) => $p[0], array_slice($g, 0, 3)))]);
        }
        $m = $r->mahasiswa;
        $i = $r->isi;
        $tgl = fn (?string $v) => $v ? CarbonImmutable::parse($v)->startOfDay() : null;
        $jalur = Jalur::from($i['jalur']);
        $tahapIsi = $i['tahap'];
        $dosen = fn ($id) => $id ? Dosen::query()->findOrFail($id) : null;
        [$pu, $pp] = [$dosen($i['pu_id']), $dosen($i['pp_id'])];

        $ujian = [];
        foreach (['sempro', 'semhas'] as $j) {
            if (isset($i[$j]) && ($j === 'sempro' ? in_array($tahapIsi, ['sempro', 'semhas'], true) : $tahapIsi === 'semhas')) {
                $u = $i[$j];
                $ujian[$j] = [
                    'tgl' => $tgl($u['tgl']), 'nilai' => (float) $u['nilai'], 'hasil' => HasilUjian::from($u['hasil']), 'selesai' => $u['revisi'] === 'selesai',
                    'ketua' => $dosen($u['ketua_id']), 'anggota' => $dosen($u['anggota_id']), 'ba_id' => $r->berkasId("{$j}_ba"),
                ];
            }
        }
        $artikel = $i['artikel'] ?? null;
        $loa = $artikel && in_array($artikel['status'], ['diterima', 'terbit'], true);
        $tahap = match (true) {
            $tahapIsi === 'proposal' => TahapSkripsi::Proposal,
            $tahapIsi === 'semhas' => $ujian['semhas']['selesai'] ? TahapSkripsi::Sidang : TahapSkripsi::Semhas,
            ! $ujian['sempro']['selesai'] => TahapSkripsi::Sempro,
            $jalur === Jalur::Publikasi => $loa ? TahapSkripsi::Sidang : TahapSkripsi::Artikel,
            default => TahapSkripsi::Penelitian,
        };

        $s = DB::transaction(function () use ($r, $m, $i, $tgl, $jalur, $pu, $pp, $tahap, $ujian, $artikel, $oleh) {
            try {
                $s = $this->migrasi->bentuk($m, [
                    'judul' => trim($i['judul']), 'kbk' => $i['kbk'], 'jalur' => $jalur, 'pu' => $pu, 'pp' => $pp, 'tahap' => $tahap,
                    'mulai' => $tgl($i['tgl_mulai']), 'log' => $tahap === TahapSkripsi::Proposal ? (int) ($i['jumlah_bimbingan'] ?? 0) : 0,
                    'ringkasan' => 'Riwayat skripsi mahasiswa transisi (diverifikasi).', 'ujian' => $ujian,
                ], $oleh);
            } catch (\InvalidArgumentException $e) {
                throw ValidationException::withMessages(['sahkan' => 'Gagal membentuk data skripsi: '.$e->getMessage()]);
            }
            $s->update(['transisi' => true]);

            $m->update(['sks_lulus' => (int) $i['sks_lulus'], 'ipk' => $i['ipk']]);
            if (($i['kompre'] ?? null) === 'lulus' && ! $m->lulusKompre()) {
                $t = $tgl($i['kompre_tgl']);
                $periode = Periode::untuk('kompre', $t->year, $t->month) ?? Periode::untuk('kompre', (int) date('Y'), (int) date('n'));
                if (! $periode) {
                    throw ValidationException::withMessages(['sahkan' => 'Tidak ada periode Kompre untuk mencatat kelulusan Kompre lama.']);
                }
                $k = $this->kompre->catatLama($m, $periode, $i['kbk'], (float) $i['kompre_nilai'], $oleh);
                $k->update(['transkrip_id' => $r->berkasId('kompre_bukti'), 'dinilai_at' => $t]);
            }
            if ($artikel && $artikel['status'] !== 'belum') {
                $diterima = in_array($artikel['status'], ['diterima', 'terbit'], true);
                $a = $s->artikel()->create([
                    'judul' => $artikel['judul'], 'venue' => $artikel['venue'], 'jenis' => $artikel['jenis'], 'peringkat' => $artikel['peringkat'],
                    'status' => $artikel['status'], 'tgl_submit' => $artikel['tgl_submit'], 'tgl_diterima' => $diterima ? $artikel['tgl_diterima'] : null,
                    'loa_id' => $diterima ? $r->berkasId('loa') : null,
                ]);
                $a->riwayat()->create(['status' => 'disubmit', 'tanggal' => $artikel['tgl_submit'], 'catatan' => 'Dikirim ke '.$artikel['venue'].' (sebelum SIMTAMA)']);
                if ($artikel['status'] !== 'disubmit') {
                    $a->riwayat()->create(['status' => $artikel['status'], 'tanggal' => $diterima ? $artikel['tgl_diterima'] : today(), 'catatan' => 'Data riwayat transisi', 'berkas_id' => $diterima ? $r->berkasId('loa') : null]);
                }
            }
            $r->update(['status' => 'sah', 'catatan' => null, 'diverifikasi_oleh' => $oleh->id, 'diverifikasi_at' => now(), 'skripsi_id' => $s->id]);

            return $s;
        });

        foreach (array_filter([$pu, $pp, ...array_merge(...array_map(fn ($u) => [$u['ketua'], $u['anggota']], array_values($ujian)))]) as $d) {
            $this->akun->untukDosen($d);
        }
        $m->user?->notify(new Pemberitahuan('Riwayat skripsi terverifikasi', "Skripsi Anda tercatat di tahap {$tahap->label()}. Lanjutkan proses di SIMTAMA.", route('mahasiswa.skripsi'), 'award'));
        foreach ([$pu, $pp] as $d) {
            $d->fresh()->user?->notify(new Pemberitahuan('Mahasiswa bimbingan transisi', "{$m->nama} ({$m->nim}) tercatat sebagai mahasiswa bimbingan Anda, tahap {$tahap->label()}.", route('dosen.bimbingan'), 'users'));
        }

        return $s;
    }
}
