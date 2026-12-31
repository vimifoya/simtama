<?php

namespace App\Services;

use App\Enums\FaseBimbingan;
use App\Enums\Jalur;
use App\Enums\JenisUjian;
use App\Enums\TahapSkripsi;
use App\Models\BimbinganLog;
use App\Models\Dosen;
use App\Models\PermohonanAcc;
use App\Models\Persetujuan;
use App\Models\Skripsi;
use App\Models\User;
use App\Notifications\Pemberitahuan;
use App\Support\RantaiPersetujuan;
use App\Support\SyaratAlur;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Log bimbingan (disetujui PU/PP dengan klik) dan persetujuan berjenjang per tahap
 * (jenis di PermohonanAcc::ATURAN, siapa yang menyetujui di RantaiPersetujuan, keduanya untuk ACC proposal,
 * rekomendasi Semhas/Sidang, artikel, perubahan judul, pindah jalur).
 * Hasilnya lembar persetujuan PDF ber-QR.
 */
class LayananBimbingan
{
    /** Log disetujui minimal sebelum meminta persetujuan (tabel syarat alur, menurut ujian yang dituju). */
    public function minLog(Skripsi $s, ?string $jenis = null): int
    {
        $ujian = PermohonanAcc::ATURAN[$jenis ?? $this->jenisAcc($s)]['ujian'] ?? 'sidang';

        return (int) SyaratAlur::nilai('log', $ujian, SyaratAlur::kelompok($s->mahasiswa, $s));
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

    /** Jenis permohonan persetujuan yang berlaku pada tahap skripsi saat ini (null = tidak ada). */
    public function jenisAcc(Skripsi $s): ?string
    {
        return match ($s->tahap) {
            TahapSkripsi::Proposal => 'acc_proposal',
            TahapSkripsi::Penelitian, TahapSkripsi::Semhas => $s->jalur === Jalur::Reguler ? 'rekomendasi_semhas' : null,
            TahapSkripsi::Artikel => $s->jalur === Jalur::Publikasi ? 'acc_artikel' : null,
            TahapSkripsi::Sidang => 'rekomendasi_sidang',
            default => null,
        };
    }

    /** Fase log yang dihitung. Jalur publikasi: rekomendasi sidang memakai log fase artikel (sejak Sempro). */
    public function faseAcc(Skripsi $s, string $jenis): FaseBimbingan
    {
        if ($jenis === 'rekomendasi_sidang' && $s->jalur === Jalur::Publikasi) {
            return FaseBimbingan::Artikel;
        }

        return FaseBimbingan::from(PermohonanAcc::ATURAN[$jenis]['fase']);
    }

    /** Permohonan terakhir yang sudah disetujui lengkap untuk jenis ini. */
    public function disetujui(Skripsi $s, string $jenis): ?PermohonanAcc
    {
        return $s->permohonanAcc()->where('jenis', $jenis)->where('status', 'disetujui')->latest('id')->first();
    }

    /** @return list<string> */
    public function hambatanAcc(Skripsi $s, ?string $jenis = null): array
    {
        $jenis ??= $this->jenisAcc($s);
        if (! $jenis) {
            return ['Tidak ada persetujuan pembimbing yang perlu diminta pada tahap '.strtolower($s->tahap->label()).'.'];
        }
        $aturan = PermohonanAcc::ATURAN[$jenis];
        $alasan = [];
        $fase = $this->faseAcc($s, $jenis);
        $jumlah = $this->jumlahDisetujui($s, $fase);
        $min = $this->minLog($s, $jenis);
        if ($jumlah < $min) {
            $alasan[] = 'Log bimbingan '.strtolower($fase->label())." disetujui {$jumlah} dari minimal {$min}.";
        }
        $ada = $s->permohonanAcc()->where('jenis', $jenis)->whereIn('status', ['menunggu', 'disetujui'])->first();
        if ($ada) {
            $alasan[] = $ada->status === 'disetujui' ? $aturan['judul'].' sudah disetujui.' : 'Permohonan '.lcfirst($aturan['judul']).' sedang diproses.';
        }
        if ($s->permohonanAcc()->whereIn('jenis', PermohonanAcc::PERUBAHAN)->where('status', 'menunggu')->exists()) {
            $alasan[] = 'Permohonan perubahan judul/jalur sedang diproses.';
        }
        if ($s->pembimbingAktif()->count() < 2) {
            $alasan[] = 'PU dan PP belum lengkap.';
        }

        return $alasan;
    }

    public function ajukanAcc(Skripsi $s, ?int $berkasId, ?string $catatan): PermohonanAcc
    {
        $jenis = $this->jenisAcc($s);
        if ($h = $this->hambatanAcc($s, $jenis)) {
            throw ValidationException::withMessages(['acc' => implode(' ', $h)]);
        }

        return $this->buatPermohonan($s, $jenis, $berkasId, $catatan);
    }

    /** Buat permohonan berjenjang menurut rantai persetujuan yang berlaku saat ini dan kabari giliran pertama. */
    public function buatPermohonan(Skripsi $s, string $jenis, ?int $berkasId, ?string $catatan, ?array $data = null): PermohonanAcc
    {
        $aturan = PermohonanAcc::ATURAN[$jenis];

        $p = DB::transaction(function () use ($s, $berkasId, $catatan, $jenis, $data) {
            $p = $s->permohonanAcc()->create(['kode' => (string) Str::uuid(), 'jenis' => $jenis, 'berkas_id' => $berkasId, 'catatan' => $catatan ?: null, 'data' => $data]);
            $pembimbing = $s->pembimbingAktif->keyBy('peran');
            foreach (RantaiPersetujuan::peran($jenis) as $peran) {
                if (isset(RantaiPersetujuan::PEMUTUS[$peran])) {
                    $p->persetujuan()->create(['peran' => $peran]);
                } elseif ($pb = $pembimbing[$peran] ?? null) {
                    $p->persetujuan()->create(['peran' => $peran, 'dosen_id' => $pb->dosen_id]);
                }
            }

            return $p;
        });

        $m = $s->mahasiswa;
        $baris = $p->persetujuan()->with('dosen.user')->get();
        foreach ($baris->whereNotNull('dosen_id') as $ps) {
            $ps->dosen->user?->notify(new Pemberitahuan('Permohonan '.lcfirst($aturan['judul']), "{$m->nama} ({$m->nim}) meminta persetujuan ".lcfirst($aturan['judul']).": \"{$s->judul}\".", route('dosen.persetujuan'), 'check-circle'));
        }
        if ($baris->whereNotNull('dosen_id')->isEmpty()) {
            $this->kabariGiliran($p);
        }

        return $p;
    }

    /**
     * Putuskan satu baris persetujuan. PU/PP oleh dosen bersangkutan; Koordinator Skripsi / Koordinator Prodi
     * baru bisa memutuskan setelah semua giliran sebelumnya setuju.
     */
    public function putuskanAcc(Persetujuan $ps, User $user, bool $setuju, ?string $catatan): void
    {
        $p = $ps->permohonan;
        $aturan = $p->aturan();
        $pemutus = RantaiPersetujuan::PEMUTUS[$ps->peran] ?? null;
        abort_unless($p->status === 'menunggu' && $ps->status === 'menunggu', 422);
        if ($pemutus) {
            abort_unless($user->can($pemutus['izin']->value), 403);
            abort_if($this->belumGiliran($p, $ps->peran), 422, 'Menunggu persetujuan sebelumnya.');
        } else {
            abort_unless($user->dosen && $user->dosen->id === $ps->dosen_id, 403);
        }
        if (! $setuju && blank($catatan)) {
            throw ValidationException::withMessages(['catatan' => 'Tulis alasan agar mahasiswa bisa memperbaiki.']);
        }

        // Perubahan judul/jalur langsung diterapkan saat disetujui lengkap (satu transaksi).
        $lanjut = DB::transaction(function () use ($ps, $p, $user, $setuju, $catatan) {
            $ps->update(['status' => $setuju ? 'setuju' : 'tolak', 'user_id' => $user->id, 'catatan' => $catatan ?: null, 'diputuskan_at' => now()]);
            if (! $setuju) {
                $p->update(['status' => 'ditolak', 'selesai_at' => now()]);
            } elseif (! $p->persetujuan()->where('status', '!=', 'setuju')->exists()) {
                $p->update(['status' => 'disetujui', 'selesai_at' => now()]);

                return $p->perubahan() ? app(LayananPerubahan::class)->terapkan($p, $user) : null;
            }

            return null;
        });

        $s = $p->skripsi;
        $m = $s->mahasiswa;
        $label = Persetujuan::PERAN[$ps->peran];
        $judul = $aturan['judul'];
        $p->refresh();
        $halaman = route($p->perubahan() ? 'mahasiswa.skripsi' : 'mahasiswa.bimbingan');
        if (! $setuju) {
            $m->user?->notify(new Pemberitahuan($judul.' dikembalikan', "{$label}: {$catatan}", $halaman, 'x-circle'));
        } elseif ($p->status === 'disetujui') {
            $lanjut ??= $aturan['ujian'] ? 'Anda bisa mendaftar '.JenisUjian::from($aturan['ujian'])->label().' saat periode dibuka.' : 'Artikel boleh dikirim ke jurnal/prosiding; catat pengirimannya di menu Artikel & LoA.';
            $m->user?->notify(new Pemberitahuan($judul.' disetujui', "Semua pihak menyetujui. {$lanjut} Lembar persetujuan ber-QR bisa diunduh.", $halaman, 'check-circle'));
        } else {
            $this->kabariGiliran($p);
        }
    }

    /** Kabari koordinator yang kini mendapat giliran memutuskan (tidak ada bila masih menunggu PU/PP). */
    protected function kabariGiliran(PermohonanAcc $p): void
    {
        $ps = $p->persetujuan()->where('status', 'menunggu')->get()->sortBy(fn ($x) => RantaiPersetujuan::GILIRAN[$x->peran])->first();
        $pemutus = $ps ? RantaiPersetujuan::PEMUTUS[$ps->peran] ?? null : null;
        if (! $pemutus) {
            return;
        }
        $m = $p->skripsi->mahasiswa;
        $sudah = $p->persetujuan()->where('status', 'setuju')->get()->map(fn ($x) => Persetujuan::PERAN[$x->peran]);
        $isi = "{$m->nama} ({$m->nim})".($sudah->isEmpty() ? ' mengajukan permohonan.' : ' sudah disetujui '.$sudah->join(', ', ' dan ').'.');
        Notification::send(User::role($pemutus['akun']->value)->where('is_active', true)->get(),
            new Pemberitahuan($p->aturan()['judul'].' menunggu Anda', $isi, route($pemutus['rute']), 'check-circle'));
    }

    public function belumGiliran(PermohonanAcc $p, string $peran): bool
    {
        return $p->persetujuan()->whereIn('peran', RantaiPersetujuan::sebelum($peran))->where('status', '!=', 'setuju')->exists();
    }
}
