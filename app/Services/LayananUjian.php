<?php

namespace App\Services;

use App\Enums\HasilUjian;
use App\Enums\Jalur;
use App\Enums\JenisUjian;
use App\Enums\Peran;
use App\Enums\StatusUjian;
use App\Enums\TahapSkripsi;
use App\Models\Dosen;
use App\Models\DosenTidakTersedia;
use App\Models\KehadiranAudiens;
use App\Models\Mahasiswa;
use App\Models\Periode;
use App\Models\PermohonanAcc;
use App\Models\Persyaratan;
use App\Models\RevisiUjian;
use App\Models\Skripsi;
use App\Models\Ujian;
use App\Models\UjianBerkas;
use App\Models\UjianDosen;
use App\Models\User;
use App\Notifications\Pemberitahuan;
use App\Support\KalenderKerja;
use App\Support\Pengaturan;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;

/**
 * Siklus seminar/sidang (fase 3: Seminar Proposal):
 * daftar (awal bulan) → verifikasi berkas staf → penguji (Koord. Skripsi) → jadwal staf
 * → hari-H (kehadiran & kuorum 3 dari 4 luring, audiens) → nilai rubrik → ketua mengunci hasil
 * → revisi disetujui PU, PP, dan 2 penguji → tahap skripsi berikutnya.
 */
class LayananUjian
{
    public function __construct(
        protected Pengaturan $pengaturan,
        protected KalenderKerja $kalender,
        protected PenyimpananBerkas $penyimpanan,
    ) {}

    // ---------------------------------------------------------------- Pendaftaran

    /** @return list<string> alasan belum bisa mendaftar Sempro; kosong = bisa. */
    public function hambatanSempro(Mahasiswa $m, ?Periode $periode): array
    {
        $s = $m->skripsiAktif;
        if (! $s) {
            return ['Belum ada skripsi aktif (judul & pembimbing belum ditetapkan).'];
        }

        $alasan = [];
        $sudah = $s->ujian()->where('jenis', 'sempro')->whereIn('status', [StatusUjian::RevisiDisetujui, StatusUjian::Selesai])->get()
            ->first(fn (Ujian $u) => $u->hasil !== HasilUjian::Ulang);
        if ($sudah) {
            return ['Anda sudah melaksanakan Seminar Proposal.'];
        }
        if (! in_array($s->tahap, [TahapSkripsi::Proposal, TahapSkripsi::Sempro], true)) {
            $alasan[] = 'Tahap skripsi bukan tahap proposal.';
        }
        if (! $m->lulusKompre()) {
            $alasan[] = 'Belum lulus Ujian Komprehensif.';
        }
        $sks = (int) $this->pengaturan->get('sempro.sks_min');
        if ((int) $m->sks_lulus < $sks) {
            $alasan[] = "SKS lulus {$m->sks_lulus}, minimal {$sks} SKS.";
        }
        if (! $this->accProposal($s)) {
            $alasan[] = 'ACC proposal (PU, PP, Koordinator Skripsi) belum lengkap.';
        }
        $berjalan = $s->ujian()->where('jenis', 'sempro')->berjalan()->with('periode')->first();
        if ($berjalan && (! $periode || $berjalan->periode_id !== $periode->id)) {
            $alasan[] = 'Masih ada pendaftaran Sempro periode '.$berjalan->periode->label().' yang berjalan.';
        }
        if (! $periode) {
            $alasan[] = 'Pendaftaran seminar sedang ditutup.';
        }

        return $alasan;
    }

    public function accProposal(Skripsi $s): ?PermohonanAcc
    {
        return $s->permohonanAcc()->where('jenis', 'acc_proposal')->where('status', 'disetujui')->latest('id')->first();
    }

    /** @return Collection<int, Persyaratan> */
    public function syarat(JenisUjian $jenis, Jalur $jalur): Collection
    {
        return Persyaratan::query()->untuk($jenis->value, $jalur->value)->with('template')->get();
    }

