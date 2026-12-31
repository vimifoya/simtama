<?php

namespace App\Services;

use App\Enums\HasilUjian;
use App\Enums\Jalur;
use App\Enums\JenisUjian;
use App\Enums\Peran;
use App\Enums\StatusUjian;
use App\Enums\TahapSkripsi;
use App\Models\Dosen;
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
use App\Support\RantaiPersetujuan;
use App\Support\SyaratAlur;
use App\Support\TemplatPesan;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;

/**
 * Siklus seminar/sidang (Sempro, Semhas, Sidang):
 * daftar (awal bulan) → verifikasi berkas staf → penguji (Koord. Skripsi) → jadwal staf
 * → hari-H (kehadiran & kuorum minimal luring dari pengaturan, audiens) → nilai rubrik → ketua mengunci hasil
 * → revisi disetujui PU, PP, dan 2 penguji → tahap skripsi berikutnya.
 */
class LayananUjian
{
    public function __construct(
        protected Pengaturan $pengaturan,
        protected KalenderKerja $kalender,
        protected PenyimpananBerkas $penyimpanan,
        protected AkunOtomatis $akun,
    ) {}

    // ---------------------------------------------------------------- Pendaftaran

    /** @return list<string> alasan belum bisa mendaftar Sempro; kosong = bisa. */
    public function hambatanSempro(Mahasiswa $m, ?Periode $periode): array
    {
        return $this->hambatan($m, JenisUjian::Sempro, $periode);
    }

    /** Jenis seminar/sidang yang sedang relevan bagi skripsi ini (menurut tahap). */
    public function jenisUntuk(Skripsi $s): JenisUjian
    {
        return match ($s->tahap) {
            TahapSkripsi::Proposal, TahapSkripsi::Sempro => JenisUjian::Sempro,
            TahapSkripsi::Penelitian, TahapSkripsi::Semhas => $s->jalur === Jalur::Publikasi ? JenisUjian::Sidang : JenisUjian::Semhas,
            default => JenisUjian::Sidang,
        };
    }

    /** Ujian jenis ini yang sudah dinyatakan lulus (bukan Ulang); opsional harus sudah selesai revisi. */
    public function lulus(Skripsi $s, JenisUjian $jenis, bool $revisiSelesai = false): ?Ujian
    {
        $status = $revisiSelesai ? [StatusUjian::RevisiDisetujui] : [StatusUjian::RevisiDisetujui, StatusUjian::Selesai];

        return $s->ujian()->where('jenis', $jenis->value)->whereIn('status', $status)->get()
            ->first(fn (Ujian $u) => $u->hasil !== HasilUjian::Ulang);
    }

    /**
     * Batas waktu antar-tahap dari tabel syarat alur (bawaan Panduan §2.3–2.4: Semhas ≤ 12 bulan setelah Sempro, Sidang reguler
     * ≤ 3 bulan setelah Semhas, Sidang publikasi ≤ 6 bulan setelah Sempro; 0 = tanpa batas).
     * Lewat batas → syarat berkondisi "lewat_batas" (surat keterangan PU & PP) menjadi wajib.
     *
     * @return array{dari: string, bulan: int, tanggal: CarbonImmutable, batas: CarbonImmutable, lewat: bool}|null
     */
    public function batasWaktu(Skripsi $s, JenisUjian $jenis, ?CarbonInterface $pada = null): ?array
    {
        $sebelum = $this->sebelumnya($s, $jenis);
        $bulan = $sebelum ? (int) SyaratAlur::nilai('batas', $jenis, SyaratAlur::kelompok($s->mahasiswa, $s)) : 0;
        if (! $bulan) {
            return null;
        }
        $u = $this->lulus($s, $sebelum);
        if (! $u?->jadwal_mulai) {
            return null;
        }
        $tgl = CarbonImmutable::parse($u->jadwal_mulai)->startOfDay();
        $batas = $tgl->addMonthsNoOverflow($bulan);

        return ['dari' => $sebelum->singkat(), 'bulan' => $bulan, 'tanggal' => $tgl, 'batas' => $batas, 'lewat' => CarbonImmutable::parse($pada ?? today())->gt($batas)];
    }

