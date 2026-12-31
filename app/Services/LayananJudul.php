<?php

namespace App\Services;

use App\Enums\Peran;
use App\Enums\StatusJudul;
use App\Enums\TahapSkripsi;
use App\Models\Dosen;
use App\Models\Mahasiswa;
use App\Models\Pembimbing;
use App\Models\PengajuanJudul;
use App\Models\Periode;
use App\Models\Skripsi;
use App\Models\User;
use App\Notifications\Pemberitahuan;
use App\Support\Pengaturan;
use App\Support\PeriodePendaftaran;
use App\Support\SyaratAlur;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;

/**
 * Pengajuan judul ke Koordinator Skripsi dan penetapan PU/PP
 * (oleh Koordinator Skripsi, boleh dari usulan mahasiswa bila dosen memenuhi syarat & kuota).
 */
class LayananJudul
{
    public function __construct(protected Pengaturan $pengaturan, protected BebanBimbingan $beban, protected AkunOtomatis $akun) {}

    /**
     * Syarat tombol "Ajukan judul" (perbaikan judul yang diminta Koordinator tidak memakai ini).
     *
     * @return list<string>
     */
    public function hambatan(Mahasiswa $m, bool $periode = true, bool $kbk = true, string $tahap = 'judul'): array
    {
        $alasan = [];
        if ($m->status !== 'aktif') {
            $alasan[] = 'Status mahasiswa bukan aktif.';
        }
        if ($m->skripsiAktif()->exists()) {
            $alasan[] = 'Anda sudah punya judul skripsi aktif.';
        }
        if ($m->menungguRiwayat()) {
            $alasan[] = 'Anda terdaftar sebagai mahasiswa transisi. Lengkapi riwayat skripsi dan tunggu verifikasinya.';
        }
        if ($m->pengajuanJudul()->whereIn('status', StatusJudul::berjalan())->exists()) {
            $alasan[] = 'Pengajuan judul Anda sedang diproses.';
        }
        $akademik = app(LayananAkademik::class);
        $syarat = fn (string $s) => SyaratAlur::nilai($s, $tahap, SyaratAlur::kelompok($m));
        if ($syarat('kompre') && ! $m->lulusKompre()) {
            $alasan[] = 'Belum lulus Ujian Komprehensif.';
        }
        if ($syarat('akademik') && $akademik->berlaku($m) && ! $akademik->terakhirSah($m)) {
            $alasan[] = $akademik->menunggu($m) ? 'Data akademik sedang menunggu pengesahan Dosen PA.' : 'Isi data akademik (SKS, IPK, transkrip) dan tunggu pengesahan Dosen PA.';
        }
        $sksMin = $syarat('sks');
        if ($sksMin > 0 && (int) $m->sks_lulus < $sksMin && ! $akademik->transisi($m)) {
            $alasan[] = "SKS lulus minimal {$sksMin} (data sah: ".(int) $m->sks_lulus.').';
        }
        $ipkMin = $syarat('ipk');
        if ($ipkMin > 0 && ($m->ipk === null || (float) $m->ipk < $ipkMin) && ! $akademik->transisi($m)) {
            $alasan[] = 'IPK minimal '.number_format($ipkMin, 2).' (data sah: '.($m->ipk === null ? 'belum ada' : number_format((float) $m->ipk, 2)).').';
        }
        if ($kbk) {
            array_push($alasan, ...app(SyaratKbk::class)->hambatan($m));
        }
        if ($periode && ($h = $this->hambatanPeriode())) {
            $alasan[] = $h;
        }

        return $alasan;
    }

    /** Periode pengajuan judul yang sedang dibuka (null = tidak memakai periode atau sedang tutup). */
    public function periode(): ?Periode
    {
        return app(PeriodePendaftaran::class)->judulBerperiode() ? Periode::dibukaUntuk('judul') : null;
    }

    public function hambatanPeriode(): ?string
    {
        if (! app(PeriodePendaftaran::class)->judulBerperiode() || Periode::dibukaUntuk('judul')) {
            return null;
        }
        $b = Periode::berikutnyaUntuk('judul');

        return 'Pengajuan judul sedang ditutup.'.($b ? ' Dibuka lagi '.$b->rentang().'.' : '');
    }

    /**
     * Kabar periode judul (scheduler harian): hari pertama dibuka → mahasiswa yang bisa mengajukan (aktif,
     * belum punya skripsi, bukan transisi); hari terakhir → Koordinator Skripsi. Sekali per periode (tabel pengingat_tenggat).
     */
    public function kabariPeriode(): int
    {
        if (! app(PeriodePendaftaran::class)->judulBerperiode()) {
            return 0;
        }
        $hariIni = today();
        Periode::dibukaUntuk('judul'); // mode otomatis: pastikan periode bulan ini terbentuk

        return Periode::query()->terjadwal()->where('jenis', 'judul')
            ->where(fn ($q) => $q->whereDate('buka', $hariIni->toDateString())->orWhereDate('tutup', $hariIni->toDateString()))
            ->get()->sum(fn (Periode $p) => $this->kabariSatuPeriode($p, $hariIni));
    }

