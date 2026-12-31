<?php

namespace App\Services;

use App\Enums\Peran;
use App\Enums\StatusUjian;
use App\Models\Dosen;
use App\Models\KesediaanDosen;
use App\Models\KonfirmasiKesediaan;
use App\Models\LogSistem;
use App\Models\Periode;
use App\Models\RiwayatJadwal;
use App\Models\Ujian;
use App\Models\User;
use App\Notifications\Pemberitahuan;
use App\Support\KalenderKerja;
use App\Support\Pengaturan;
use App\Support\TemplatPesan;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Kesediaan dosen + papan penjadwalan seminar (Agung 2026-12-17).
 *
 * Slot = jam mulai dari pengaturan `jadwal.slot`, durasi `ujian.durasi_menit`. Masa pelaksanaan periode =
 * `jadwal.lama_hari` hari kerja dosen, mulai `jadwal.jeda_hari` hari kerja setelah pendaftaran ditutup.
 * Warna sel papan untuk satu ujian: hijau (semua dosen & ruang bisa), kuning (dosen tersedia ≥ kuorum, atau batas
 * naskah sudah lewat), merah (bentrok ruang/dosen atau dosen tersedia < kuorum), abu (libur/bukan hari kerja dosen).
 * Penempatan disimpan sebagai draf (`ujian.draf_mulai/draf_ruang`) sampai diterbitkan (memakai LayananUjian::jadwalkan).
 * Perubahan jadwal setelah terbit hanya oleh staf/admin, wajib alasan, tercatat di `riwayat_jadwal` + log sistem.
 */
class LayananJadwal
{
    /** @var array<int, Collection<int, KesediaanDosen>> */
    protected array $cacheKesediaan = [];

    protected ?Collection $terpakai = null;

    public function __construct(protected Pengaturan $pengaturan, protected KalenderKerja $kalender, protected LayananUjian $ujian) {}

    /** @return list<string> */
    public function slot(): array
    {
        $s = array_values(array_filter((array) $this->pengaturan->get('jadwal.slot'), fn ($j) => preg_match('/^\d{2}:\d{2}$/', (string) $j)));
        sort($s);

        return $s;
    }

    /** @return list<string> */
    public function ruang(): array
    {
        return array_values((array) $this->pengaturan->get('ujian.ruang'));
    }

    public function durasi(): int
    {
        return $this->ujian->durasi();
    }

    // ------------------------------------------------------------ Masa pelaksanaan & periode

    /** Hari kerja dosen masa pelaksanaan periode. @return Collection<int, CarbonImmutable> */
    public function hari(Periode $p): Collection
    {
        // Rentang pelaksanaan yang diisi staf di kalender pendaftaran didahulukan.
        if ($p->pelaksanaan_dari && $p->pelaksanaan_sampai) {
            $hari = collect();
            for ($t = $p->pelaksanaan_dari; $t->lte($p->pelaksanaan_sampai); $t = $t->addDay()) {
                if ($t->gt($p->akhirDaftar()) && $this->kalender->isHariKerja(KalenderKerja::DOSEN, $t)) {
                    $hari->push($t);
                }
            }
            if ($hari->isNotEmpty()) {
                return $hari;
            }
        }
        $mulai = $this->kalender->tambahHariKerja(KalenderKerja::DOSEN, $p->akhirDaftar(), max(1, (int) $this->pengaturan->get('jadwal.jeda_hari')));
        $hari = collect([$mulai]);
        $n = max(1, (int) $this->pengaturan->get('jadwal.lama_hari'));
        while ($hari->count() < $n) {
            $hari->push($this->kalender->tambahHariKerja(KalenderKerja::DOSEN, $hari->last(), 1));
        }

        return $hari;
    }

    public function rentangMasa(Periode $p): string
    {
        $h = $this->hari($p);

        return $h->first()->translatedFormat('j M').' – '.$h->last()->translatedFormat('j M Y');
    }

    /** Periode seminar yang sedang/akan dijadwalkan: pendaftaran sudah ditutup dan masa pelaksanaannya belum lewat. */
    public function periodeAktif(?CarbonInterface $hariIni = null): ?Periode
    {
        return $this->semuaPeriodeAktif($hariIni)->first();
    }