    /**
     * Daftar baru, atau kirim ulang setelah perbaikan di periode yang sama.
     *
     * @param  array<int, UploadedFile|null>  $berkas  persyaratan_id => file
     */
    public function daftar(Skripsi $s, JenisUjian $jenis, Periode $periode, array $berkas): Ujian
    {
        $m = $s->mahasiswa;
        abort_if($this->hambatanSempro($m, $periode) !== [], 422);

        return DB::transaction(function () use ($s, $jenis, $periode, $berkas, $m) {
            $u = $s->ujian()->where('jenis', $jenis->value)->where('periode_id', $periode->id)->berjalan()->first();
            $baru = ! $u;
            $sebelum = $s->ujian()->where('jenis', $jenis->value)->whereIn('status', [StatusUjian::BatalKuorum])->with(['berkas', 'dosen'])->first();

            if ($baru) {
                $u = Ujian::query()->create([
                    'skripsi_id' => $s->id, 'jenis' => $jenis, 'jalur' => $s->jalur, 'periode_id' => $periode->id,
                    'percobaan_ke' => 1 + $s->ujian()->where('jenis', $jenis->value)->where('hasil', HasilUjian::Ulang->value)->count(),
                    'status' => StatusUjian::Diajukan, 'judul' => $s->judul, 'sks_saat_daftar' => $m->sks_lulus,
                ]);
                foreach ($s->pembimbingAktif as $p) {
                    $u->dosen()->create(['dosen_id' => $p->dosen_id, 'peran' => $p->peran]);
                }
            } else {
                abort_unless(in_array($u->status, [StatusUjian::Diajukan, StatusUjian::Perbaikan], true), 422);
            }

            $syarat = $this->syarat($jenis, $s->jalur);
            $ada = $u->berkas()->get()->keyBy('persyaratan_id');
            // Daftar ulang setelah batal kuorum: berkas yang sudah valid tidak perlu diperiksa ulang.
            $lama = $baru && $sebelum ? $sebelum->berkas->where('status', 'valid')->keyBy('persyaratan_id') : collect();

            $kurang = [];
            foreach ($syarat as $p) {
                $file = $berkas[$p->id] ?? null;
                $row = $ada[$p->id] ?? null;
                if ($file instanceof UploadedFile) {
                    $b = $this->penyimpanan->simpan($file, "ujian/{$m->nim}/{$jenis->value}-{$u->percobaan_ke}", $u);
                    UjianBerkas::query()->updateOrCreate(['ujian_id' => $u->id, 'persyaratan_id' => $p->id], [
                        'berkas_id' => $b->id, 'status' => 'menunggu', 'catatan' => null, 'diperiksa_oleh' => null, 'diperiksa_at' => null,
                    ]);
                } elseif (! $row && ($l = $lama[$p->id] ?? null)) {
                    $u->berkas()->create($l->only(['persyaratan_id', 'berkas_id', 'status', 'diperiksa_oleh', 'diperiksa_at']));
                } elseif ($p->wajib && (! $row || ! $row->berkas_id || $row->status === 'ditolak')) {
                    $kurang[$p->id] = $row?->status === 'ditolak' ? 'Unggah perbaikan berkas ini.' : 'Berkas wajib diunggah.';
                }
            }
            if ($kurang) {
                throw ValidationException::withMessages(collect($kurang)->mapWithKeys(fn ($v, $k) => ["berkas.$k" => $v])->all());
            }

            $u->update(['status' => StatusUjian::Diajukan, 'catatan' => null]);
            if ($s->tahap === TahapSkripsi::Proposal) {
                $s->update(['tahap' => TahapSkripsi::Sempro]);
            }

            if ($baru && $sebelum) {
                // Penguji yang sama ditetapkan kembali.
                foreach ($sebelum->dosen->whereIn('peran', ['ketua', 'anggota']) as $d) {
                    $u->dosen()->firstOrCreate(['peran' => $d->peran], ['dosen_id' => $d->dosen_id, 'ditetapkan_oleh' => $d->ditetapkan_oleh]);
                }
            }
            $this->periksaLengkap($u->fresh());
            if ($u->fresh()->status === StatusUjian::Diajukan) {
                $this->kabariPeran(Peran::Staf, "Pendaftar {$jenis->singkat()} baru", "{$m->nama} ({$m->nim}) mendaftar {$jenis->label()} {$periode->label()}.", route('kelola.ujian', ['periode' => $periode->id]));
            }

            return $u->fresh();
        });
    }

