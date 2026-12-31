<?php

namespace App\Services;

use App\Enums\HasilUjian;
use App\Enums\Jalur;
use App\Enums\StatusJudul;
use App\Enums\StatusUjian;
use App\Enums\TahapSkripsi;
use App\Models\PengajuanJudul;
use App\Models\PermohonanAcc;
use App\Models\Skripsi;
use App\Models\User;
use Illuminate\Validation\ValidationException;

/**
 * Perubahan judul (Panduan Lamp. 24) dan pindah jalur. Keduanya permohonan berjenjang
 * PU & PP → Koordinator Skripsi (PermohonanAcc::PERUBAHAN), tanpa syarat jumlah log.
 *
 * - Perubahan judul: skripsi lama ditutup (aktif=false, berakhir=ganti_judul) beserta log, ACC, dan ujiannya;
 *   skripsi baru dibuat dengan PU/PP yang sama, mulai lagi dari bimbingan proposal → Seminar Proposal ulang.
 * - Pindah jalur: jalur diganti di skripsi yang sama. Setelah Sempro, tahap Penelitian/Semhas ↔ Artikel menyesuaikan.
 *   Pindah ke publikasi wajib melampirkan pernyataan komitmen (Lamp. 20).
 */
class LayananPerubahan
{
    public function __construct(protected LayananBimbingan $bimbingan) {}

    /** @return list<string> */
    public function hambatan(Skripsi $s, string $jenis): array
    {
        $alasan = [];
        if (! $s->aktif) {
            $alasan[] = 'Skripsi ini sudah tidak aktif.';
        }
        if (in_array($s->tahap, [TahapSkripsi::RevisiAkhir, TahapSkripsi::Lulus], true)) {
            $alasan[] = 'Skripsi sudah sampai tahap '.strtolower($s->tahap->label()).'.';
        } elseif ($jenis === 'pindah_jalur' && $s->tahap === TahapSkripsi::Sidang) {
            $alasan[] = 'Pindah jalur tidak bisa lagi setelah memenuhi syarat Sidang.';
        }
        $ujian = $s->ujian()->where(fn ($q) => $q->whereIn('status', StatusUjian::berjalanSemua())
            ->orWhere(fn ($q) => $q->where('status', StatusUjian::Selesai->value)->where('hasil', '!=', HasilUjian::Ulang->value)))->first();
        if ($ujian) {
            $alasan[] = "{$ujian->jenis->label()} masih berjalan (".strtolower($ujian->status->label()).'). Selesaikan atau batalkan dulu.';
        }
        if ($s->permohonanAcc()->where('status', 'menunggu')->exists()) {
            $alasan[] = 'Masih ada permohonan persetujuan yang sedang diproses.';
        }
        if ($s->pembimbingAktif()->count() < 2) {
            $alasan[] = 'PU dan PP belum lengkap.';
        }

        return $alasan;
    }

    /** Pilihan log bimbingan setelah ganti judul. */
    public const LOG = ['baru' => 'Mulai log baru dari nol', 'lama' => 'Ikuti log lama (log disetujui ikut dihitung)'];

    /** Ajukan perubahan judul. $data: judul, ringkasan, alasan, log (baru|lama). */
    public function ajukanJudul(Skripsi $s, array $data, ?int $berkasId = null): PermohonanAcc
    {
        $this->cek($s, 'ganti_judul');
        if (mb_strtolower(trim($data['judul'])) === mb_strtolower(trim($s->judul))) {
            throw ValidationException::withMessages(['judulBaru' => 'Judul baru sama dengan judul lama.']);
        }

        return $this->bimbingan->buatPermohonan($s, 'ganti_judul', $berkasId, $data['alasan'], [
            'judul_lama' => $s->judul, 'judul_baru' => trim($data['judul']), 'ringkasan' => $data['ringkasan'], 'tahap' => $s->tahap->value,
            'log' => array_key_exists($data['log'] ?? '', self::LOG) ? $data['log'] : 'baru',
        ]);
    }

    /** Koordinator Skripsi boleh mengubah pilihan log selama permohonan belum diputuskan. */
    public function aturLog(PermohonanAcc $p, string $log, User $koord): void
    {
        abort_unless($p->jenis === 'ganti_judul' && $p->status === 'menunggu' && array_key_exists($log, self::LOG), 422);
        abort_unless($koord->can('putuskan-judul'), 403);
        $p->update(['data' => ['log' => $log] + $p->data]);
    }