    /**
     * Syarat otomatis per jenis untuk ditampilkan (label, terpenuhi, keterangan).
     *
     * @return list<array{0: string, 1: bool, 2: ?string}>
     */
    public function cek(Mahasiswa $m, JenisUjian $jenis): array
    {
        $s = $m->skripsiAktif;
        if (! $s) {
            return [];
        }
        $kelompok = SyaratAlur::kelompok($m, $s);
        $n = fn (string $syarat) => SyaratAlur::nilai($syarat, $jenis, $kelompok);
        $bimbingan = app(LayananBimbingan::class);
        $cek = [];
        if ($n('kompre')) {
            $cek[] = ['Lulus Ujian Komprehensif', $m->lulusKompre(), null];
        }
        if ($n('akademik') && ($akademik = app(LayananAkademik::class)->cek($m))) {
            $cek[] = $akademik;
        }
        if ($sks = $n('sks')) {
            $cek[] = ["SKS lulus minimal {$sks}", (int) $m->sks_lulus >= $sks, $m->sks_lulus.' SKS'];
        }
        if ($ipk = $n('ipk')) {
            $cek[] = ['IPK minimal '.number_format($ipk, 2), $m->ipk !== null && (float) $m->ipk >= $ipk, $m->ipk !== null ? number_format((float) $m->ipk, 2) : 'belum diisi'];
        }
        if ($sebelum = $this->sebelumnya($s, $jenis)) {
            $lalu = $this->lulus($s, $sebelum, true);
            $cek[] = ["Revisi {$sebelum->label()} disetujui", (bool) $lalu, null];
            if ($jenis === JenisUjian::Sidang && $s->jalur === Jalur::Publikasi) {
                $artikel = app(LayananArtikel::class);
                $loa = $artikel->diterima($s);
                $cek[] = $n('loa') ? ['Artikel diterima (LoA)', (bool) $loa, $loa?->venue] : ['Artikel sudah dikirim ke jurnal/prosiding', $loa || $artikel->berjalan($s), null];
            }
            if ($min = $n('jeda')) {
                $boleh = $lalu?->jadwal_mulai ? CarbonImmutable::parse($lalu->jadwal_mulai)->startOfDay()->addMonthsNoOverflow($min) : null;
                $cek[] = ["Minimal {$min} bulan sejak {$sebelum->singkat()}", $boleh !== null && ! today()->lt($boleh), $boleh ? 'mulai '.$boleh->translatedFormat('j M Y') : null];
            }
        }
        $acc = self::ACC[$jenis->value];
        if ($n('acc')) {
            $awalan = $jenis === JenisUjian::Sempro ? 'ACC proposal ' : 'Rekomendasi ';
            $cek[] = [$awalan.RantaiPersetujuan::teks($acc), (bool) $bimbingan->disetujui($s, $acc), null];
        } elseif ($min = $n('log')) {
            $ada = $bimbingan->jumlahDisetujui($s, $bimbingan->faseAcc($s, $acc));
            $cek[] = ["Minimal {$min} log bimbingan disetujui", $ada >= $min, "{$ada} log"];
        }

        return $cek;
    }

    /** Permohonan persetujuan yang membuka pendaftaran tiap ujian. */
    public const ACC = ['sempro' => 'acc_proposal', 'semhas' => 'rekomendasi_semhas', 'sidang' => 'rekomendasi_sidang'];

    /** Seminar yang harus selesai sebelum ujian ini. */
    public function sebelumnya(Skripsi $s, JenisUjian $jenis): ?JenisUjian
    {
        return match ($jenis) {
            JenisUjian::Sempro => null,
            JenisUjian::Semhas => JenisUjian::Sempro,
            JenisUjian::Sidang => $s->jalur === Jalur::Publikasi ? JenisUjian::Sempro : JenisUjian::Semhas,
        };
    }

    /** @return list<string> alasan belum bisa mendaftar; kosong = bisa. */
    public function hambatan(Mahasiswa $m, JenisUjian $jenis, ?Periode $periode): array
    {
        $s = $m->skripsiAktif;
        if (! $s) {
            return ['Belum ada skripsi aktif (judul & pembimbing belum ditetapkan).'];
        }
        if ($this->lulus($s, $jenis)) {
            return ["Anda sudah melaksanakan {$jenis->label()}."];
        }

        $alasan = [];
        $tahapBoleh = match ($jenis) {
            JenisUjian::Sempro => [TahapSkripsi::Proposal, TahapSkripsi::Sempro],
            JenisUjian::Semhas => [TahapSkripsi::Penelitian, TahapSkripsi::Semhas],
            JenisUjian::Sidang => [TahapSkripsi::Sidang],
        };
        if ($jenis === JenisUjian::Semhas && $s->jalur !== Jalur::Reguler) {
            return ['Seminar Hasil hanya untuk jalur reguler.'];
        }
        if (! in_array($s->tahap, $tahapBoleh, true)) {
            $alasan[] = "Tahap skripsi saat ini: {$s->tahap->label()}.";
        }
        $berjalan = $s->ujian()->where('jenis', $jenis->value)->berjalan()->with('periode')->first();
        // Melengkapi berkas pendaftaran yang sudah masuk: syarat tidak diperiksa ulang walau aturannya baru berubah.
        $lanjut = $berjalan && $periode && $berjalan->periode_id === $periode->id;
        foreach ($lanjut ? [] : $this->cek($m, $jenis) as [$label, $ok, $ket]) {
            if (! $ok && str_starts_with($label, 'Data akademik')) {
                array_push($alasan, ...app(LayananAkademik::class)->hambatan($m));
            } elseif (! $ok) {
                $alasan[] = str_starts_with($label, 'SKS') ? "SKS lulus {$m->sks_lulus}, minimal ".SyaratAlur::nilai('sks', $jenis, SyaratAlur::kelompok($m, $s)).' SKS.' : "Belum terpenuhi: {$label}.";
            }
        }
        if ($berjalan && (! $periode || $berjalan->periode_id !== $periode->id)) {
            $alasan[] = "Masih ada pendaftaran {$jenis->singkat()} periode ".$berjalan->periode->label().' yang berjalan.';
        }
        if (! $periode) {
            $alasan[] = 'Pendaftaran seminar & sidang sedang ditutup.';
        }

        return $alasan;
    }