    public function batalkan(Ujian $u): void
    {
        abort_unless(in_array($u->status, [StatusUjian::Diajukan, StatusUjian::Perbaikan], true), 422);
        $u->update(['status' => StatusUjian::Dibatalkan]);
        if (! $u->skripsi->ujian()->where('jenis', $u->jenis->value)->whereNot('id', $u->id)->exists()) {
            $u->skripsi->update(['tahap' => TahapSkripsi::Proposal]);
        }
    }

    // ---------------------------------------------------------------- Verifikasi berkas (staf)

    public function periksaBerkas(UjianBerkas $b, string $status, ?string $catatan, User $staf): void
    {
        abort_unless(in_array($b->ujian->status, [StatusUjian::Diajukan], true), 422);
        abort_unless(in_array($status, ['valid', 'ditolak', 'menunggu'], true), 422);
        if ($status === 'ditolak' && blank($catatan)) {
            throw ValidationException::withMessages(['catatan' => 'Tulis alasan penolakan agar mahasiswa bisa memperbaiki.']);
        }
        $b->update([
            'status' => $status, 'catatan' => $status === 'ditolak' ? $catatan : null,
            'diperiksa_oleh' => $status === 'menunggu' ? null : $staf->id, 'diperiksa_at' => $status === 'menunggu' ? null : now(),
        ]);
    }

    /** Selesai memeriksa: semua valid → terverifikasi; ada ditolak → kembali ke mahasiswa. */
    public function selesaiVerifikasi(Ujian $u, User $staf): void
    {
        abort_unless($u->status === StatusUjian::Diajukan, 422);
        $berkas = $u->berkas()->with('persyaratan')->get();
        if ($berkas->contains('status', 'menunggu')) {
            throw ValidationException::withMessages(['verifikasi' => 'Masih ada berkas yang belum diperiksa.']);
        }

        $ditolak = $berkas->where('status', 'ditolak');
        if ($ditolak->isNotEmpty()) {
            $u->update(['status' => StatusUjian::Perbaikan]);
            $daftar = $ditolak->map(fn ($b) => "• {$b->persyaratan->nama}: {$b->catatan}")->implode("\n");
            $this->kabariMahasiswa($u, 'Berkas '.$u->jenis->singkat().' perlu diperbaiki', "Perbaiki sebelum periode ditutup ({$u->periode->tutup->translatedFormat('j F Y')}):\n{$daftar}");

            return;
        }

        $u->update(['diverifikasi_oleh' => $staf->id, 'diverifikasi_at' => now()]);
        $this->periksaLengkap($u->fresh());
    }

    /** Pindahkan ke tahap berikutnya bila semua syarat wajib valid. */
    protected function periksaLengkap(Ujian $u): void
    {
        if ($u->status !== StatusUjian::Diajukan) {
            return;
        }
        $valid = $u->berkas()->where('status', 'valid')->pluck('persyaratan_id');
        $wajib = $this->syarat($u->jenis, $u->jalur)->where('wajib', true)->pluck('id');
        if ($wajib->diff($valid)->isNotEmpty()) {
            return;
        }

        $punyaPenguji = $u->dosen()->whereIn('peran', ['ketua', 'anggota'])->count() === 2;
        $u->update(['status' => $punyaPenguji ? StatusUjian::PengujiDitetapkan : StatusUjian::Terverifikasi, 'diverifikasi_at' => $u->diverifikasi_at ?? now()]);
        $this->kabariMahasiswa($u, 'Berkas '.$u->jenis->singkat().' lengkap', $punyaPenguji
            ? 'Berkas Anda valid. Jadwal diumumkan setelah periode pendaftaran ditutup.'
            : 'Berkas Anda valid. Koordinator Skripsi akan menetapkan dosen penguji.');
        if (! $punyaPenguji) {
            $m = $u->skripsi->mahasiswa;
            $this->kabariPeran(Peran::KoordinatorSkripsi, 'Tetapkan penguji '.$u->jenis->singkat(), "{$m->nama} ({$m->nim}) lolos verifikasi berkas dan menunggu 2 dosen penguji.", route('koord.penguji'));
        }
    }

