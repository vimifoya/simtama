<?php

namespace App\Services;

use App\Enums\JenisUjian;
use App\Enums\Peran;
use App\Enums\TahapSkripsi;
use App\Models\BerkasAkhir;
use App\Models\Persyaratan;
use App\Models\SkalaNilai;
use App\Models\Skripsi;
use App\Models\User;
use App\Notifications\Pemberitahuan;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Setelah revisi sidang disetujui: mahasiswa mengunggah berkas administrasi akhir (syarat "akhir"),
 * staf memeriksa per berkas, lalu mengesahkan kelulusan. Nilai akhir = komponen ujian berbobot + skor durasi
 * (config simtama.nilai_akhir), huruf dari skala nilai admin. Hasilnya lembar nilai PDF ber-QR.
 */
class LayananKelulusan
{
    public function __construct(protected PenyimpananBerkas $penyimpanan, protected LayananUjian $ujian) {}

    /** @return Collection<int, Persyaratan> */
    public function syarat(Skripsi $s): Collection
    {
        return Persyaratan::query()->untuk('akhir', $s->jalur->value)->with('template')->get()->whereNull('kondisi')->values();
    }

    /** @param array<int, UploadedFile|null> $berkas persyaratan_id => file */
    public function ajukan(Skripsi $s, array $berkas): void
    {
        abort_unless($s->tahap === TahapSkripsi::RevisiAkhir && in_array($s->akhir_status, [null, 'diajukan', 'perbaikan'], true), 422);
        $m = $s->mahasiswa;

        DB::transaction(function () use ($s, $berkas, $m) {
            $ada = $s->berkasAkhir()->get()->keyBy('persyaratan_id');
            $kurang = [];
            foreach ($this->syarat($s) as $p) {
                $file = $berkas[$p->id] ?? null;
                $row = $ada[$p->id] ?? null;
                if ($file instanceof UploadedFile) {
                    $b = $this->penyimpanan->simpan($file, "akhir/{$m->nim}", $s);
                    BerkasAkhir::query()->updateOrCreate(['skripsi_id' => $s->id, 'persyaratan_id' => $p->id], [
                        'berkas_id' => $b->id, 'status' => 'menunggu', 'catatan' => null, 'diperiksa_oleh' => null, 'diperiksa_at' => null,
                    ]);
                } elseif ($p->wajib && (! $row || $row->status === 'ditolak')) {
                    $kurang["berkas.{$p->id}"] = $row ? 'Unggah perbaikan berkas ini.' : 'Berkas wajib diunggah.';
                }
            }
            if ($kurang) {
                throw ValidationException::withMessages($kurang);
            }
            $s->update(['akhir_status' => 'diajukan', 'akhir_diajukan_at' => now()]);
        });

        $staf = User::permission('kelola-kelulusan')->where('is_active', true)->get();
        Notification::send($staf, new Pemberitahuan('Administrasi akhir masuk', "{$m->nama} ({$m->nim}) mengunggah berkas administrasi akhir.", route('kelola.kelulusan'), 'award'));
    }

    public function periksa(BerkasAkhir $b, string $status, ?string $catatan, User $staf): void
    {
        abort_unless($b->skripsi->akhir_status === 'diajukan', 422);
        abort_unless(in_array($status, ['valid', 'ditolak', 'menunggu'], true), 422);
        if ($status === 'ditolak' && blank($catatan)) {
            throw ValidationException::withMessages(['catatan' => 'Tulis alasan penolakan agar mahasiswa bisa memperbaiki.']);
        }
        $b->update([
            'status' => $status, 'catatan' => $status === 'ditolak' ? $catatan : null,
            'diperiksa_oleh' => $status === 'menunggu' ? null : $staf->id, 'diperiksa_at' => $status === 'menunggu' ? null : now(),
        ]);
    }

    /** Selesai memeriksa: ada yang ditolak → kembali ke mahasiswa; semua wajib valid → siap disahkan. */
    public function selesaiPeriksa(Skripsi $s): void
    {
        abort_unless($s->akhir_status === 'diajukan', 422);
        $berkas = $s->berkasAkhir()->with('persyaratan')->get();
        if ($berkas->contains('status', 'menunggu')) {
            throw ValidationException::withMessages(['periksa' => 'Masih ada berkas yang belum diperiksa.']);
        }
        $ditolak = $berkas->where('status', 'ditolak');
        if ($ditolak->isNotEmpty()) {
            $s->update(['akhir_status' => 'perbaikan']);
            $s->mahasiswa->user?->notify(new Pemberitahuan('Administrasi akhir perlu diperbaiki',
                $ditolak->map(fn ($b) => "{$b->persyaratan->nama}: {$b->catatan}")->implode('; '), route('mahasiswa.ujian'), 'alert'));

            return;
        }
        $s->update(['akhir_status' => 'valid']);
    }

    /** Skor durasi dari lama (bulan) Seminar Proposal → Sidang. */
    public function skorDurasi(float $bulan): int
    {
        foreach (pengaturan('nilai_akhir.durasi') as [$batas, $skor]) {
            if ($batas === null || $bulan <= $batas) {
                return $skor;
            }
        }

        return 0;
    }