    /** Bisa lebih dari satu bila kalender memisah tanggal Sempro, Semhas, dan Sidang. @return Collection<int, Periode> */
    public function semuaPeriodeAktif(?CarbonInterface $hariIni = null): Collection
    {
        $t = CarbonImmutable::parse($hariIni ?? today())->startOfDay();

        return Periode::query()->terjadwal()->where('jenis', 'ujian')->whereDate('buka', '<=', $t->toDateString())->orderByDesc('tutup')->limit(12)->get()
            ->filter(fn (Periode $p) => $t->gt($p->akhirDaftar()) && $t->lte($this->hari($p)->last()))->values();
    }

    /** Dosen yang terlibat di ujian periode ini (pembimbing & penguji yang sudah ditetapkan). @return Collection<int, Dosen> */
    public function dosenPeriode(Periode $p): Collection
    {
        $ids = DB::table('ujian_dosen')->join('ujian', 'ujian.id', '=', 'ujian_dosen.ujian_id')
            ->where('ujian.periode_id', $p->id)->whereNotIn('ujian.status', [StatusUjian::Gugur->value, StatusUjian::Dibatalkan->value])
            ->distinct()->pluck('ujian_dosen.dosen_id');

        return Dosen::query()->whereIn('id', $ids)->with('user')->orderBy('nama')->get();
    }

    public function sudahKonfirmasi(Dosen $d, Periode $p): bool
    {
        return KonfirmasiKesediaan::query()->where('dosen_id', $d->id)->where('periode_id', $p->id)->exists();
    }

    public function konfirmasi(Dosen $d, Periode $p, User $oleh): void
    {
        KonfirmasiKesediaan::query()->firstOrCreate(['dosen_id' => $d->id, 'periode_id' => $p->id], ['oleh' => $oleh->id]);
    }

    /** Lencana menu Kesediaan: dosen terlibat di periode aktif yang belum menekan "sudah sesuai". */
    public function perluKonfirmasi(Dosen $d): bool
    {
        return $this->semuaPeriodeAktif()->contains(fn (Periode $p) => ! $this->sudahKonfirmasi($d, $p) && $this->dosenPeriode($p)->contains('id', $d->id));
    }

    // ------------------------------------------------------------ Kesediaan

    /** @return Collection<int, KesediaanDosen> */
    protected function tandaDosen(int $dosenId): Collection
    {
        return $this->cacheKesediaan[$dosenId] ??= KesediaanDosen::query()->where('dosen_id', $dosenId)
            ->where(fn ($q) => $q->whereNull('tanggal')->orWhereDate('tanggal', '>=', today()->subMonths(2)->toDateString()))->get();
    }

    public function lupakanCache(): void
    {
        $this->cacheKesediaan = [];
        $this->terpakai = null;
    }

    /** Tanda tidak bisa dosen yang mengenai rentang waktu ini. @return Collection<int, KesediaanDosen> */
    public function tidakBisa(int $dosenId, CarbonInterface $mulai, ?CarbonInterface $selesai = null): Collection
    {
        $mulai = CarbonImmutable::parse($mulai);
        $selesai = $selesai ? CarbonImmutable::parse($selesai) : $mulai->addMinutes($this->durasi());
        $durasi = $this->durasi();

        return $this->tandaDosen($dosenId)->filter(function (KesediaanDosen $k) use ($mulai, $selesai, $durasi) {
            if (! $k->kena($mulai)) {
                return false;
            }
            if ($k->jam === null) {
                return true;
            }
            $a = $mulai->setTimeFromTimeString($k->jam);

            return $a->lt($selesai) && $a->addMinutes($durasi)->gt($mulai);
        })->values();
    }

    /** Tandai/batal tidak bisa pada satu tanggal (jam null = sehari penuh). Mengembalikan status baru (true = tidak bisa). */
    public function alihkan(Dosen $d, CarbonInterface $tanggal, ?string $jam, User $oleh, ?string $catatan = null): bool
    {
        $tgl = CarbonImmutable::parse($tanggal)->toDateString();
        $ada = KesediaanDosen::query()->where('dosen_id', $d->id)->whereDate('tanggal', $tgl)->where('jam', $jam)->first();
        if ($ada) {
            $ada->delete();
            $this->lupakanCache();

            return false;
        }
        if ($jam === null) {
            KesediaanDosen::query()->where('dosen_id', $d->id)->whereDate('tanggal', $tgl)->delete();
        }
        KesediaanDosen::query()->create(['dosen_id' => $d->id, 'tanggal' => $tgl, 'jam' => $jam, 'catatan' => $catatan ?: null, 'dibuat_oleh' => $oleh->id]);
        $this->lupakanCache();

        return true;
    }