    // ---------------------------------------------------------------- Penguji (Koordinator Skripsi)

    /** Alasan dosen tidak bisa menjadi ketua/anggota penguji ujian ini; null = bisa. */
    public function alasanPenguji(Ujian $u, Dosen $d, string $peran): ?string
    {
        if ($u->dosen->whereIn('peran', ['pu', 'pp'])->contains('dosen_id', $d->id)) {
            return 'Pembimbing mahasiswa ini';
        }
        if ($peran === 'ketua') {
            // Ketua: homebase, min. Lektor atau AA bergelar S3 (sama dengan syarat PU).
            return $d->alasanTidakMemenuhi('pu') ? str_replace('PU', 'Ketua penguji', $d->alasanTidakMemenuhi('pu')) : null;
        }

        return $d->alasanTidakMemenuhi('pp');
    }

    public function tetapkanPenguji(Ujian $u, Dosen $ketua, Dosen $anggota, User $oleh): void
    {
        abort_unless(in_array($u->status, [StatusUjian::Terverifikasi, StatusUjian::PengujiDitetapkan, StatusUjian::Dijadwalkan], true), 422);
        $u->load('dosen');
        $galat = [];
        if ($ketua->id === $anggota->id) {
            $galat['anggotaId'] = 'Ketua dan anggota penguji harus berbeda.';
        }
        if ($a = $this->alasanPenguji($u, $ketua, 'ketua')) {
            $galat['ketuaId'] = $a.'.';
        }
        if ($a = $this->alasanPenguji($u, $anggota, 'anggota')) {
            $galat['anggotaId'] = $a.'.';
        }
        if ($galat) {
            throw ValidationException::withMessages($galat);
        }

        DB::transaction(function () use ($u, $ketua, $anggota, $oleh) {
            $lama = $u->dosen->whereIn('peran', ['ketua', 'anggota'])->pluck('dosen_id', 'peran');
            $u->dosen()->whereIn('peran', ['ketua', 'anggota'])->delete();
            foreach (['ketua' => $ketua, 'anggota' => $anggota] as $peran => $d) {
                $u->dosen()->create(['dosen_id' => $d->id, 'peran' => $peran, 'ditetapkan_oleh' => $oleh->id]);
                if (($lama[$peran] ?? null) !== $d->id) {
                    $m = $u->skripsi->mahasiswa;
                    $d->user?->notify(new Pemberitahuan(
                        'Penguji '.$u->jenis->singkat(),
                        'Anda ditetapkan sebagai '.strtolower(Ujian::PERAN[$peran])." {$u->jenis->label()} {$m->nama} ({$m->nim}). Tandai tanggal yang tidak bisa di halaman Ujian saya.",
                        route('dosen.ujian'), 'award',
                    ));
                }
            }
            if ($u->status === StatusUjian::Terverifikasi) {
                $u->update(['status' => StatusUjian::PengujiDitetapkan]);
                $this->kabariPeran(Peran::Staf, 'Seminar siap dijadwalkan', "{$u->skripsi->mahasiswa->nama}: penguji sudah ditetapkan.", route('kelola.ujian', ['periode' => $u->periode_id]));
            }
        });
    }

    // ---------------------------------------------------------------- Jadwal (staf)

    public function durasi(): int
    {
        return max(30, (int) $this->pengaturan->get('ujian.durasi_menit'));
    }