    protected function kabariSatuPeriode(Periode $p, CarbonInterface $hariIni): int
    {
        $n = 0;
        $sekali = function (string $jenis, $tanggal) use ($p) {
            return DB::table('pengingat_tenggat')->insertOrIgnore([
                'kunci' => "periode_judul:{$jenis}:{$p->id}", 'skripsi_id' => null, 'batas' => $tanggal->toDateString(), 'hari' => 0, 'dikirim_at' => now(),
            ]) > 0;
        };
        if ($hariIni->isSameDay($p->buka) && $sekali('buka', $p->buka)) {
            $akademik = app(LayananAkademik::class);
            Mahasiswa::query()->where('status', 'aktif')
                ->whereDoesntHave('skripsi', fn ($q) => $q->where('aktif', true))->whereDoesntHave('riwayatTransisi')
                ->whereDoesntHave('pengajuanJudul', fn ($q) => $q->whereIn('status', [...StatusJudul::berjalan(), StatusJudul::Revisi]))
                ->with('user')->get()
                ->reject(fn (Mahasiswa $m) => $akademik->transisi($m))
                ->each(function (Mahasiswa $m) use ($p, &$n) {
                    $m->user?->notify(Pemberitahuan::dari('judul_dibuka', ['rentang' => $p->rentang()], route('mahasiswa.skripsi'), 'send'));
                    $n++;
                });
        }
        if ($hariIni->isSameDay($p->tutup) && $sekali('tutup', $p->tutup)) {
            $jumlah = $p->pengajuanJudul()->count();
            User::role(Peran::KoordinatorSkripsi->value)->where('is_active', true)->get()
                ->each(function (User $u) use ($p, $jumlah, &$n) {
                    $u->notify(new Pemberitahuan('Periode judul ditutup hari ini', "Periode pengajuan judul {$p->label()} ditutup hari ini dengan {$jumlah} pengajuan.", route('koord.judul'), 'calendar'));
                    $n++;
                });
        }

        return $n;
    }

    /** Ajukan judul baru, atau kirim ulang pengajuan berstatus revisi. */
    public function ajukan(Mahasiswa $m, array $data, ?PengajuanJudul $revisi = null): PengajuanJudul
    {
        if (! $revisi && ($a = app(SyaratKbk::class)->alasan($m, (string) ($data['kbk'] ?? '')))) {
            throw ValidationException::withMessages(['kbk' => "KBK ini belum bisa dipilih: {$a}."]);
        }
        if (! $revisi && ($h = $this->hambatanPeriode())) {
            throw ValidationException::withMessages(['judul' => $h]);
        }
        if (! $revisi) {
            $data['periode_id'] = $this->periode()?->id;
        }
        foreach (['usul_pu_id' => 'pu', 'usul_pp_id' => 'pp'] as $kolom => $peran) {
            if (! empty($data[$kolom]) && ($alasan = $this->beban->alasanTidakBisa(Dosen::query()->findOrFail($data[$kolom]), $peran))) {
                throw ValidationException::withMessages([$kolom => $alasan]);
            }
        }
        if (! empty($data['usul_pu_id']) && ($data['usul_pu_id'] ?? null) == ($data['usul_pp_id'] ?? null)) {
            throw ValidationException::withMessages(['usul_pp_id' => 'PU dan PP harus dosen yang berbeda.']);
        }

        $p = $revisi ?? new PengajuanJudul(['mahasiswa_id' => $m->id, 'jenis' => 'baru']);
        $p->fill($data + ['status' => StatusJudul::Diajukan, 'catatan' => $revisi?->catatan])->save();

        $koord = User::role(Peran::KoordinatorSkripsi->value)->where('is_active', true)->get();
        Notification::send($koord, new Pemberitahuan('Pengajuan judul '.($revisi ? '(perbaikan)' : 'baru'), "{$m->nama} ({$m->nim}): \"{$p->judul}\"", route('koord.judul'), 'send'));

        return $p;
    }

    /** Setujui judul dan tetapkan PU & PP sekaligus. */
    public function setujui(PengajuanJudul $p, Dosen $pu, Dosen $pp, User $koord, ?string $catatan = null): Skripsi
    {
        abort_unless(in_array($p->status, StatusJudul::berjalan(), true), 422);
        $this->cekPasangan($pu, $pp, $p->id);
        app(LayananReviewJudul::class)->tutup($p);

        $skripsi = DB::transaction(function () use ($p, $pu, $pp, $koord, $catatan) {
            $s = Skripsi::query()->create([
                'mahasiswa_id' => $p->mahasiswa_id, 'judul' => $p->judul, 'ringkasan' => $p->ringkasan,
                'kbk' => $p->kbk, 'jalur' => $p->jalur, 'tahap' => TahapSkripsi::Proposal, 'aktif' => true, 'tgl_mulai' => today(),
            ]);
            foreach (['pu' => $pu, 'pp' => $pp] as $peran => $d) {
                $s->pembimbing()->create(['dosen_id' => $d->id, 'peran' => $peran, 'ditetapkan_oleh' => $koord->id]);
            }
            $p->update(['status' => StatusJudul::Disetujui, 'skripsi_id' => $s->id, 'catatan' => $catatan, 'diputuskan_oleh' => $koord->id, 'diputuskan_at' => now()]);

            return $s;
        });
        $this->akun->untukDosen($pu);
        $this->akun->untukDosen($pp);

        $mhs = $p->mahasiswa;
        $mhs->user?->notify(Pemberitahuan::dari('judul_setuju', ['pu' => $pu->nama_lengkap, 'pp' => $pp->nama_lengkap], route('mahasiswa.skripsi'), 'check-circle'));
        foreach (['Pembimbing Utama' => $pu, 'Pembimbing Pendamping' => $pp] as $label => $d) {
            $d->user?->notify(Pemberitahuan::dari('bimbingan_baru', ['peran' => $label, 'mahasiswa' => "{$mhs->nama} ({$mhs->nim})", 'judul_skripsi' => $p->judul], route('dosen.bimbingan'), 'users'));
        }

        return $skripsi;
    }