    public function tambahRutin(Dosen $d, int $hariIso, ?string $jam, ?string $sampai, User $oleh, ?string $catatan = null): KesediaanDosen
    {
        $this->lupakanCache();

        return KesediaanDosen::query()->create([
            'dosen_id' => $d->id, 'hari_iso' => $hariIso, 'jam' => $jam ?: null, 'berlaku_dari' => today()->toDateString(),
            'berlaku_sampai' => $sampai ?: null, 'catatan' => $catatan ?: null, 'dibuat_oleh' => $oleh->id,
        ]);
    }

    // ------------------------------------------------------------ Papan

    /** Ujian lain (terjadwal atau draf) yang memakai waktu di sekitar rentang hari. @return Collection<int, array> */
    protected function terpakai(): Collection
    {
        return $this->terpakai ??= Ujian::query()
            ->where(fn ($q) => $q->whereIn('status', [StatusUjian::Dijadwalkan, StatusUjian::Berlangsung])->whereNotNull('jadwal_mulai')
                ->orWhere(fn ($w) => $w->where('status', StatusUjian::PengujiDitetapkan)->whereNotNull('draf_mulai')))
            ->where(fn ($q) => $q->where('jadwal_mulai', '>=', today()->subDays(7))->orWhere('draf_mulai', '>=', today()->subDays(7)))
            ->with(['dosen:id,ujian_id,dosen_id', 'skripsi.mahasiswa:id,nama'])->get()
            ->map(function (Ujian $u) {
                $draf = $u->status === StatusUjian::PengujiDitetapkan;
                $mulai = CarbonImmutable::parse($draf ? $u->draf_mulai : $u->jadwal_mulai);

                return ['id' => $u->id, 'mulai' => $mulai, 'selesai' => $draf ? $mulai->addMinutes($this->durasi()) : CarbonImmutable::parse($u->jadwal_selesai ?? $mulai->addMinutes($this->durasi())),
                    'ruang' => $draf ? $u->draf_ruang : $u->ruang, 'dosen' => $u->dosen->pluck('dosen_id')->all(), 'draf' => $draf,
                    'nama' => $u->skripsi->mahasiswa->nama, 'jenis' => $u->jenis->singkat()];
            });
    }

    /**
     * Penilaian satu sel untuk ujian ini.
     *
     * @return array{warna: string, alasan: list<string>, tersedia: int}
     */
    public function nilaiSel(Ujian $u, CarbonInterface $mulai, string $ruang): array
    {
        $mulai = CarbonImmutable::parse($mulai);
        $selesai = $mulai->addMinutes($this->durasi());
        $u->loadMissing('dosen.dosen');
        if ($this->kalender->isLibur($mulai) || ! $this->kalender->isHariKerja(KalenderKerja::DOSEN, $mulai)) {
            return ['warna' => 'abu', 'alasan' => ['Libur / bukan hari kerja dosen'], 'tersedia' => 0];
        }
        if ($mulai->lt(now())) {
            return ['warna' => 'abu', 'alasan' => ['Sudah lewat'], 'tersedia' => 0];
        }
        $merah = [];
        $dosenUjian = $u->dosen->pluck('dosen_id')->all();
        foreach ($this->terpakai() as $l) {
            if ($l['id'] === $u->id || ! ($l['mulai']->lt($selesai) && $l['selesai']->gt($mulai))) {
                continue;
            }
            if ($l['ruang'] === $ruang) {
                $merah[] = "{$ruang} dipakai {$l['jenis']} {$l['nama']}";
            }
            if (array_intersect($dosenUjian, $l['dosen'])) {
                $merah[] = "Dosen bentrok dengan {$l['jenis']} {$l['nama']}";
            }
        }
        if ($merah) {
            return ['warna' => 'merah', 'alasan' => array_values(array_unique($merah)), 'tersedia' => 0];
        }
        $tidak = [];
        foreach ($u->dosen as $d) {
            if ($this->tidakBisa($d->dosen_id, $mulai, $selesai)->isNotEmpty()) {
                $tidak[] = $d->dosen->nama.' tidak bisa';
            }
        }
        $tersedia = $u->dosen->count() - count($tidak);
        $kuorum = (int) pengaturan('ujian.kuorum_luring');
        if ($tidak && $tersedia < $kuorum) {
            return ['warna' => 'merah', 'alasan' => $tidak, 'tersedia' => $tersedia];
        }
        $kuning = $tidak;
        if ($this->lewatNaskah($mulai)) {
            $kuning[] = 'Batas naskah H-'.pengaturan('ujian.naskah_hari').' sudah lewat';
        }

        return ['warna' => $kuning ? 'kuning' : 'hijau', 'alasan' => $kuning, 'tersedia' => $tersedia];
    }