    /**
     * Cek jadwal. `bentrok` = ditolak (dosen/ruang/mahasiswa sudah punya ujian di jam itu, hari libur);
     * `peringatan` = boleh dipaksa (dosen menandai tidak tersedia, bukan hari kerja dosen).
     *
     * @return array{bentrok: list<string>, peringatan: list<string>}
     */
    public function cekJadwal(Ujian $u, CarbonInterface $mulai, ?string $ruang): array
    {
        $mulai = CarbonImmutable::parse($mulai);
        $selesai = $mulai->addMinutes($this->durasi());
        $bentrok = $peringatan = [];
        $u->loadMissing('dosen.dosen');

        if ($this->kalender->isLibur($mulai)) {
            $bentrok[] = 'Tanggal ini hari libur.';
        } elseif (! $this->kalender->isHariKerja(KalenderKerja::DOSEN, $mulai)) {
            $peringatan[] = 'Bukan hari kerja dosen.';
        }

        $lain = Ujian::query()->whereKeyNot($u->id)->whereIn('status', [StatusUjian::Dijadwalkan, StatusUjian::Berlangsung])
            ->where('jadwal_mulai', '<', $selesai)->where('jadwal_selesai', '>', $mulai)
            ->with(['dosen', 'skripsi.mahasiswa'])->get();
        foreach ($lain as $l) {
            if ($ruang && $l->ruang === $ruang) {
                $bentrok[] = "{$ruang} dipakai {$l->jenis->singkat()} {$l->skripsi->mahasiswa->nama} ({$l->jadwal_mulai->format('H:i')}).";
            }
            foreach ($u->dosen as $d) {
                if ($l->dosen->contains('dosen_id', $d->dosen_id)) {
                    $bentrok[] = "{$d->dosen->nama} sudah menguji/membimbing {$l->skripsi->mahasiswa->nama} pada jam itu.";
                }
            }
        }

        $sesi = $mulai->hour < 12 ? 'pagi' : 'siang';
        $tidak = DosenTidakTersedia::query()->whereIn('dosen_id', $u->dosen->pluck('dosen_id'))->whereDate('tanggal', $mulai->toDateString())
            ->where(fn ($q) => $q->whereNull('sesi')->orWhere('sesi', $sesi))->with('dosen')->get();
        foreach ($tidak as $t) {
            $peringatan[] = "{$t->dosen->nama} menandai tidak tersedia".($t->sesi ? " ({$t->sesi})" : '').($t->keterangan ? ": {$t->keterangan}" : '').'.';
        }

        return ['bentrok' => array_values(array_unique($bentrok)), 'peringatan' => $peringatan];
    }

    public function jadwalkan(Ujian $u, CarbonInterface $mulai, string $ruang, ?string $tautan, bool $abaikanPeringatan = false): void
    {
        abort_unless(in_array($u->status, [StatusUjian::PengujiDitetapkan, StatusUjian::Dijadwalkan], true), 422);
        $cek = $this->cekJadwal($u, $mulai, $ruang);
        if ($cek['bentrok']) {
            throw ValidationException::withMessages(['jadwal' => $cek['bentrok']]);
        }
        if ($cek['peringatan'] && ! $abaikanPeringatan) {
            throw ValidationException::withMessages(['peringatan' => $cek['peringatan']]);
        }

        $mulai = CarbonImmutable::parse($mulai);
        $ubah = $u->status === StatusUjian::Dijadwalkan;
        $u->update([
            'jadwal_mulai' => $mulai, 'jadwal_selesai' => $mulai->addMinutes($this->durasi()), 'ruang' => $ruang,
            'tautan_daring' => $tautan ?: null, 'status' => StatusUjian::Dijadwalkan,
        ]);

        $m = $u->skripsi->mahasiswa;
        $waktu = $mulai->translatedFormat('l, j F Y H:i');
        $batas = $this->batasNaskah($u);
        $this->kabariMahasiswa($u, ($ubah ? 'Jadwal diubah: ' : 'Jadwal ').$u->jenis->label(), "{$waktu}, {$ruang}. Serahkan naskah fisik ke 2 pembimbing dan 2 penguji paling lambat {$batas->translatedFormat('l, j F Y')}.");
        foreach ($u->dosen()->with('dosen.user')->get() as $d) {
            $d->dosen->user?->notify(new Pemberitahuan(
                ($ubah ? 'Jadwal diubah: ' : 'Jadwal ').$u->jenis->singkat()." {$m->nama}",
                "{$waktu}, {$ruang}. Anda sebagai ".strtolower($d->peranLabel()).'.',
                route('dosen.ujian'), 'calendar',
            ));
        }
    }

