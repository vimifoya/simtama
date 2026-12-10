<?php

namespace App\Services;

use App\Enums\FaseBimbingan;
use App\Enums\Peran;
use App\Models\BimbinganLog;
use App\Models\Dosen;
use App\Models\PermohonanAcc;
use App\Models\Persetujuan;
use App\Models\Skripsi;
use App\Models\User;
use App\Notifications\Pemberitahuan;
use App\Support\Pengaturan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Log bimbingan (disetujui PU/PP dengan klik) dan ACC proposal berjenjang:
 * PU dan PP (urutan bebas), lalu Koordinator Skripsi. Hasilnya lembar ACC PDF ber-QR.
 */
class LayananBimbingan
{
    public function __construct(protected Pengaturan $pengaturan) {}

    public function minLog(): int
    {
        return (int) $this->pengaturan->get('bimbingan.min_log');
    }

    public function jumlahDisetujui(Skripsi $s, ?FaseBimbingan $fase = null): int
    {
        return $s->log()->where('fase', ($fase ?? $s->faseBimbingan())->value)->where('status', 'disetujui')->count();
    }

    public function catat(Skripsi $s, Dosen $dosen, array $data): BimbinganLog
    {
        if (! $s->aktif || ! $s->peranDosen($dosen)) {
            throw ValidationException::withMessages(['dosenId' => 'Dosen ini bukan pembimbing aktif skripsi Anda.']);
        }
        $log = $s->log()->create($data + ['fase' => $s->faseBimbingan(), 'dosen_id' => $dosen->id, 'status' => 'menunggu']);
        $m = $s->mahasiswa;
        $dosen->user?->notify(new Pemberitahuan('Log bimbingan baru', "{$m->nama} ({$m->nim}) mencatat bimbingan \"{$log->topik}\" dan menunggu persetujuan Anda.", route('dosen.persetujuan'), 'book'));

        return $log;
    }

    public function putuskanLog(BimbinganLog $log, Dosen $dosen, bool $setuju, ?string $tanggapan): void
    {
        abort_unless($log->dosen_id === $dosen->id && $log->status === 'menunggu', 403);
        $log->update(['status' => $setuju ? 'disetujui' : 'ditolak', 'tanggapan' => $tanggapan ?: null, 'diputuskan_at' => now()]);
        $log->skripsi->mahasiswa->user?->notify(new Pemberitahuan(
            $setuju ? 'Log bimbingan disetujui' : 'Log bimbingan ditolak',
            "\"{$log->topik}\" ({$log->tanggal->translatedFormat('j M Y')})".($tanggapan ? ": {$tanggapan}" : '.'),
            route('mahasiswa.bimbingan'), 'book'));
    }

    /** @return list<string> */
    public function hambatanAcc(Skripsi $s): array
    {
        $alasan = [];
        $jumlah = $this->jumlahDisetujui($s, FaseBimbingan::Proposal);
        if ($jumlah < $this->minLog()) {
            $alasan[] = "Log bimbingan proposal disetujui {$jumlah} dari minimal {$this->minLog()}.";
        }
        $ada = $s->permohonanAcc()->where('jenis', 'acc_proposal')->whereIn('status', ['menunggu', 'disetujui'])->first();
        if ($ada) {
            $alasan[] = $ada->status === 'disetujui' ? 'Proposal sudah di-ACC.' : 'Permohonan ACC sedang diproses.';
        }
        if ($s->pembimbingAktif()->count() < 2) {
            $alasan[] = 'PU dan PP belum lengkap.';
        }

        return $alasan;
    }

    public function ajukanAcc(Skripsi $s, ?int $berkasId, ?string $catatan): PermohonanAcc
    {
        if ($h = $this->hambatanAcc($s)) {
            throw ValidationException::withMessages(['acc' => implode(' ', $h)]);
        }

        $p = DB::transaction(function () use ($s, $berkasId, $catatan) {
            $p = $s->permohonanAcc()->create(['kode' => (string) Str::uuid(), 'jenis' => 'acc_proposal', 'berkas_id' => $berkasId, 'catatan' => $catatan ?: null]);
            foreach ($s->pembimbingAktif as $pb) {
                $p->persetujuan()->create(['peran' => $pb->peran, 'dosen_id' => $pb->dosen_id]);
            }
            $p->persetujuan()->create(['peran' => 'koord']);

            return $p;
        });

        $m = $s->mahasiswa;
        foreach ($s->pembimbingAktif()->with('dosen.user')->get() as $pb) {
            $pb->dosen->user?->notify(new Pemberitahuan('Permohonan ACC proposal', "{$m->nama} ({$m->nim}) meminta ACC proposal: \"{$s->judul}\".", route('dosen.persetujuan'), 'check-circle'));
        }

        return $p;
    }

    /**
     * Putuskan satu baris persetujuan. PU/PP oleh dosen bersangkutan; baris
     * Koordinator Skripsi baru bisa diputuskan setelah PU dan PP setuju.
     */
    public function putuskanAcc(Persetujuan $ps, User $user, bool $setuju, ?string $catatan): void
    {
        $p = $ps->permohonan;
        abort_unless($p->status === 'menunggu' && $ps->status === 'menunggu', 422);
        if ($ps->peran === 'koord') {
            abort_unless($user->can('putuskan-judul'), 403);
            abort_if($p->persetujuan()->where('peran', '!=', 'koord')->where('status', '!=', 'setuju')->exists(), 422, 'Menunggu PU dan PP.');
        } else {
            abort_unless($user->dosen && $user->dosen->id === $ps->dosen_id, 403);
        }
        if (! $setuju && blank($catatan)) {
            throw ValidationException::withMessages(['catatan' => 'Tulis alasan agar mahasiswa bisa memperbaiki.']);
        }

        DB::transaction(function () use ($ps, $p, $user, $setuju, $catatan) {
            $ps->update(['status' => $setuju ? 'setuju' : 'tolak', 'user_id' => $user->id, 'catatan' => $catatan ?: null, 'diputuskan_at' => now()]);
            if (! $setuju) {
                $p->update(['status' => 'ditolak', 'selesai_at' => now()]);
            } elseif ($ps->peran === 'koord') {
                $p->update(['status' => 'disetujui', 'selesai_at' => now()]);
            }
        });

        $s = $p->skripsi;
        $m = $s->mahasiswa;
        $label = Persetujuan::PERAN[$ps->peran];
        if (! $setuju) {
            $m->user?->notify(new Pemberitahuan('ACC proposal dikembalikan', "{$label}: {$catatan}", route('mahasiswa.bimbingan'), 'x-circle'));
        } elseif ($ps->peran === 'koord') {
            $m->user?->notify(new Pemberitahuan('Proposal di-ACC', 'Proposal Anda disetujui PU, PP, dan Koordinator Skripsi. Lembar ACC ber-QR bisa diunduh.', route('mahasiswa.bimbingan'), 'check-circle'));
        } elseif (! $p->persetujuan()->where('peran', '!=', 'koord')->where('status', '!=', 'setuju')->exists()) {
            $koord = User::role(Peran::KoordinatorSkripsi->value)->where('is_active', true)->get();
            Notification::send($koord, new Pemberitahuan('ACC proposal menunggu Anda', "PU dan PP sudah menyetujui proposal {$m->nama} ({$m->nim}).", route('koord.acc'), 'check-circle'));
        }
    }
}