    /** Batas penyerahan naskah fisik untuk jadwal ini sudah lewat (kurang dari H-n hari kerja dosen). */
    public function lewatNaskah(CarbonInterface $mulai): bool
    {
        $batas = $this->kalender->tambahHariKerja(KalenderKerja::DOSEN, CarbonImmutable::parse($mulai)->startOfDay(), -(int) pengaturan('ujian.naskah_hari'));

        return $batas->lt(today());
    }

    /** Kartu "Siap dijadwalkan" periode ini (penguji sudah ditetapkan), termasuk yang ditunda. @return Collection<int, Ujian> */
    public function siap(?Periode $p): Collection
    {
        return Ujian::query()->where('status', StatusUjian::PengujiDitetapkan)
            ->when($p, fn ($q) => $q->where(fn ($w) => $w->where('periode_id', $p->id)->orWhereNotNull('ditunda_at')))
            ->with(['skripsi.mahasiswa', 'dosen.dosen'])->orderBy('draf_mulai')->orderBy('id')->get();
    }

    public function tempatkan(Ujian $u, CarbonInterface $mulai, string $ruang): array
    {
        abort_unless($u->status === StatusUjian::PengujiDitetapkan, 422);
        if (! in_array($ruang, $this->ruang(), true)) {
            throw ValidationException::withMessages(['papan' => 'Ruang tidak dikenal.']);
        }
        $n = $this->nilaiSel($u, $mulai, $ruang);
        if (in_array($n['warna'], ['merah', 'abu'], true)) {
            throw ValidationException::withMessages(['papan' => 'Slot tidak bisa dipakai: '.implode('; ', $n['alasan']).'.']);
        }
        $u->update(['draf_mulai' => CarbonImmutable::parse($mulai), 'draf_ruang' => $ruang]);
        $this->terpakai = null;

        return $n;
    }

    public function lepas(Ujian $u): void
    {
        $u->update(['draf_mulai' => null, 'draf_ruang' => null]);
        $this->terpakai = null;
    }

    /**
     * Susun otomatis: ujian tanpa draf ditempatkan ke slot hijau (bila tidak ada, kuning tanpa lewat naskah),
     * yang pilihannya paling sedikit lebih dulu, menyebar beban dosen per hari. Mengembalikan jumlah yang ditempatkan.
     *
     * @param  Collection<int, CarbonImmutable>  $hari
     */
    public function susunOtomatis(Collection $kartu, Collection $hari): int
    {
        $slot = $this->slot();
        $ruang = $this->ruang();
        $beban = []; // dosen_id|tanggal => jumlah
        foreach ($this->terpakai() as $l) {
            foreach ($l['dosen'] as $d) {
                $k = $d.'|'.$l['mulai']->toDateString();
                $beban[$k] = ($beban[$k] ?? 0) + 1;
            }
        }

        $calon = [];
        foreach ($kartu->filter(fn (Ujian $u) => ! $u->draf_mulai) as $u) {
            $opsi = [];
            foreach ($hari as $h) {
                foreach ($slot as $j) {
                    $mulai = $h->setTimeFromTimeString($j);
                    if ($this->lewatNaskah($mulai)) {
                        continue;
                    }
                    foreach ($ruang as $r) {
                        $n = $this->nilaiSel($u, $mulai, $r);
                        if (in_array($n['warna'], ['hijau', 'kuning'], true)) {
                            $opsi[] = [$mulai, $r, $n['warna']];
                        }
                    }
                }
            }
            $calon[$u->id] = [$u, $opsi];
        }
        uasort($calon, fn ($a, $b) => count(array_filter($a[1], fn ($o) => $o[2] === 'hijau')) <=> count(array_filter($b[1], fn ($o) => $o[2] === 'hijau')));

        $n = 0;
        foreach ($calon as [$u, $opsi]) {
            $dosen = $u->dosen->pluck('dosen_id')->all();
            $terbaik = null;
            $skorTerbaik = PHP_INT_MAX;
            foreach ($opsi as [$mulai, $r, $warna]) {
                // Dicek ulang karena penempatan sebelumnya bisa memakai slot ini.
                $cek = $this->nilaiSel($u, $mulai, $r);
                if (! in_array($cek['warna'], ['hijau', 'kuning'], true)) {
                    continue;
                }
                $skor = ($cek['warna'] === 'hijau' ? 0 : 1000) + array_sum(array_map(fn ($d) => $beban[$d.'|'.$mulai->toDateString()] ?? 0, $dosen)) * 10;
                if ($skor < $skorTerbaik) {
                    [$terbaik, $skorTerbaik] = [[$mulai, $r], $skor];
                }
            }
            if ($terbaik) {
                $this->tempatkan($u, $terbaik[0], $terbaik[1]);
                foreach ($dosen as $d) {
                    $k = $d.'|'.$terbaik[0]->toDateString();
                    $beban[$k] = ($beban[$k] ?? 0) + 1;
                }
                $n++;
            }
        }

        return $n;
    }

