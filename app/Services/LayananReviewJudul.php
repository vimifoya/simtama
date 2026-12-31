<?php

namespace App\Services;

use App\Enums\Peran;
use App\Enums\StatusJudul;
use App\Models\Dosen;
use App\Models\LogSistem;
use App\Models\PengajuanJudul;
use App\Models\ReviewJudul;
use App\Models\User;
use App\Notifications\Pemberitahuan;
use App\Support\KalenderKerja;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;

/**
 * Dosen reviewer (calon PU/PP) untuk pengajuan judul (keputusan Agung 2026-12-18):
 * Koordinator Skripsi menyerahkan judul + draf proposal ke 1–2 reviewer → tiap reviewer ACC / perlu revisi / tidak bersedia
 * → semua hasil kembali ke Koordinator Skripsi (status hasil_review) → Koordinator memutuskan & meneruskan ke mahasiswa
 * (LayananJudul::setujui / putuskan). Selama direview, kuota reviewer dipesan (BebanBimbingan::dipesan).
 */
class LayananReviewJudul
{
    public function __construct(protected BebanBimbingan $beban, protected KalenderKerja $kalender, protected AkunOtomatis $akun) {}

    public function aktif(): bool
    {
        return (bool) pengaturan('judul.reviewer.aktif');
    }

    public function maksReviewer(): int
    {
        return max(1, min(2, (int) pengaturan('judul.reviewer.jumlah')));
    }

    /**
     * Pilihan reviewer bawaan: reviewer putaran lalu yang tidak menolak (kiriman ulang), lalu usulan mahasiswa, lalu penawar judul tawaran.
     *
     * @return array{pu: ?int, pp: ?int}
     */
    public function bawaan(PengajuanJudul $p): array
    {
        $lalu = $p->reviewAktif()->get()->filter(fn (ReviewJudul $r) => $r->keputusan !== 'tidak_bersedia')->pluck('dosen_id', 'peran_calon');
        $hasil = [
            'pu' => $lalu['pu'] ?? $p->usul_pu_id ?? $p->tawaran?->dosen_id,
            'pp' => $lalu['pp'] ?? $p->usul_pp_id,
        ];
        if ($this->maksReviewer() < 2) {
            $hasil['pp'] = null;
        }
        // Dosen yang tidak memenuhi syarat/kuota tidak dipilihkan.
        foreach ($hasil as $peran => $id) {
            $d = $id ? Dosen::find($id) : null;
            if (! $d || $this->beban->alasanTidakBisa($d, $peran, $p->id)) {
                $hasil[$peran] = null;
            }
        }
        if ($hasil['pu'] && $hasil['pu'] === $hasil['pp']) {
            $hasil['pp'] = null;
        }

        return $hasil;
    }

    /** Serahkan pengajuan ke reviewer (putaran baru). */
    public function kirim(PengajuanJudul $p, ?Dosen $pu, ?Dosen $pp, User $koord): void
    {
        abort_unless($p->status === StatusJudul::Diajukan, 422);
        $pilih = array_filter(['pu' => $pu, 'pp' => $pp]);
        if (! $pilih) {
            throw ValidationException::withMessages(['reviewer_pu' => 'Pilih minimal satu reviewer.']);
        }
        if (count($pilih) > $this->maksReviewer()) {
            throw ValidationException::withMessages(['reviewer_pp' => 'Reviewer maksimal '.$this->maksReviewer().' dosen.']);
        }
        if ($pu && $pp && $pu->id === $pp->id) {
            throw ValidationException::withMessages(['reviewer_pp' => 'Calon PU dan calon PP harus dosen yang berbeda.']);
        }
        foreach ($pilih as $peran => $d) {
            if ($a = $this->beban->alasanTidakBisa($d, $peran, $p->id)) {
                throw ValidationException::withMessages(['reviewer_'.$peran => $a]);
            }
        }

        $putaran = (int) $p->review()->max('putaran') + 1;
        $tenggat = $this->tenggat();
        $penawar = $p->tawaran?->dosen_id;
        $baru = DB::transaction(function () use ($p, $pilih, $putaran, $tenggat, $penawar, $koord) {
            $p->review()->where('aktif', true)->update(['aktif' => false]);
            $baru = [];
            foreach ($pilih as $peran => $d) {
                $otomatis = $penawar && $penawar === $d->id && $peran === 'pu';
                $baru[] = ReviewJudul::create([
                    'pengajuan_judul_id' => $p->id, 'dosen_id' => $d->id, 'peran_calon' => $peran, 'putaran' => $putaran,
                    'tenggat' => $tenggat, 'ditunjuk_oleh' => $koord->id, 'otomatis' => $otomatis,
                    'keputusan' => $otomatis ? 'acc' : null, 'diputuskan_at' => $otomatis ? now() : null,
                    'catatan' => $otomatis ? 'Penawar judul tawaran.' : null,
                ]);
            }
            $p->update(['status' => StatusJudul::Direview]);

            return $baru;
        });
        $this->beban->lupakan();
        LogSistem::catat('judul', 'kirim_reviewer', "Judul {$p->mahasiswa->nim} diserahkan ke reviewer (putaran {$putaran})", $p, [],
            collect($pilih)->map(fn ($d) => $d->nama_lengkap)->all());

        foreach ($baru as $r) {
            if (! $r->otomatis) {
                $this->kabariReviewer($r);
            }
        }
        $this->cekSelesai($p->fresh());
    }