    public function accProposal(Skripsi $s): ?PermohonanAcc
    {
        return $s->permohonanAcc()->where('jenis', 'acc_proposal')->where('status', 'disetujui')->latest('id')->first();
    }

    /**
     * Syarat berkas aktif. Syarat berkondisi "lewat_batas" hanya ikut bila skripsi melewati batas waktu antar-tahap.
     *
     * @return Collection<int, Persyaratan>
     */
    public function syarat(JenisUjian|string $jenis, Jalur $jalur, ?Skripsi $s = null): Collection
    {
        $untuk = $jenis instanceof JenisUjian ? $jenis->value : $jenis;
        $lewat = $s && $jenis instanceof JenisUjian && ($this->batasWaktu($s, $jenis)['lewat'] ?? false);

        return Persyaratan::query()->untuk($untuk, $jalur->value)->with('template')->get()
            ->filter(fn (Persyaratan $p) => $p->kondisi === null || ($p->kondisi === 'lewat_batas' && $lewat))->values();
    }

    /**
     * Daftar baru, atau kirim ulang setelah perbaikan di periode yang sama.
     *
     * @param  array<int, UploadedFile|null>  $berkas  persyaratan_id => file
     * @param  array{skor_toefl?: int, persen_turnitin?: float}  $data  khusus sidang
     */
    public function daftar(Skripsi $s, JenisUjian $jenis, Periode $periode, array $berkas, array $data = []): Ujian
    {
        $m = $s->mahasiswa;
        abort_if($this->hambatan($m, $jenis, $periode) !== [], 422);
        $data = $jenis === JenisUjian::Sidang ? $this->validasiSidang($data, $s) : [];

        return DB::transaction(function () use ($s, $jenis, $periode, $berkas, $m, $data) {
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

            $syarat = $this->syarat($jenis, $s->jalur, $s);
            $ada = $u->berkas()->get()->keyBy('persyaratan_id');
            // Daftar ulang setelah batal kuorum: berkas yang sudah valid tidak perlu diperiksa ulang.
            $lama = $baru && $sebelum ? $sebelum->berkas->where('status', 'valid')->keyBy('persyaratan_id') : collect();
            // Berkas yang sama (mis. laporan PPL/KP) cukup diunggah sekali: dipakai dari tahap sebelumnya.
            $tersimpan = $this->berkasTersimpan($m, $syarat, $u);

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
                } elseif (! $row && ($l = $tersimpan[$p->id] ?? null)) {
                    $u->berkas()->create(['persyaratan_id' => $p->id] + $l->only(['berkas_id', 'status', 'diperiksa_oleh', 'diperiksa_at']));
                } elseif ($p->wajib && (! $row || ! $row->berkas_id || $row->status === 'ditolak')) {
                    $kurang[$p->id] = $row?->status === 'ditolak' ? 'Unggah perbaikan berkas ini.' : 'Berkas wajib diunggah.';
                }
            }
            if ($kurang) {
                throw ValidationException::withMessages(collect($kurang)->mapWithKeys(fn ($v, $k) => ["berkas.$k" => $v])->all());
            }

            $u->update(['status' => StatusUjian::Diajukan, 'catatan' => null] + $data);
            $tahap = match ($jenis) {
                JenisUjian::Sempro => [TahapSkripsi::Proposal, TahapSkripsi::Sempro],
                JenisUjian::Semhas => [TahapSkripsi::Penelitian, TahapSkripsi::Semhas],
                default => null,
            };
            if ($tahap && $s->tahap === $tahap[0]) {
                $s->update(['tahap' => $tahap[1]]);
            }

            // Penguji: daftar ulang setelah batal kuorum memakai penguji lama; Semhas/Sidang mengikuti penguji
            // ujian sebelumnya (Sempro/Semhas). Koordinator Skripsi tetap bisa menggantinya.
            $asal = $baru ? ($sebelum ?? $this->ujianSebelumnya($s, $jenis)) : null;
            if ($asal) {
                $pembimbing = $u->dosen()->whereIn('peran', ['pu', 'pp'])->pluck('dosen_id');
                foreach ($asal->dosen->whereIn('peran', ['ketua', 'anggota']) as $d) {
                    if (! $pembimbing->contains($d->dosen_id)) {
                        $u->dosen()->firstOrCreate(['peran' => $d->peran], ['dosen_id' => $d->dosen_id, 'ditetapkan_oleh' => $d->ditetapkan_oleh]);
                    }
                }
            }
            $this->periksaLengkap($u->fresh());
            if ($u->fresh()->status === StatusUjian::Diajukan) {
                $this->kabariPeran(Peran::Staf, "Pendaftar {$jenis->singkat()} baru", "{$m->nama} ({$m->nim}) mendaftar {$jenis->label()} {$periode->label()}.", route('kelola.ujian', ['periode' => $periode->id]));
            }

            return $u->fresh();
        });
    }

    /**
     * Berkas valid dari pendaftaran lain milik mahasiswa yang sama untuk syarat berkunci sama
     * (persyaratan.kunci), sehingga tidak perlu diunggah ulang. Hanya untuk syarat yang belum terisi di ujian ini.
     *
     * @param  Collection<int, Persyaratan>  $syarat
     * @return Collection<int, UjianBerkas> persyaratan_id => sumber
     */
    public function berkasTersimpan(Mahasiswa $m, Collection $syarat, ?Ujian $kini = null): Collection
    {
        $berkunci = $syarat->filter(fn (Persyaratan $p) => filled($p->kunci));
        if ($berkunci->isEmpty()) {
            return collect();
        }
        $sumber = UjianBerkas::query()
            ->with(['persyaratan', 'berkas', 'ujian'])
            ->where('status', 'valid')->whereNotNull('berkas_id')
            ->whereHas('persyaratan', fn ($q) => $q->whereIn('kunci', $berkunci->pluck('kunci')))
            ->whereHas('ujian.skripsi', fn ($q) => $q->where('mahasiswa_id', $m->id))
            ->when($kini, fn ($q) => $q->where('ujian_id', '!=', $kini->id))
            ->latest('id')->get()
            ->unique(fn (UjianBerkas $b) => $b->persyaratan->kunci)
            ->keyBy(fn (UjianBerkas $b) => $b->persyaratan->kunci);

        return $berkunci->mapWithKeys(fn (Persyaratan $p) => [$p->id => $sumber[$p->kunci] ?? null])->filter();
    }

    /** Ujian terakhir yang sudah dilaksanakan (selain jenis ini) sebagai sumber penguji default Semhas/Sidang. */
    protected function ujianSebelumnya(Skripsi $s, JenisUjian $jenis): ?Ujian
    {
        if ($jenis === JenisUjian::Sempro) {
            return null;
        }

        return $s->ujian()->where('jenis', '!=', $jenis->value)
            ->whereIn('status', [StatusUjian::Selesai, StatusUjian::RevisiDisetujui])
            ->where('hasil', '!=', HasilUjian::Ulang->value)
            ->with('dosen')->latest('jadwal_mulai')->latest('id')->first();
    }

    /**
     * Skor TOEFL & Turnitin wajib saat daftar sidang (bukti sertifikat & laporan diunggah sebagai syarat berkas).
     *
     * @return array{skor_toefl: int, persen_turnitin: float}
     */
    /** TOEFL & Turnitin menurut tabel syarat; yang tidak disyaratkan boleh kosong. Nilai pada pendaftaran yang masih berjalan tidak ditolak oleh aturan baru. */
    public function validasiSidang(array $data, Skripsi $s): array
    {
        $kelompok = SyaratAlur::kelompok($s->mahasiswa, $s);
        $min = (int) SyaratAlur::nilai('toefl', 'sidang', $kelompok);
        $maks = SyaratAlur::nilai('turnitin', 'sidang', $kelompok);
        $lama = $s->ujian()->where('jenis', JenisUjian::Sidang->value)->berjalan()->first();
        $toefl = ($data['skor_toefl'] ?? '') === '' ? null : $data['skor_toefl'];
        $turnitin = ($data['persen_turnitin'] ?? '') === '' ? null : $data['persen_turnitin'];
        $galat = [];
        if ($toefl === null ? $min > 0 : (! is_numeric($toefl) || $toefl < 0 || $toefl > 700)) {
            $galat['toefl'] = 'Isi skor TOEFL.';
        } elseif ($toefl !== null && $toefl < $min && ! ($lama?->skor_toefl !== null && $toefl >= $lama->skor_toefl)) {
            $galat['toefl'] = "Skor TOEFL minimal {$min}.";
        }
        if ($turnitin === null ? $maks !== null : (! is_numeric($turnitin) || $turnitin < 0 || $turnitin > 100)) {
            $galat['turnitin'] = 'Isi persentase Turnitin (0–100).';
        } elseif ($turnitin !== null && $maks !== null && $turnitin > $maks && ! ($lama?->persen_turnitin !== null && $turnitin <= $lama->persen_turnitin)) {
            $galat['turnitin'] = 'Similaritas Turnitin maksimal '.SyaratAlur::angka($maks).'%.';
        }
        if ($galat) {
            throw ValidationException::withMessages($galat);
        }

        return ['skor_toefl' => $toefl === null ? null : (int) $toefl, 'persen_turnitin' => $turnitin === null ? null : round((float) $turnitin, 2)];
    }

    public function batalkan(Ujian $u): void
    {
        abort_unless(in_array($u->status, [StatusUjian::Diajukan, StatusUjian::Perbaikan], true), 422);
        $u->update(['status' => StatusUjian::Dibatalkan]);
        $kembali = match ($u->jenis) {
            JenisUjian::Sempro => TahapSkripsi::Proposal,
            JenisUjian::Semhas => TahapSkripsi::Penelitian,
            default => null,
        };
        if ($kembali && ! $u->skripsi->ujian()->where('jenis', $u->jenis->value)->whereNot('id', $u->id)->exists()) {
            $u->skripsi->update(['tahap' => $kembali]);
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
        if ($punyaPenguji && $u->jenis !== JenisUjian::Sempro) {
            $m = $u->skripsi->mahasiswa;
            $this->kabariPeran(Peran::KoordinatorSkripsi, 'Penguji '.$u->jenis->singkat().' mengikuti penguji sebelumnya', "{$m->nama} ({$m->nim}) lolos verifikasi. Penguji otomatis sama dengan ujian sebelumnya; ganti di halaman Penguji bila perlu.", route('koord.penguji'));
        }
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

        $this->akun->untukDosen($ketua);
        $this->akun->untukDosen($anggota);

        DB::transaction(function () use ($u, $ketua, $anggota, $oleh) {
            $lama = $u->dosen->whereIn('peran', ['ketua', 'anggota'])->pluck('dosen_id', 'peran');
            $u->dosen()->whereIn('peran', ['ketua', 'anggota'])->delete();
            foreach (['ketua' => $ketua, 'anggota' => $anggota] as $peran => $d) {
                $u->dosen()->create(['dosen_id' => $d->id, 'peran' => $peran, 'ditetapkan_oleh' => $oleh->id]);
                if (($lama[$peran] ?? null) !== $d->id) {
                    $m = $u->skripsi->mahasiswa;
                    $d->user?->notify(Pemberitahuan::dari('penguji', [
                        'peran' => strtolower(Ujian::PERAN[$peran]), 'jenis' => $u->jenis->label(), 'mahasiswa' => "{$m->nama} ({$m->nim})",
                    ], route('dosen.kesediaan'), 'award'));
                }
            }
            if ($u->tasted_at && ($lama['ketua'] ?? null) !== $ketua->id || $u->tasted_at && ($lama['anggota'] ?? null) !== $anggota->id) {
                LayananTasted::tandaiUbah($u, 'penguji berubah');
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

        // Draf papan penjadwalan ujian lain menahan ruang & dosen.
        $draf = Ujian::query()->whereKeyNot($u->id)->where('status', StatusUjian::PengujiDitetapkan)->whereNotNull('draf_mulai')
            ->where('draf_mulai', '<', $selesai)->where('draf_mulai', '>', $mulai->subMinutes($this->durasi()))->with(['dosen', 'skripsi.mahasiswa'])->get();
        foreach ($draf as $l) {
            if ($ruang && $l->draf_ruang === $ruang) {
                $bentrok[] = "{$ruang} sudah ditempati draf {$l->jenis->singkat()} {$l->skripsi->mahasiswa->nama}.";
            }
            foreach ($u->dosen as $d) {
                if ($l->dosen->contains('dosen_id', $d->dosen_id)) {
                    $peringatan[] = "{$d->dosen->nama} ada di draf jadwal {$l->skripsi->mahasiswa->nama} pada jam itu.";
                }
            }
        }

        $kesediaan = app(LayananJadwal::class);
        foreach ($u->dosen as $d) {
            foreach ($kesediaan->tidakBisa($d->dosen_id, $mulai, $selesai) as $t) {
                $peringatan[] = "{$d->dosen->nama} menandai tidak bisa (".($t->jam ? 'pukul '.$t->jam : 'sehari penuh').')'.($t->catatan ? ": {$t->catatan}" : '').'.';
            }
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
        [$judul, $pesan] = TemplatPesan::isi('jadwal_mhs', ['jenis' => $u->jenis->label(), 'waktu' => $waktu, 'ruang' => $ruang, 'batas_naskah' => $batas->translatedFormat('l, j F Y')]);
        $this->kabariMahasiswa($u, ($ubah ? 'Jadwal diubah: ' : '').$judul, $pesan);
        foreach ($u->dosen()->with('dosen.user')->get() as $d) {
            [$judul, $pesan] = TemplatPesan::isi('jadwal_dosen', ['jenis' => $u->jenis->singkat(), 'mahasiswa' => $m->nama, 'waktu' => $waktu, 'ruang' => $ruang, 'peran' => strtolower($d->peranLabel())]);
            $d->dosen->user?->notify(new Pemberitahuan(($ubah ? 'Jadwal diubah: ' : '').$judul, $pesan, route('dosen.ujian'), 'calendar'));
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
        if ($u->jumlahLuring() >= (int) pengaturan('ujian.kuorum_luring')) {
            $u->update(['status' => StatusUjian::Berlangsung, 'rubrik' => $u->rubrik ?? ['utama' => $this->rubrik($u->jenis), 'artikel' => $this->rubrikArtikel($u)]]);

            return;
        }

        abort_if($u->status === StatusUjian::Berlangsung && $u->dosen->whereNotNull('dinilai_at')->isNotEmpty(), 422);
        $u->update(['status' => StatusUjian::BatalKuorum]);
        $this->kabariMahasiswa($u, $u->jenis->singkat().' tidak dapat dilaksanakan', 'Dosen yang hadir luring kurang dari '.pengaturan('ujian.kuorum_luring').' dari 4. Silakan daftar ulang pada periode bulan berikutnya; berkas yang sudah valid tidak perlu diperiksa ulang.');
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
        return array_values((array) (pengaturan('rubrik')[$jenis->value] ?? []));
    }

    /** Rubrik untuk satu ujian: salinan saat ujian dimulai (perubahan pengaturan tidak berlaku surut), selain itu pengaturan sekarang. */
    public function rubrikUjian(Ujian $u): array
    {
        return $u->rubrik['utama'] ?? $this->rubrik($u->jenis);
    }

    /** Rubrik publikasi ilmiah (Lamp. 30), dinilai bersama rubrik sidang pada sidang jalur publikasi. */
    public function rubrikArtikel(Ujian $u): array
    {
        if ($u->jenis !== JenisUjian::Sidang || $u->jalur !== Jalur::Publikasi) {
            return [];
        }

        return $u->rubrik['artikel'] ?? array_values((array) (pengaturan('rubrik')['artikel'] ?? []));
    }

    /**
     * @param  list<array{kode: string, bobot: int}>  $rubrik
     * @return array{0: array<string, float>, 1: float}
     */
    protected function hitungRubrik(array $rubrik, array $skor): array
    {
        $bersih = [];
        $total = 0.0;
        // Bobot dinormalisasi terhadap jumlahnya (Lamp. 26 & 27 berjumlah 95).
        $jumlahBobot = array_sum(array_column($rubrik, 'bobot')) ?: 100;
        foreach ($rubrik as $r) {
            $v = $skor[$r['kode']] ?? null;
            if (! is_numeric($v) || $v < 1 || $v > 100) {
                throw ValidationException::withMessages(["skor.{$r['kode']}" => 'Isi 1–100.']);
            }
            $bersih[$r['kode']] = (float) $v;
            $total += $v * $r['bobot'] / $jumlahBobot;
        }

        return [$bersih, round($total, 2)];
    }

    /** @param array<string, numeric> $skor */
    public function nilai(UjianDosen $d, array $skor, ?string $catatan): void
    {
        $u = $d->ujian;
        abort_unless($u->status === StatusUjian::Berlangsung, 422);
        abort_if($d->kehadiran === 'tidak' || $d->kehadiran === null, 403);

        [$bersih, $total] = $this->hitungRubrik($this->rubrikUjian($u), $skor);
        $artikel = null;
        if ($ra = $this->rubrikArtikel($u)) {
            [$skorArtikel, $artikel] = $this->hitungRubrik($ra, $skor);
            $bersih += $skorArtikel;
        }
        $d->update(['skor' => $bersih, 'nilai' => $total, 'nilai_artikel' => $artikel, 'catatan' => $catatan ?: null, 'dinilai_at' => now(),
            'dinilai_oleh' => null, 'bukti_nilai_id' => null]);
    }

    // ---------------------------------------------------------------- Nilai & keputusan oleh staf

    /**
     * Semua nilai diisi staf dari lembar penilaian yang diisi dosen (keputusan prodi 2026-12),
     * selama ujian berlangsung dan dosen tercatat hadir.
     */
    public function bolehNilaiAtasNama(UjianDosen $d): bool
    {
        return $d->ujian->status === StatusUjian::Berlangsung
            && in_array($d->kehadiran, ['luring', 'daring'], true);
    }

    public function bolehRevisiAtasNama(UjianDosen $d): bool
    {
        return $d->ujian->dalamRevisi() && $d->revisi_status === 'menunggu' && $d->periksaRevisi();
    }

    /** @param  array<string, numeric>  $skor */
    public function nilaiAtasNama(UjianDosen $d, array $skor, ?string $catatan, User $staf): void
    {
        abort_unless($this->bolehNilaiAtasNama($d), 422);
        DB::transaction(function () use ($d, $skor, $catatan, $staf) {
            $this->nilai($d, $skor, $catatan);
            $d->update(['dinilai_oleh' => $staf->id]);
        });
    }

    /**
     * Staf mengunci keputusan setelah berita acara ditandatangani basah, dipindai, dan diunggah.
     */
    public function kunciOlehStaf(Ujian $u, HasilUjian $hasil, ?string $catatan, UploadedFile $ba, User $staf): void
    {
        $u->load('dosen');
        if ($h = $this->hambatanKunci($u)) {
            throw ValidationException::withMessages(['hasil' => $h]);
        }
        $m = $u->skripsi->mahasiswa;
        DB::transaction(function () use ($u, $hasil, $catatan, $ba, $staf, $m) {
            $b = $this->penyimpanan->simpan($ba, "ujian/{$m->nim}/{$u->jenis->value}-{$u->percobaan_ke}/berita-acara", $u, $staf->id);
            $u->update(['ba_scan_id' => $b->id, 'dikunci_oleh' => $staf->id]);
            $this->kunci($u, $hasil, $catatan);
        });
    }

    /** Staf mencatat keputusan revisi dosen dari lembar persetujuan yang ditandatangani. */
    public function revisiAtasNama(UjianDosen $d, bool $setuju, ?string $catatan, UploadedFile $bukti, User $staf): void
    {
        abort_unless($this->bolehRevisiAtasNama($d), 422);
        if (! $setuju && blank($catatan)) {
            throw ValidationException::withMessages(['revisiCatatan' => 'Tulis bagian yang masih perlu diperbaiki.']);
        }
        $u = $d->ujian;
        $m = $u->skripsi->mahasiswa;
        $b = $this->penyimpanan->simpan($bukti, "ujian/{$m->nim}/{$u->jenis->value}-{$u->percobaan_ke}/atas-nama", $u, $staf->id);
        $d->update(['revisi_oleh' => $staf->id, 'bukti_revisi_id' => $b->id]);
        $this->putuskanRevisi($d, $setuju, $catatan, false);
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
        $artikel = $this->rubrikArtikel($u) ? round((float) $u->dosen->whereNotNull('nilai_artikel')->avg('nilai_artikel'), 2) : null;
        $batas = $this->kalender->batasRevisi($hasil->value, today());

        DB::transaction(function () use ($u, $hasil, $catatan, $nilai, $artikel, $batas) {
            $u->update([
                'status' => StatusUjian::Selesai, 'hasil' => $hasil, 'nilai' => $nilai, 'nilai_artikel' => $artikel, 'catatan' => $catatan ?: null,
                'batas_revisi' => $batas, 'dikunci_at' => now(),
            ]);
        });

        $pesan = $hasil === HasilUjian::Ulang
            ? 'Hasil: '.$u->jenis->label().' ulang. Silakan perbaiki naskah bersama pembimbing dan daftar kembali'.($u->jenis === JenisUjian::Sempro ? ' (paling lama 6 bulan).' : '.')
            : "Hasil: {$hasil->label()}. Unggah revisi paling lambat {$batas->translatedFormat('j F Y')} untuk disetujui PU dan PP.";
        $this->kabariMahasiswa($u, 'Hasil '.$u->jenis->label(), $pesan);
    }

    // ---------------------------------------------------------------- Revisi

    public function unggahRevisi(Ujian $u, UploadedFile $file, ?string $catatan): RevisiUjian
    {
        abort_unless($u->dalamRevisi(), 422);
        $m = $u->skripsi->mahasiswa;
        $b = $this->penyimpanan->simpan($file, "ujian/{$m->nim}/{$u->jenis->value}-{$u->percobaan_ke}/revisi", $u);
        $r = $u->revisi()->create(['versi' => (int) $u->revisi()->max('versi') + 1, 'berkas_id' => $b->id, 'catatan' => $catatan ?: null]);

        foreach ($u->dosen()->whereIn('peran', UjianDosen::PERAN_REVISI)->with('dosen.user')->get() as $d) {
            if ($d->revisi_status === 'setuju') {
                continue; // persetujuan sebelumnya tetap berlaku
            }
            $d->update(['revisi_status' => 'menunggu', 'revisi_catatan' => null, 'revisi_at' => null, 'revisi_oleh' => null, 'bukti_revisi_id' => null]);
            $d->dosen->user?->notify(new Pemberitahuan('Revisi '.$u->jenis->singkat()." {$m->nama}", "Revisi versi {$r->versi} menunggu persetujuan Anda.", route('dosen.ujian'), 'file'));
        }

        return $r;
    }

    public function putuskanRevisi(UjianDosen $d, bool $setuju, ?string $catatan, bool $olehDosen = true): void
    {
        $u = $d->ujian;
        abort_unless($u->dalamRevisi() && $d->revisi_status === 'menunggu' && $d->periksaRevisi(), 422);
        if (! $setuju && blank($catatan)) {
            throw ValidationException::withMessages(['revisiCatatan' => 'Tulis bagian yang masih perlu diperbaiki.']);
        }
        $d->update(['revisi_status' => $setuju ? 'setuju' : 'perbaiki', 'revisi_catatan' => $catatan ?: null, 'revisi_at' => now()]
            + ($olehDosen ? ['revisi_oleh' => null, 'bukti_revisi_id' => null] : []));

        if (! $setuju) {
            $this->kabariMahasiswa($u, 'Revisi perlu diperbaiki', "{$d->dosen->nama} ({$d->peranLabel()}): {$catatan}");

            return;
        }
        $pemeriksa = $u->dosen()->whereIn('peran', UjianDosen::PERAN_REVISI);
        if ((clone $pemeriksa)->where('revisi_status', 'setuju')->count() < $pemeriksa->count()) {
            return;
        }

        DB::transaction(function () use ($u) {
            $u->update(['status' => StatusUjian::RevisiDisetujui, 'revisi_selesai_at' => now()]);
            $u->skripsi->update(['tahap' => $this->tahapSetelah($u)]);
        });
        $lanjut = strtolower($this->tahapSetelah($u)->label());
        $pesan = $u->jenis === JenisUjian::Sidang
            ? 'PU & PP menyetujui revisi sidang. Lengkapi administrasi akhir (naskah final) agar kelulusan bisa disahkan.'
            : "PU & PP menyetujui revisi. Skripsi Anda masuk tahap {$lanjut}.";
        $this->kabariMahasiswa($u, 'Revisi '.$u->jenis->singkat().' disetujui', $pesan);
    }

    public function tahapSetelah(Ujian $u): TahapSkripsi
    {
        return match ($u->jenis) {
            JenisUjian::Sempro => $u->jalur === Jalur::Publikasi ? TahapSkripsi::Artikel : TahapSkripsi::Penelitian,
            JenisUjian::Semhas => TahapSkripsi::Sidang,
            JenisUjian::Sidang => TahapSkripsi::RevisiAkhir,
        };
    }

    // ---------------------------------------------------------------- Periode

    /** Pendaftaran yang belum valid saat periode tutup menjadi gugur. */
    public function gugurkan(?CarbonInterface $hariIni = null): int
    {
        $t = CarbonImmutable::parse($hariIni ?? today())->toDateString();
        // Batas = tanggal tutup, tanggal tutup lama bila periode dipersingkat, atau akhir buka darurat (mana yang paling akhir).
        $gugur = Ujian::query()->whereIn('status', [StatusUjian::Diajukan, StatusUjian::Perbaikan])
            ->whereHas('periode', fn ($q) => $q->whereDate('tutup', '<', $t))->with(['skripsi.mahasiswa.user', 'periode'])->get()
            ->filter(fn (Ujian $u) => $u->periode->batasProses()->toDateString() < $t)->values();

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