    /**
     * Terbitkan draf: jadwal resmi + notifikasi (LayananUjian::jadwalkan). Mengembalikan [jumlah terbit, galat per nama].
     *
     * @param  list<int>  $ids
     * @return array{0: int, 1: list<string>}
     */
    public function terbitkan(array $ids, User $oleh): array
    {
        $n = 0;
        $galat = [];
        foreach (Ujian::query()->whereIn('id', $ids)->whereNotNull('draf_mulai')->where('status', StatusUjian::PengujiDitetapkan)->with('skripsi.mahasiswa')->get() as $u) {
            $mulai = $u->draf_mulai;
            $ruang = $u->draf_ruang;
            $u->update(['draf_mulai' => null, 'draf_ruang' => null]);
            try {
                $this->ujian->jadwalkan($u->fresh(), $mulai, $ruang, null, true);
            } catch (ValidationException $e) {
                $u->update(['draf_mulai' => $mulai, 'draf_ruang' => $ruang]);
                $galat[] = $u->skripsi->mahasiswa->nama.': '.collect($e->errors())->flatten()->implode(' ');

                continue;
            }
            $u->update(['ditunda_at' => null]);
            RiwayatJadwal::query()->create(['ujian_id' => $u->id, 'tindakan' => 'terbit', 'mulai_baru' => $mulai, 'ruang_baru' => $ruang, 'oleh' => $oleh->id]);
            $n++;
        }
        $this->terpakai = null;

        return [$n, $galat];
    }

    /** 3–5 slot hijau terdekat setelah hari ini (melewati yang batas naskahnya lewat). @return list<array{mulai: CarbonImmutable, ruang: string}> */
    public function alternatif(Ujian $u, int $maks = 5): array
    {
        $hasil = [];
        $h = $this->kalender->tambahHariKerja(KalenderKerja::DOSEN, today(), 0);
        for ($i = 0; $i < 40 && count($hasil) < $maks; $i++) {
            $h = $this->kalender->tambahHariKerja(KalenderKerja::DOSEN, $h, 1);
            foreach ($this->slot() as $j) {
                $mulai = $h->setTimeFromTimeString($j);
                if ($this->lewatNaskah($mulai)) {
                    continue;
                }
                foreach ($this->ruang() as $r) {
                    if ($this->nilaiSel($u, $mulai, $r)['warna'] === 'hijau') {
                        $hasil[] = ['mulai' => $mulai, 'ruang' => $r];

                        continue 2;
                    }
                }
                if (count($hasil) >= $maks) {
                    break;
                }
            }
        }

        return array_slice($hasil, 0, $maks);
    }

    // ------------------------------------------------------------ Perubahan jadwal mendadak (staf/admin)