    /** Ganti reviewer yang tidak bersedia / belum memutuskan (putaran yang sama). */
    public function ganti(ReviewJudul $r, Dosen $baru, User $koord): void
    {
        $p = $r->pengajuan;
        abort_unless($r->aktif && in_array($p->status, [StatusJudul::Direview, StatusJudul::HasilReview], true), 422);
        abort_if(in_array($r->keputusan, ['acc', 'revisi'], true), 422);
        if ($p->reviewAktif()->where('id', '!=', $r->id)->where('dosen_id', $baru->id)->exists() || $r->dosen_id === $baru->id) {
            throw ValidationException::withMessages(['ganti' => 'Dosen itu sudah menjadi reviewer pengajuan ini.']);
        }
        if ($a = $this->beban->alasanTidakBisa($baru, $r->peran_calon, $p->id)) {
            throw ValidationException::withMessages(['ganti' => $a]);
        }
        $n = DB::transaction(function () use ($r, $p, $baru, $koord) {
            $r->update(['aktif' => false]);
            $n = ReviewJudul::create([
                'pengajuan_judul_id' => $p->id, 'dosen_id' => $baru->id, 'peran_calon' => $r->peran_calon, 'putaran' => $r->putaran,
                'tenggat' => $this->tenggat(), 'ditunjuk_oleh' => $koord->id,
            ]);
            $p->update(['status' => StatusJudul::Direview]);

            return $n;
        });
        $this->beban->lupakan();
        LogSistem::catat('judul', 'ganti_reviewer', "Reviewer judul {$p->mahasiswa->nim} diganti", $p, ['dosen' => $r->dosen->nama_lengkap], ['dosen' => $baru->nama_lengkap]);
        $this->kabariReviewer($n);
    }

    /** Keputusan reviewer: acc | revisi | tidak_bersedia. */
    public function putuskan(ReviewJudul $r, Dosen $dosen, string $keputusan, ?string $catatan = null, ?int $berkasId = null): void
    {
        abort_unless($r->dosen_id === $dosen->id, 403);
        abort_unless(isset(ReviewJudul::KEPUTUSAN[$keputusan]), 422);
        if (! $r->aktif || $r->keputusan || $r->pengajuan->status !== StatusJudul::Direview) {
            throw ValidationException::withMessages(['keputusan' => 'Review ini sudah tidak menunggu keputusan Anda.']);
        }
        if ($keputusan !== 'acc' && trim((string) $catatan) === '') {
            throw ValidationException::withMessages(['catatan' => $keputusan === 'revisi' ? 'Tulis catatan revisi.' : 'Tulis alasan tidak bersedia.']);
        }
        if ($keputusan === 'acc' && ($a = $this->beban->alasanTidakBisa($dosen, $r->peran_calon, $r->pengajuan_judul_id))) {
            throw ValidationException::withMessages(['keputusan' => $a]);
        }
        $r->update(['keputusan' => $keputusan, 'catatan' => $catatan ?: null, 'berkas_id' => $berkasId, 'diputuskan_at' => now()]);
        $this->beban->lupakan();
        $this->cekSelesai($r->pengajuan->fresh());
    }

