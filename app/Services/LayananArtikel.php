<?php

namespace App\Services;

use App\Enums\Jalur;
use App\Enums\TahapSkripsi;
use App\Models\Artikel;
use App\Models\Skripsi;
use App\Notifications\Pemberitahuan;
use App\Support\SyaratAlur;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Jalur publikasi setelah Sempro (tahap Artikel): PU & PP menyetujui artikel untuk submit (permohonan acc_artikel),
 * mahasiswa mencatat pengiriman ke jurnal/prosiding dan perkembangan prosesnya, lalu mengunggah LoA.
 * Artikel diterima → tahap Sidang (atau sejak dikirim, bila LoA tidak disyaratkan di tabel syarat alur). Ditolak → boleh kirim ke jurnal lain tanpa persetujuan ulang.
 */
class LayananArtikel
{
    public function __construct(protected PenyimpananBerkas $penyimpanan, protected LayananBimbingan $bimbingan) {}

    public function diterima(Skripsi $s): ?Artikel
    {
        return $s->artikel()->whereIn('status', ['diterima', 'terbit'])->first();
    }

    public function wajibLoa(Skripsi $s): bool
    {
        return (bool) SyaratAlur::nilai('loa', 'sidang', SyaratAlur::kelompok($s->mahasiswa, $s));
    }

    /** Setelah admin mematikan syarat LoA: skripsi yang artikelnya sudah dikirim ikut pindah ke tahap Sidang. */
    public function majukanTanpaLoa(): int
    {
        return Skripsi::query()->where('aktif', true)->where('jalur', Jalur::Publikasi->value)->where('tahap', TahapSkripsi::Artikel->value)
            ->whereHas('artikel', fn ($q) => $q->whereIn('status', ['disubmit', 'review', 'revisi']))->with('mahasiswa')->get()
            ->reject(fn (Skripsi $s) => $this->wajibLoa($s))->each(fn (Skripsi $s) => $s->update(['tahap' => TahapSkripsi::Sidang]))->count();
    }

    public function berjalan(Skripsi $s): ?Artikel
    {
        return $s->artikel()->whereIn('status', ['disubmit', 'review', 'revisi'])->first();
    }

    /** @return list<string> */
    public function hambatanSubmit(Skripsi $s): array
    {
        if ($s->jalur !== Jalur::Publikasi) {
            return ['Hanya untuk jalur publikasi ilmiah.'];
        }
        $alasan = [];
        // Tanpa syarat LoA skripsi sudah di tahap Sidang sejak artikel dikirim; bila ditolak jurnal, boleh dikirim ke tempat lain.
        $kirimLagi = $s->tahap === TahapSkripsi::Sidang && ! $this->diterima($s) && $s->artikel()->exists();
        if ($s->tahap !== TahapSkripsi::Artikel && ! $kirimLagi) {
            $alasan[] = "Tahap skripsi saat ini: {$s->tahap->label()}.";
        }
        if (! $this->bimbingan->disetujui($s, 'acc_artikel')) {
            $alasan[] = 'Artikel belum disetujui PU dan PP untuk disubmit (minta di menu Bimbingan).';
        }
        if ($this->berjalan($s)) {
            $alasan[] = 'Masih ada artikel yang sedang diproses jurnal. Perbarui statusnya dulu.';
        }

        return $alasan;
    }

    /** @param array{judul: string, venue: string, jenis: string, peringkat: string, url: ?string, tgl_submit: string} $data */
    public function submit(Skripsi $s, array $data, UploadedFile $naskah): Artikel
    {
        if ($h = $this->hambatanSubmit($s)) {
            throw ValidationException::withMessages(['artikel' => implode(' ', $h)]);
        }
        $m = $s->mahasiswa;
        $a = DB::transaction(function () use ($s, $data, $naskah, $m) {
            $b = $this->penyimpanan->simpan($naskah, "artikel/{$m->nim}", $s);
            $a = $s->artikel()->create($data + ['status' => 'disubmit', 'naskah_id' => $b->id]);
            $a->riwayat()->create(['status' => 'disubmit', 'tanggal' => $data['tgl_submit'], 'berkas_id' => $b->id, 'catatan' => 'Dikirim ke '.$data['venue']]);
            if ($s->tahap === TahapSkripsi::Artikel && ! $this->wajibLoa($s)) {
                $s->update(['tahap' => TahapSkripsi::Sidang]);
            }

            return $a;
        });
        $this->kabariPembimbing($s, 'Artikel disubmit', "{$m->nama} mengirim artikel ke {$a->venue} ({$a->peringkatLabel()}).");

        return $a;
    }

    /** Catat perkembangan dari jurnal. Status "diterima" wajib disertai LoA dan memindahkan skripsi ke tahap Sidang. */
    public function perbarui(Artikel $a, string $status, string $tanggal, ?string $catatan, ?UploadedFile $berkas): void
    {
        abort_unless($a->berjalan() || ($a->status === 'diterima' && $status === 'terbit'), 422);
        abort_unless(array_key_exists($status, Artikel::STATUS) && $status !== 'disubmit', 422);
        if ($status === 'diterima' && ! $berkas) {
            throw ValidationException::withMessages(['berkas' => 'Unggah Letter of Acceptance (LoA) atau bukti diterima.']);
        }
        if (in_array($status, ['revisi', 'ditolak'], true) && blank($catatan)) {
            throw ValidationException::withMessages(['catatan' => 'Tulis ringkasan keputusan/masukan dari jurnal.']);
        }
        $s = $a->skripsi;
        $m = $s->mahasiswa;

        DB::transaction(function () use ($a, $status, $tanggal, $catatan, $berkas, $s, $m) {
            $b = $berkas ? $this->penyimpanan->simpan($berkas, "artikel/{$m->nim}", $s) : null;
            $a->riwayat()->create(['status' => $status, 'tanggal' => $tanggal, 'catatan' => $catatan ?: null, 'berkas_id' => $b?->id]);
            $ubah = ['status' => $status];
            if ($status === 'diterima') {
                $ubah += ['loa_id' => $b->id, 'tgl_diterima' => $tanggal];
            }
            $a->update($ubah);
            if ($status === 'diterima' && $s->tahap === TahapSkripsi::Artikel) {
                $s->update(['tahap' => TahapSkripsi::Sidang]);
            }
        });

        $label = Artikel::STATUS[$status][0];
        $this->kabariPembimbing($s, "Artikel {$m->nama}: {$label}", "{$a->venue}".($catatan ? " — {$catatan}" : '.'));
        if ($status === 'diterima') {
            $m->user?->notify(new Pemberitahuan('Artikel diterima', 'Selamat! Skripsi Anda masuk tahap Sidang. Minta rekomendasi sidang ke PU & PP di menu Bimbingan.', route('mahasiswa.bimbingan'), 'award'));
        }
    }

    protected function kabariPembimbing(Skripsi $s, string $judul, string $pesan): void
    {
        foreach ($s->pembimbingAktif()->with('dosen.user')->get() as $pb) {
            $pb->dosen->user?->notify(new Pemberitahuan($judul, $pesan, route('dosen.persetujuan', ['skripsi' => $s->id]), 'file'));
        }
    }
}