    /**
     * @param  string  $tindakan  pindah|daring|tetap|tunda
     * @param  array{mulai?: string, ruang?: string, tautan?: string, mode?: string, berhalangan?: list<int>, paksa?: bool}  $data
     */
    public function ubah(Ujian $u, string $tindakan, array $data, string $alasan, User $oleh): RiwayatJadwal
    {
        abort_unless($u->status === StatusUjian::Dijadwalkan, 422);
        abort_unless(array_key_exists($tindakan, RiwayatJadwal::TINDAKAN) && $tindakan !== 'terbit', 422);
        if (mb_strlen(trim($alasan)) < 5) {
            throw ValidationException::withMessages(['alasan' => 'Tulis alasan perubahan.']);
        }
        $lama = ['mulai' => $u->jadwal_mulai, 'ruang' => $u->ruang];
        $catat = ['ujian_id' => $u->id, 'tindakan' => $tindakan, 'mulai_lama' => $lama['mulai'], 'ruang_lama' => $lama['ruang'], 'alasan' => trim($alasan), 'oleh' => $oleh->id];

        $r = DB::transaction(function () use ($u, $tindakan, $data, $catat) {
            switch ($tindakan) {
                case 'pindah':
                    $mulai = CarbonImmutable::parse($data['mulai'] ?? '');
                    $ruang = (string) ($data['ruang'] ?? '');
                    if ($this->lewatNaskah($mulai) && empty($data['paksa'])) {
                        throw ValidationException::withMessages(['naskah' => 'Jadwal baru kurang dari H-'.pengaturan('ujian.naskah_hari').' hari kerja; naskah fisik mungkin belum sempat diserahkan. Centang "Tetap lanjut" bila sudah disepakati.']);
                    }
                    $this->ujian->jadwalkan($u, $mulai, $ruang, $u->tautan_daring, true);
                    $catat += ['mulai_baru' => $mulai, 'ruang_baru' => $ruang, 'data' => ['paksa_naskah' => $this->lewatNaskah($mulai)]];
                    break;
                case 'daring':
                    $mode = in_array($data['mode'] ?? '', ['daring', 'hibrid'], true) ? $data['mode'] : 'hibrid';
                    if (! filter_var($data['tautan'] ?? '', FILTER_VALIDATE_URL)) {
                        throw ValidationException::withMessages(['tautan' => 'Isi tautan rapat daring yang valid.']);
                    }
                    $u->update(['mode' => $mode, 'tautan_daring' => $data['tautan']]);
                    $catat += ['mulai_baru' => $u->jadwal_mulai, 'ruang_baru' => $u->ruang, 'data' => ['mode' => $mode, 'tautan' => $data['tautan']]];
                    break;
                case 'tetap':
                    $ids = array_map('intval', (array) ($data['berhalangan'] ?? []));
                    $hadir = $u->dosen()->count() - $u->dosen()->whereIn('dosen_id', $ids)->count();
                    if (! $ids) {
                        throw ValidationException::withMessages(['berhalangan' => 'Pilih dosen yang berhalangan.']);
                    }
                    if ($hadir < (int) pengaturan('ujian.kuorum_luring')) {
                        throw ValidationException::withMessages(['berhalangan' => 'Kuorum tidak terpenuhi ('.$hadir.' dari '.$u->dosen()->count().' hadir). Pilih pindah jadwal, daring, atau tunda.']);
                    }
                    $catat += ['mulai_baru' => $u->jadwal_mulai, 'ruang_baru' => $u->ruang, 'data' => ['berhalangan' => Dosen::query()->whereIn('id', $ids)->get()->map->nama_lengkap->all(), 'berhalangan_id' => $ids]];
                    break;
                case 'tunda':
                    $u->update(['status' => StatusUjian::PengujiDitetapkan, 'jadwal_mulai' => null, 'jadwal_selesai' => null, 'ditunda_at' => now(), 'naskah_diserahkan_at' => null]);
                    break;
            }
            $u->update(['diubah_at' => now()]);

            return RiwayatJadwal::query()->create($catat);
        });
        $this->terpakai = null;

        $teks = $this->teksPerubahan($r, $u->fresh());
        LogSistem::catat('ujian', 'ubah', "Jadwal {$u->jenis->singkat()} {$u->skripsi->mahasiswa->nama}: {$r->label()}. Alasan: {$r->alasan}", $u, ['jadwal' => $lama['mulai']?->format('Y-m-d H:i'), 'ruang' => $lama['ruang']], ['jadwal' => $r->mulai_baru?->format('Y-m-d H:i'), 'ruang' => $r->ruang_baru]);
        // Pindah sudah dikabari jadwalkan(); tindakan lain dikabari di sini. Semua penerima mendapat alasan.
        $isi = ['jenis' => $u->jenis->singkat(), 'mahasiswa' => $u->skripsi->mahasiswa->nama, 'rincian' => $teks, 'alasan' => $r->alasan];
        $u->skripsi->mahasiswa->user?->notify(Pemberitahuan::dari('jadwal_ubah', $isi, route('mahasiswa.ujian'), 'calendar'));
        foreach ($u->dosen()->with('dosen.user')->get() as $d) {
            $d->dosen->user?->notify(Pemberitahuan::dari('jadwal_ubah', $isi, route('dosen.ujian'), 'calendar'));
        }

        return $r;
    }