    /** Semua reviewer putaran ini sudah memutuskan → kembali ke Koordinator Skripsi (atau langsung disetujui bila diatur). */
    protected function cekSelesai(PengajuanJudul $p): void
    {
        $aktif = $p->reviewAktif()->with('dosen')->get();
        if ($p->status !== StatusJudul::Direview || $aktif->isEmpty() || $aktif->contains(fn ($r) => ! $r->keputusan)) {
            return;
        }
        $p->update(['status' => StatusJudul::HasilReview]);

        $acc = $aktif->where('keputusan', 'acc')->keyBy('peran_calon');
        if (pengaturan('judul.reviewer.acc_otomatis') && $aktif->count() === 2 && $acc->has('pu') && $acc->has('pp')) {
            $koord = User::find($aktif->first()->ditunjuk_oleh) ?? User::role(Peran::Admin->value)->first();
            if ($koord) {
                app(LayananJudul::class)->setujui($p->fresh(), $acc['pu']->dosen, $acc['pp']->dosen, $koord, null);

                return;
            }
        }

        $m = $p->mahasiswa;
        Notification::send(User::role(Peran::KoordinatorSkripsi->value)->where('is_active', true)->get(),
            Pemberitahuan::dari('review_masuk', ['mahasiswa' => "{$m->nama} ({$m->nim})", 'judul_skripsi' => $p->judul], route('koord.judul', ['status' => StatusJudul::HasilReview->value]), 'users'));
    }

    /** Dipanggil saat Koordinator Skripsi memutuskan: review yang belum diputuskan ditutup. */
    public function tutup(PengajuanJudul $p): void
    {
        $p->review()->menunggu()->update(['aktif' => false]);
        $this->beban->lupakan();
    }

    /** Scheduler harian: pengingat H-1 dan saat lewat tenggat (sekali, lewat tabel pengingat_tenggat). */
    public function pengingat(): int
    {
        $n = 0;
        ReviewJudul::query()->menunggu()->whereNotNull('tenggat')->where('tenggat', '<=', today()->addDay())
            ->whereHas('pengajuan', fn ($q) => $q->where('status', StatusJudul::Direview))
            ->with(['dosen.user', 'pengajuan.mahasiswa'])->get()
            ->each(function (ReviewJudul $r) use (&$n) {
                $lewat = $r->tenggat->lt(today());
                if (! $lewat && ! $r->tenggat->isSameDay(today()->addDay())) {
                    return;
                }
                $kunci = 'review_judul:'.$r->id.':'.($lewat ? 'lewat' : 'h1');
                $baru = DB::table('pengingat_tenggat')->insertOrIgnore([
                    'kunci' => $kunci, 'skripsi_id' => null, 'batas' => $r->tenggat->toDateString(), 'hari' => $lewat ? -1 : 1, 'dikirim_at' => now(),
                ]);
                if (! $baru) {
                    return;
                }
                $m = $r->pengajuan->mahasiswa;
                $data = ['mahasiswa' => "{$m->nama} ({$m->nim})", 'judul_skripsi' => $r->pengajuan->judul, 'tenggat' => $r->tenggat->translatedFormat('j M Y'),
                    'keadaan' => $lewat ? 'sudah lewat' : 'berakhir besok'];
                $r->dosen->user?->notify(Pemberitahuan::dari('pengingat_review', $data, route('dosen.review'), 'clock'));
                if ($lewat) {
                    Notification::send(User::role(Peran::KoordinatorSkripsi->value)->where('is_active', true)->get(),
                        Pemberitahuan::dari('pengingat_review', $data, route('koord.judul', ['status' => StatusJudul::Direview->value]), 'clock'));
                }
                $n++;
            });

        return $n;
    }

    public static function jumlahMenunggu(Dosen $d): int
    {
        return ReviewJudul::query()->menunggu()->where('dosen_id', $d->id)
            ->whereHas('pengajuan', fn ($q) => $q->where('status', StatusJudul::Direview))->count();
    }

    protected function tenggat()
    {
        return $this->kalender->tambahHariKerja('dosen', today(), max(1, (int) pengaturan('judul.reviewer.tenggat_hari')));
    }

    protected function kabariReviewer(ReviewJudul $r): void
    {
        $d = $r->dosen;
        $this->akun->untukDosen($d);
        $m = $r->pengajuan->mahasiswa;
        $d->fresh()->user?->notify(Pemberitahuan::dari('reviewer_ditunjuk', [
            'peran' => $r->peran_calon === 'pu' ? 'calon Pembimbing Utama' : 'calon Pembimbing Pendamping',
            'mahasiswa' => "{$m->nama} ({$m->nim})", 'judul_skripsi' => $r->pengajuan->judul, 'tenggat' => $r->tenggat?->translatedFormat('j M Y') ?? '-',
        ], route('dosen.review'), 'send'));
    }
}
