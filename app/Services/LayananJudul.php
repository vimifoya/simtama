<?php

namespace App\Services;

use App\Enums\Peran;
use App\Enums\StatusJudul;
use App\Enums\TahapSkripsi;
use App\Models\Dosen;
use App\Models\Mahasiswa;
use App\Models\Pembimbing;
use App\Models\PengajuanJudul;
use App\Models\Skripsi;
use App\Models\User;
use App\Notifications\Pemberitahuan;
use App\Support\Pengaturan;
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

    /** @return list<string> */
    public function hambatan(Mahasiswa $m): array
    {
        $alasan = [];
        if ($m->status !== 'aktif') {
            $alasan[] = 'Status mahasiswa bukan aktif.';
        }
        if ($this->pengaturan->get('judul.wajib_lulus_kompre') && ! $m->lulusKompre()) {
            $alasan[] = 'Belum lulus Ujian Komprehensif.';
        }
        if ($m->skripsiAktif()->exists()) {
            $alasan[] = 'Anda sudah punya judul skripsi aktif.';
        }
        if ($m->menungguRiwayat()) {
            $alasan[] = 'Anda terdaftar sebagai mahasiswa transisi. Lengkapi riwayat skripsi dan tunggu verifikasinya.';
        }
        if ($m->pengajuanJudul()->where('status', StatusJudul::Diajukan->value)->exists()) {
            $alasan[] = 'Pengajuan judul Anda sedang diperiksa Koordinator Skripsi.';
        }

        return $alasan;
    }

    /** Ajukan judul baru, atau kirim ulang pengajuan berstatus revisi. */
    public function ajukan(Mahasiswa $m, array $data, ?PengajuanJudul $revisi = null): PengajuanJudul
    {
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
        abort_unless($p->status === StatusJudul::Diajukan, 422);
        $this->cekPasangan($pu, $pp);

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
        $mhs->user?->notify(new Pemberitahuan('Judul disetujui', "Judul Anda disetujui. PU: {$pu->nama_lengkap}, PP: {$pp->nama_lengkap}. Silakan mulai bimbingan proposal.", route('mahasiswa.skripsi'), 'check-circle'));
        foreach (['Pembimbing Utama' => $pu, 'Pembimbing Pendamping' => $pp] as $label => $d) {
            $d->user?->notify(new Pemberitahuan('Mahasiswa bimbingan baru', "Anda ditetapkan sebagai {$label} untuk {$mhs->nama} ({$mhs->nim}): \"{$p->judul}\".", route('dosen.bimbingan'), 'users'));
        }

        return $skripsi;
    }

    public function putuskan(PengajuanJudul $p, StatusJudul $status, string $catatan, User $koord): void
    {
        abort_unless($p->status === StatusJudul::Diajukan && in_array($status, [StatusJudul::Revisi, StatusJudul::Ditolak], true), 422);
        $p->update(['status' => $status, 'catatan' => $catatan, 'diputuskan_oleh' => $koord->id, 'diputuskan_at' => now()]);
        $p->mahasiswa->user?->notify(new Pemberitahuan(
            $status === StatusJudul::Revisi ? 'Judul perlu revisi' : 'Judul ditolak',
            "Catatan Koordinator Skripsi: {$catatan}", route('mahasiswa.skripsi'), 'send'));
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

    protected function cekPasangan(Dosen $pu, Dosen $pp): void
    {
        if ($pu->id === $pp->id) {
            throw ValidationException::withMessages(['pp' => 'PU dan PP harus dosen yang berbeda.']);
        }
        foreach (['pu' => $pu, 'pp' => $pp] as $peran => $d) {
            if ($a = $this->beban->alasanTidakBisa($d, $peran)) {
                throw ValidationException::withMessages([$peran => $a]);
            }
        }
    }
}