    /**
     * Rincian nilai akhir. Komponen yang belum ada nilainya membuat total null.
     *
     * @return array{komponen: list<array{kode: string, nama: string, bobot: int, nilai: ?float, kontribusi: ?float, ket: ?string}>, total: ?float, huruf: ?string, bulan: ?float}
     */
    public function rincian(Skripsi $s): array
    {
        $bobot = (array) (pengaturan('nilai_akhir.bobot')[$s->jalur->value] ?? []);
        $sempro = $this->ujian->lulus($s, JenisUjian::Sempro);
        $sidang = $this->ujian->lulus($s, JenisUjian::Sidang);
        $bulan = $sempro?->jadwal_mulai && $sidang?->jadwal_mulai
            ? round(CarbonImmutable::parse($sempro->jadwal_mulai)->startOfDay()->diffInMonths(CarbonImmutable::parse($sidang->jadwal_mulai)->startOfDay()), 1)
            : null;

        $komponen = [];
        $total = 0.0;
        $lengkap = true;
        foreach ($bobot as $kode => $b) {
            if ($kode === 'durasi') {
                $nilai = $bulan === null ? null : (float) $this->skorDurasi($bulan);
                $nama = 'Durasi penyelesaian';
                $ket = $bulan === null ? null : str_replace('.', ',', (string) $bulan).' bulan sejak Sempro';
            } elseif ($kode === 'artikel') {
                // Publikasi ilmiah (Lamp. 30): dinilai keempat dosen saat sidang jalur publikasi.
                $nilai = $sidang?->nilai_artikel !== null ? (float) $sidang->nilai_artikel : null;
                $nama = 'Publikasi ilmiah';
                $a = $s->artikel()->whereIn('status', ['diterima', 'terbit'])->first();
                $ket = $a ? $a->venue.' · '.$a->peringkatLabel() : null;
            } else {
                $jenis = JenisUjian::tryFrom($kode);
                $u = $jenis ? $this->ujian->lulus($s, $jenis) : null;
                $nilai = $u?->nilai !== null ? (float) $u->nilai : null;
                $nama = $jenis?->label() ?? Str::headline($kode);
                $ket = $u?->jadwal_mulai?->translatedFormat('j M Y');
            }
            $kontribusi = $nilai === null ? null : round($nilai * $b / 100, 2);
            $lengkap = $lengkap && $nilai !== null;
            $total += $kontribusi ?? 0;
            $komponen[] = compact('kode', 'nama', 'nilai', 'kontribusi', 'ket') + ['bobot' => $b];
        }
        $total = $lengkap ? round($total, 2) : null;

        return ['komponen' => $komponen, 'total' => $total, 'huruf' => $total === null ? null : SkalaNilai::konversi($total)?->huruf, 'bulan' => $bulan];
    }

    /** @return list<string> */
    public function hambatanSahkan(Skripsi $s): array
    {
        $alasan = [];
        if ($s->tahap !== TahapSkripsi::RevisiAkhir) {
            $alasan[] = 'Skripsi belum di tahap administrasi akhir.';
        }
        if ($s->akhir_status !== 'valid') {
            $alasan[] = 'Berkas administrasi akhir belum dinyatakan valid.';
        }
        if ($this->rincian($s)['total'] === null) {
            $alasan[] = 'Komponen nilai akhir belum lengkap.';
        }

        return $alasan;
    }

    public function sahkan(Skripsi $s, User $staf, CarbonInterface $tanggal): void
    {
        if ($h = $this->hambatanSahkan($s)) {
            throw ValidationException::withMessages(['sahkan' => $h]);
        }
        $r = $this->rincian($s);

        DB::transaction(function () use ($s, $staf, $tanggal, $r) {
            $s->update([
                'tahap' => TahapSkripsi::Lulus, 'nilai_akhir' => $r['total'], 'nilai_huruf' => $r['huruf'], 'rincian_nilai' => $r,
                'tgl_lulus' => $tanggal->toDateString(), 'kode_lulus' => (string) Str::uuid(), 'disahkan_oleh' => $staf->id, 'disahkan_at' => now(),
            ]);
            $s->mahasiswa->update(['status' => 'lulus']);
        });

        $m = $s->mahasiswa;
        $m->user?->notify(new Pemberitahuan('Selamat, Anda lulus skripsi', "Nilai akhir {$r['total']} ({$r['huruf']}). Lembar nilai ber-QR bisa diunduh.", route('mahasiswa.ujian'), 'award'));
        foreach ($s->pembimbingAktif()->with('dosen.user')->get() as $pb) {
            $pb->dosen->user?->notify(new Pemberitahuan('Mahasiswa bimbingan lulus', "{$m->nama} ({$m->nim}) dinyatakan lulus skripsi.", route('dosen.bimbingan'), 'award'));
        }
        Notification::send(User::role(Peran::KoordinatorProdi->value)->where('is_active', true)->get(),
            new Pemberitahuan('Kelulusan disahkan', "{$m->nama} ({$m->nim}) lulus dengan nilai {$r['huruf']}.", route('kelola.kelulusan', ['tab' => 'lulus']), 'award'));
    }
}