    public function teksPerubahan(RiwayatJadwal $r, Ujian $u): string
    {
        $f = fn ($t) => $t ? CarbonImmutable::parse($t)->translatedFormat('l, j F Y H:i') : '-';
        $lama = $f($r->mulai_lama).($r->ruang_lama ? ", {$r->ruang_lama}" : '');

        return match ($r->tindakan) {
            'pindah' => "Jadwal lama {$lama}. Jadwal baru {$f($r->mulai_baru)}, {$r->ruang_baru}. Alasan: {$r->alasan}.",
            'daring' => "{$lama} tetap, kini ".($r->data['mode'] ?? 'hibrid').": {$r->data['tautan']}. Alasan: {$r->alasan}.",
            'tetap' => "{$lama} tetap berjalan; berhalangan: ".implode(', ', $r->data['berhalangan'] ?? []).". Alasan: {$r->alasan}.",
            'tunda' => "{$lama} ditunda, jadwal baru menyusul. Alasan: {$r->alasan}.",
            default => "Jadwal {$f($r->mulai_baru)}, {$r->ruang_baru}.",
        };
    }

    // ------------------------------------------------------------ Pemberitahuan kesediaan (scheduler harian)

    /** Setelah pendaftaran ditutup: minta dosen mengisi kesediaan; `jadwal.ingat_hari` hari kerja kemudian pengingat bagi yang belum konfirmasi. */
    public function kabariKesediaan(): int
    {
        return $this->semuaPeriodeAktif()->sum(fn (Periode $p) => $this->kabariKesediaanPeriode($p));
    }

    protected function kabariKesediaanPeriode(Periode $p): int
    {
        $masa = $this->rentangMasa($p);
        $n = 0;
        $sekali = fn (string $jenis) => DB::table('pengingat_tenggat')->insertOrIgnore([
            'kunci' => "kesediaan:{$jenis}:{$p->id}", 'skripsi_id' => null, 'batas' => $p->akhirDaftar()->toDateString(), 'hari' => 0, 'dikirim_at' => now(),
        ]) > 0;
        $kirim = function (string $judul, string $pesan, bool $hanyaBelum) use ($p, &$n) {
            foreach ($this->dosenPeriode($p) as $d) {
                if ($hanyaBelum && $this->sudahKonfirmasi($d, $p)) {
                    continue;
                }
                $d->user?->notify(new Pemberitahuan($judul, $pesan, route('dosen.kesediaan'), 'calendar'));
                $n++;
            }
        };

        if (! DB::table('pengingat_tenggat')->where('kunci', "kesediaan:buka:{$p->id}")->exists()) {
            if ($sekali('buka')) {
                [$judul, $pesan] = TemplatPesan::isi('kesediaan_buka', ['masa' => $masa]);
                $kirim($judul, $pesan, false);
            }

            return $n;
        }
        $ingat = (int) $this->pengaturan->get('jadwal.ingat_hari');
        $dikirim = CarbonImmutable::parse(DB::table('pengingat_tenggat')->where('kunci', "kesediaan:buka:{$p->id}")->value('dikirim_at'));
        if ($ingat > 0 && today()->gte($this->kalender->tambahHariKerja(KalenderKerja::STAF, $dikirim, $ingat)) && $sekali('ingat')) {
            $kirim('Pengingat: kesediaan menguji', "Staf segera menyusun jadwal seminar {$masa}. Periksa kesediaan Anda.", true);
        }

        return $n;
    }

    /** Kabari staf pemegang jadwal (dipakai saat dosen mengubah kesediaan setelah konfirmasi). */
    public function kabariStaf(string $judul, string $pesan): void
    {
        User::role(Peran::Staf->value)->where('is_active', true)->get()
            ->each(fn (User $u) => $u->notify(new Pemberitahuan($judul, $pesan, route('kelola.kesediaan'), 'calendar')));
    }
}