    /** Batas penyerahan naskah fisik: H-n hari kerja dosen sebelum jadwal. */
    public function batasNaskah(Ujian $u): CarbonImmutable
    {
        $n = (int) $this->pengaturan->get('ujian.naskah_hari');
        $t = CarbonImmutable::parse($u->jadwal_mulai)->startOfDay();
        $hitung = 0;
        while ($hitung < $n) {
            $t = $t->subDay();
            if ($this->kalender->isHariKerja(KalenderKerja::DOSEN, $t)) {
                $hitung++;
            }
        }

        return $t;
    }

    public function tandaiNaskahDiserahkan(Ujian $u): void
    {
        abort_unless($u->status === StatusUjian::Dijadwalkan, 422);
        $u->update(['naskah_diserahkan_at' => now()]);
    }

    public function konfirmasiNaskah(UjianDosen $d): void
    {
        abort_unless($d->ujian->status === StatusUjian::Dijadwalkan, 422);
        $d->update(['naskah_diterima_at' => $d->naskah_diterima_at ? null : now()]);
    }

    // ---------------------------------------------------------------- Hari-H (staf)

    /** @param array<int, string|null> $kehadiran ujian_dosen.id => luring|daring|tidak */
    public function catatKehadiran(Ujian $u, array $kehadiran): void
    {
        abort_unless(in_array($u->status, [StatusUjian::Dijadwalkan, StatusUjian::Berlangsung], true), 422);
        if ($u->jadwal_mulai->isAfter(now()->endOfDay())) {
            throw ValidationException::withMessages(['kehadiran' => 'Kehadiran dicatat pada hari pelaksanaan.']);
        }
        foreach ($u->dosen as $d) {
            $k = $kehadiran[$d->id] ?? null;
            if (! array_key_exists($k, UjianDosen::KEHADIRAN)) {
                throw ValidationException::withMessages(['kehadiran' => 'Isi kehadiran keempat dosen.']);
            }
            $d->update(['kehadiran' => $k]);
        }

        $u->load('dosen');
        if ($u->jumlahLuring() >= 3) {
            $u->update(['status' => StatusUjian::Berlangsung]);

            return;
        }

        abort_if($u->status === StatusUjian::Berlangsung && $u->dosen->whereNotNull('dinilai_at')->isNotEmpty(), 422);
        $u->update(['status' => StatusUjian::BatalKuorum]);
        $this->kabariMahasiswa($u, $u->jenis->singkat().' tidak dapat dilaksanakan', 'Dosen yang hadir luring kurang dari 3 dari 4. Silakan daftar ulang pada periode bulan berikutnya; berkas yang sudah valid tidak perlu diperiksa ulang.');
    }

    public function tambahAudiens(Ujian $u, string $nim, User $oleh, string $metode = 'manual'): KehadiranAudiens
    {
        abort_unless(in_array($u->status, [StatusUjian::Dijadwalkan, StatusUjian::Berlangsung, StatusUjian::Selesai], true), 422);
        $m = Mahasiswa::query()->where('nim', trim($nim))->first();
        if (! $m) {
            throw ValidationException::withMessages(['nim' => 'NPM tidak ditemukan.']);
        }
        if ($m->id === $u->skripsi->mahasiswa_id) {
            throw ValidationException::withMessages(['nim' => 'Penyaji tidak dihitung sebagai audiens.']);
        }
        if ($m->status !== 'aktif') {
            throw ValidationException::withMessages(['nim' => 'Audiens harus mahasiswa aktif.']);
        }

        return KehadiranAudiens::query()->firstOrCreate(['ujian_id' => $u->id, 'mahasiswa_id' => $m->id], ['metode' => $metode, 'dicatat_oleh' => $oleh->id]);
    }