    public function putuskan(PengajuanJudul $p, StatusJudul $status, string $catatan, User $koord): void
    {
        abort_unless(in_array($p->status, StatusJudul::berjalan(), true) && in_array($status, [StatusJudul::Revisi, StatusJudul::Ditolak], true), 422);
        if ($status === StatusJudul::Revisi && ($h = $this->hambatanRevisi($p))) {
            throw ValidationException::withMessages(['catatan' => $h]);
        }
        app(LayananReviewJudul::class)->tutup($p);
        $p->update(['status' => $status, 'catatan' => $catatan, 'diputuskan_oleh' => $koord->id, 'diputuskan_at' => now(),
            'jumlah_revisi' => $p->jumlah_revisi + ($status === StatusJudul::Revisi ? 1 : 0)]);
        $p->mahasiswa->user?->notify(Pemberitahuan::dari('judul_kembali', [
            'status' => $status === StatusJudul::Revisi ? 'Judul perlu revisi' : 'Judul ditolak', 'catatan' => $catatan,
        ], route('mahasiswa.skripsi'), 'send'));
    }

    /** Batas revisi judul (pengaturan judul.reviewer.maks_revisi, 0 = tanpa batas). */
    public function hambatanRevisi(PengajuanJudul $p): ?string
    {
        $maks = (int) $this->pengaturan->get('judul.reviewer.maks_revisi');

        return $maks > 0 && $p->jumlah_revisi >= $maks ? "Batas revisi ({$maks} kali) sudah tercapai. Setujui atau tolak judul ini." : null;
    }

    /** Ganti PU atau PP pada skripsi aktif (riwayat lama tetap tersimpan). */
    public function gantiPembimbing(Skripsi $s, string $peran, Dosen $baru, string $alasan, User $koord): void
    {
        $lama = $s->pembimbingAktif()->where('peran', $peran)->first();
        if ($lama?->dosen_id === $baru->id) {
            throw ValidationException::withMessages(['dosenBaru' => 'Dosen yang dipilih sudah menjadi '.Pembimbing::PERAN[$peran].'.']);
        }
        $lain = $s->pembimbingAktif()->where('peran', '!=', $peran)->value('dosen_id');
        if ($lain === $baru->id) {
            throw ValidationException::withMessages(['dosenBaru' => 'PU dan PP harus dosen yang berbeda.']);
        }
        if ($a = $this->beban->alasanTidakBisa($baru, $peran)) {
            throw ValidationException::withMessages(['dosenBaru' => $a]);
        }

        DB::transaction(function () use ($s, $peran, $baru, $alasan, $koord, $lama) {
            $lama?->update(['aktif' => false, 'berakhir_at' => now(), 'alasan_ganti' => $alasan]);
            $s->pembimbing()->create(['dosen_id' => $baru->id, 'peran' => $peran, 'ditetapkan_oleh' => $koord->id]);
        });
        $this->akun->untukDosen($baru);

        $mhs = $s->mahasiswa;
        $label = Pembimbing::PERAN[$peran];
        $mhs->user?->notify(new Pemberitahuan("{$label} diganti", "{$label} Anda sekarang {$baru->nama_lengkap}.", route('mahasiswa.skripsi'), 'users'));
        $baru->user?->notify(new Pemberitahuan('Mahasiswa bimbingan baru', "Anda ditetapkan sebagai {$label} untuk {$mhs->nama} ({$mhs->nim}).", route('dosen.bimbingan'), 'users'));
    }

    protected function cekPasangan(Dosen $pu, Dosen $pp, ?int $pengajuanId = null): void
    {
        if ($pu->id === $pp->id) {
            throw ValidationException::withMessages(['pp' => 'PU dan PP harus dosen yang berbeda.']);
        }
        foreach (['pu' => $pu, 'pp' => $pp] as $peran => $d) {
            if ($a = $this->beban->alasanTidakBisa($d, $peran, $pengajuanId)) {
                throw ValidationException::withMessages([$peran => $a]);
            }
        }
    }
}