    /** Ajukan pindah jalur. Ke publikasi wajib berkas pernyataan komitmen (Lamp. 20). */
    public function ajukanJalur(Skripsi $s, Jalur $tujuan, string $alasan, ?int $berkasId): PermohonanAcc
    {
        $this->cek($s, 'pindah_jalur');
        if ($tujuan === $s->jalur) {
            throw ValidationException::withMessages(['jalurBaru' => 'Skripsi sudah di jalur '.$tujuan->label().'.']);
        }
        if ($tujuan === Jalur::Publikasi && ! $berkasId) {
            throw ValidationException::withMessages(['berkasJalur' => 'Lampirkan pernyataan komitmen jalur publikasi (Lamp. 20).']);
        }

        return $this->bimbingan->buatPermohonan($s, 'pindah_jalur', $berkasId, $alasan, [
            'jalur_lama' => $s->jalur->value, 'jalur_baru' => $tujuan->value, 'tahap' => $s->tahap->value,
        ]);
    }

    /** Tahap setelah pindah jalur (hanya tahap pasca-Sempro yang berbeda antarjalur). */
    public function tahapPindah(TahapSkripsi $tahap, Jalur $tujuan): TahapSkripsi
    {
        return match (true) {
            $tujuan === Jalur::Publikasi && in_array($tahap, [TahapSkripsi::Penelitian, TahapSkripsi::Semhas], true) => TahapSkripsi::Artikel,
            $tujuan === Jalur::Reguler && $tahap === TahapSkripsi::Artikel => TahapSkripsi::Penelitian,
            default => $tahap,
        };
    }

    /**
     * Terapkan permohonan yang sudah disetujui lengkap (dipanggil LayananBimbingan dalam transaksi).
     * Mengembalikan kalimat langkah berikutnya untuk notifikasi mahasiswa.
     */
    public function terapkan(PermohonanAcc $p, User $koord): string
    {
        $s = $p->skripsi;
        $d = $p->data;

        if ($p->jenis === 'pindah_jalur') {
            $tujuan = Jalur::from($d['jalur_baru']);
            $tahap = $this->tahapPindah($s->tahap, $tujuan);
            $s->update(['jalur' => $tujuan, 'tahap' => $tahap]);

            return "Skripsi kini jalur {$tujuan->label()}, tahap ".strtolower($tahap->label()).'.';
        }

        $baru = Skripsi::query()->create([
            'mahasiswa_id' => $s->mahasiswa_id, 'skripsi_asal_id' => $s->id, 'judul' => $d['judul_baru'], 'ringkasan' => $d['ringkasan'],
            'kbk' => $s->kbk, 'jalur' => $s->jalur, 'tahap' => TahapSkripsi::Proposal, 'aktif' => true, 'tgl_mulai' => today(),
        ]);
        foreach ($s->pembimbingAktif()->get() as $pb) {
            $pb->update(['aktif' => false, 'berakhir_at' => now(), 'alasan_ganti' => 'Perubahan judul']);
            $baru->pembimbing()->create(['dosen_id' => $pb->dosen_id, 'peran' => $pb->peran, 'ditetapkan_oleh' => $koord->id]);
        }
        if (($d['log'] ?? 'baru') === 'lama') {
            // Log yang sudah disetujui disalin (skripsi lama tetap menyimpan riwayat aslinya).
            foreach ($s->log()->where('status', 'disetujui')->get() as $log) {
                $baru->log()->create($log->only(['fase', 'dosen_id', 'tanggal', 'topik', 'uraian', 'berkas_id', 'status', 'tanggapan', 'diputuskan_at']));
            }
        }
        $s->update(['aktif' => false, 'berakhir' => 'ganti_judul']);
        PengajuanJudul::query()->create([
            'mahasiswa_id' => $s->mahasiswa_id, 'skripsi_id' => $baru->id, 'jenis' => 'ganti', 'judul' => $d['judul_baru'], 'ringkasan' => $d['ringkasan'],
            'kbk' => $s->kbk, 'jalur' => $s->jalur, 'status' => StatusJudul::Disetujui, 'catatan' => 'Perubahan judul (Lamp. 24): '.$p->catatan,
            'proposal_id' => $p->berkas_id, 'diputuskan_oleh' => $koord->id, 'diputuskan_at' => now(),
        ]);

        return ($d['log'] ?? 'baru') === 'lama'
            ? 'Judul baru berlaku dengan PU dan PP yang sama; log bimbingan lama tetap dihitung. Minta ACC proposal, lalu ikuti Seminar Proposal ulang.'
            : 'Judul baru berlaku dengan PU dan PP yang sama. Mulai lagi log bimbingan proposal, minta ACC proposal, lalu ikuti Seminar Proposal ulang.';
    }

    protected function cek(Skripsi $s, string $jenis): void
    {
        if ($h = $this->hambatan($s, $jenis)) {
            throw ValidationException::withMessages(['perubahan' => implode(' ', $h)]);
        }
    }
}