    /**
     * Komposisi audiens (Panduan §2.3): min. 15, dengan 10 belum Sempro + 5 belum Semhas, atau 15 belum keduanya.
     *
     * @return array{total: int, belum_sempro: int, belum_semhas: int, memenuhi: bool, min: int}
     */
    public function komposisiAudiens(Ujian $u): array
    {
        $ids = $u->audiens()->pluck('mahasiswa_id');
        $lulus = fn (string $jenis) => Ujian::query()->where('jenis', $jenis)->whereIn('status', [StatusUjian::Selesai, StatusUjian::RevisiDisetujui])
            ->whereHas('skripsi', fn ($q) => $q->whereIn('mahasiswa_id', $ids))->with('skripsi:id,mahasiswa_id')->get()->pluck('skripsi.mahasiswa_id')->unique();
        $sudahSempro = $lulus('sempro');
        $sudahSemhas = $lulus('semhas');
        $belumSempro = $ids->diff($sudahSempro)->count();
        $belumSemhas = $ids->diff($sudahSemhas)->count();
        $belumKeduanya = $ids->diff($sudahSempro)->diff($sudahSemhas)->count();
        $min = (int) $this->pengaturan->get('ujian.min_audiens');

        return [
            'total' => $ids->count(), 'belum_sempro' => $belumSempro, 'belum_semhas' => $belumSemhas, 'min' => $min,
            'memenuhi' => $ids->count() >= $min && (($belumSempro >= 10 && $belumSemhas >= 5) || $belumKeduanya >= $min),
        ];
    }

    // ---------------------------------------------------------------- Penilaian

    /** @return list<array{kode: string, nama: string, bobot: int}> */
    public function rubrik(JenisUjian $jenis): array
    {
        return config("simtama.rubrik.{$jenis->value}", []);
    }

    /** @param array<string, numeric> $skor */
    public function nilai(UjianDosen $d, array $skor, ?string $catatan): void
    {
        $u = $d->ujian;
        abort_unless($u->status === StatusUjian::Berlangsung, 422);
        abort_if($d->kehadiran === 'tidak' || $d->kehadiran === null, 403);

        $rubrik = $this->rubrik($u->jenis);
        $bersih = [];
        $total = 0.0;
        foreach ($rubrik as $r) {
            $v = $skor[$r['kode']] ?? null;
            if (! is_numeric($v) || $v < 1 || $v > 100) {
                throw ValidationException::withMessages(["skor.{$r['kode']}" => 'Isi 1–100.']);
            }
            $bersih[$r['kode']] = (float) $v;
            $total += $v * $r['bobot'] / 100;
        }
        $d->update(['skor' => $bersih, 'nilai' => round($total, 2), 'catatan' => $catatan ?: null, 'dinilai_at' => now()]);
    }

    /** @return list<string> */
    public function hambatanKunci(Ujian $u): array
    {
        if ($u->status !== StatusUjian::Berlangsung) {
            return ['Ujian belum berlangsung.'];
        }
        $belum = $u->dosen->filter(fn ($d) => in_array($d->kehadiran, ['luring', 'daring'], true) && ! $d->dinilai_at);

        return $belum->map(fn ($d) => 'Nilai '.strtolower($d->peranLabel()).' belum diisi.')->values()->all();
    }

    public function kunci(Ujian $u, HasilUjian $hasil, ?string $catatan): void
    {
        $u->load('dosen');
        if ($h = $this->hambatanKunci($u)) {
            throw ValidationException::withMessages(['hasil' => $h]);
        }
        $nilai = round((float) $u->dosen->whereNotNull('nilai')->avg('nilai'), 2);
        $batas = $this->kalender->batasRevisi($hasil->value, today());

        DB::transaction(function () use ($u, $hasil, $catatan, $nilai, $batas) {
            $u->update([
                'status' => StatusUjian::Selesai, 'hasil' => $hasil, 'nilai' => $nilai, 'catatan' => $catatan ?: null,
                'batas_revisi' => $batas, 'dikunci_at' => now(),
            ]);
        });

        $pesan = $hasil === HasilUjian::Ulang
            ? 'Hasil: '.$u->jenis->label().' ulang. Silakan perbaiki proposal bersama pembimbing dan daftar kembali (paling lama 6 bulan).'
            : "Hasil: {$hasil->label()}. Unggah revisi paling lambat {$batas->translatedFormat('j F Y')} untuk disetujui PU, PP, dan 2 penguji.";
        $this->kabariMahasiswa($u, 'Hasil '.$u->jenis->label(), $pesan);
    }

    // ---------------------------------------------------------------- Revisi

    public function unggahRevisi(Ujian $u, UploadedFile $file, ?string $catatan): RevisiUjian
    {
        abort_unless($u->dalamRevisi(), 422);
        $m = $u->skripsi->mahasiswa;
        $b = $this->penyimpanan->simpan($file, "ujian/{$m->nim}/{$u->jenis->value}-{$u->percobaan_ke}/revisi", $u);
        $r = $u->revisi()->create(['versi' => (int) $u->revisi()->max('versi') + 1, 'berkas_id' => $b->id, 'catatan' => $catatan ?: null]);

        foreach ($u->dosen()->with('dosen.user')->get() as $d) {
            if ($d->revisi_status === 'setuju') {
                continue; // persetujuan sebelumnya tetap berlaku
            }
            $d->update(['revisi_status' => 'menunggu', 'revisi_catatan' => null, 'revisi_at' => null]);
            $d->dosen->user?->notify(new Pemberitahuan('Revisi '.$u->jenis->singkat()." {$m->nama}", "Revisi versi {$r->versi} menunggu persetujuan Anda.", route('dosen.ujian'), 'file'));
        }

        return $r;
    }

    public function putuskanRevisi(UjianDosen $d, bool $setuju, ?string $catatan): void
    {
        $u = $d->ujian;
        abort_unless($u->dalamRevisi() && $d->revisi_status === 'menunggu', 422);
        if (! $setuju && blank($catatan)) {
            throw ValidationException::withMessages(['revisiCatatan' => 'Tulis bagian yang masih perlu diperbaiki.']);
        }
        $d->update(['revisi_status' => $setuju ? 'setuju' : 'perbaiki', 'revisi_catatan' => $catatan ?: null, 'revisi_at' => now()]);

        if (! $setuju) {
            $this->kabariMahasiswa($u, 'Revisi perlu diperbaiki', "{$d->dosen->nama} ({$d->peranLabel()}): {$catatan}");

            return;
        }
        if ($u->dosen()->where('revisi_status', 'setuju')->count() < $u->dosen()->count()) {
            return;
        }

        DB::transaction(function () use ($u) {
            $u->update(['status' => StatusUjian::RevisiDisetujui, 'revisi_selesai_at' => now()]);
            if ($u->jenis === JenisUjian::Sempro) {
                $u->skripsi->update(['tahap' => $u->jalur === Jalur::Publikasi ? TahapSkripsi::Artikel : TahapSkripsi::Penelitian]);
            }
        });
        $lanjut = $u->jalur === Jalur::Publikasi ? 'penyusunan artikel' : 'penelitian';
        $this->kabariMahasiswa($u, 'Revisi '.$u->jenis->singkat().' disetujui', "Semua dosen menyetujui revisi. Skripsi Anda masuk tahap {$lanjut}.");
    }

    // ---------------------------------------------------------------- Periode

    /** Pendaftaran yang belum valid saat periode tutup menjadi gugur. */
    public function gugurkan(?CarbonInterface $hariIni = null): int
    {
        $t = CarbonImmutable::parse($hariIni ?? today())->toDateString();
        $gugur = Ujian::query()->whereIn('status', [StatusUjian::Diajukan, StatusUjian::Perbaikan])
            ->whereHas('periode', fn ($q) => $q->whereDate('tutup', '<', $t))->with(['skripsi.mahasiswa.user', 'periode'])->get();

        foreach ($gugur as $u) {
            $u->update(['status' => StatusUjian::Gugur]);
            $this->kabariMahasiswa($u, 'Pendaftaran '.$u->jenis->singkat().' gugur', "Berkas belum lengkap saat periode {$u->periode->label()} ditutup. Silakan daftar kembali pada periode berikutnya.");
        }

        return $gugur->count();
    }

    // ---------------------------------------------------------------- Notifikasi

    protected function kabariMahasiswa(Ujian $u, string $judul, string $pesan): void
    {
        $u->skripsi->mahasiswa->user?->notify(new Pemberitahuan($judul, $pesan, route('mahasiswa.ujian'), 'award'));
    }

    protected function kabariPeran(Peran $peran, string $judul, string $pesan, string $url): void
    {
        $users = User::role($peran->value)->where('is_active', true)->get();
        Notification::send($users, new Pemberitahuan($judul, $pesan, $url, 'award'));
    }
}
