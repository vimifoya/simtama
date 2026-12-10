<?php

namespace App\Services;

use App\Models\Dosen;
use App\Models\Mahasiswa;
use App\Models\Pembimbing;
use Illuminate\Support\Collection;

/**
 * Beban bimbingan & kuota otomatis (keputusan prodi, bukan pengaturan admin):
 * dosen homebase maksimal 50% dari mahasiswa aktif (sudah mengajukan judul,
 * belum lulus), dihitung PU + PP. Dosen luar homebase tidak dibatasi.
 */
class BebanBimbingan
{
    protected ?int $aktif = null;

    protected ?Collection $beban = null;

    public function mahasiswaAktif(): int
    {
        return $this->aktif ??= Mahasiswa::query()->aktifSkripsi()->count();
    }

    public function persenKuota(): int
    {
        return (int) config('simtama.kuota_bimbingan_persen', 50);
    }

    /** Batas jumlah bimbingan per dosen homebase (dibulatkan ke atas, minimal 1). */
    public function kuota(): int
    {
        return max(1, (int) ceil($this->mahasiswaAktif() * $this->persenKuota() / 100));
    }

    /** @return Collection<int, array{pu: int, pp: int}> per dosen_id */
    public function bebanPerDosen(): Collection
    {
        return $this->beban ??= Pembimbing::query()
            ->where('aktif', true)->whereHas('skripsi', fn ($q) => $q->where('aktif', true)->where('tahap', '!=', 'lulus'))
            ->selectRaw("dosen_id, sum(case when peran = 'pu' then 1 else 0 end) as pu, sum(case when peran = 'pp' then 1 else 0 end) as pp")
            ->groupBy('dosen_id')->get()
            ->mapWithKeys(fn ($r) => [$r->dosen_id => ['pu' => (int) $r->pu, 'pp' => (int) $r->pp]]);
    }

    public function jumlah(Dosen|int $dosen): int
    {
        $b = $this->bebanPerDosen()->get($dosen instanceof Dosen ? $dosen->id : $dosen);

        return $b ? $b['pu'] + $b['pp'] : 0;
    }

    public function penuh(Dosen $dosen): bool
    {
        return $dosen->homebase && $this->jumlah($dosen) >= $this->kuota();
    }

    /**
     * Alasan dosen tidak bisa ditetapkan sebagai PU/PP baru (syarat + kuota), null bila bisa.
     */
    public function alasanTidakBisa(Dosen $dosen, string $peran): ?string
    {
        if ($alasan = $dosen->alasanTidakMemenuhi($peran)) {
            return $alasan;
        }
        if ($this->penuh($dosen)) {
            return 'Kuota penuh ('.$this->jumlah($dosen).'/'.$this->kuota().')';
        }

        return null;
    }

    /** Data kartu beranda. */
    public function ringkasan(): array
    {
        $kuota = $this->kuota();
        $aktif = $this->mahasiswaAktif();
        $beban = $this->bebanPerDosen();

        $baris = Dosen::query()->aktif()->orderBy('nama')->get()->map(function (Dosen $d) use ($beban, $kuota, $aktif) {
            $b = $beban->get($d->id, ['pu' => 0, 'pp' => 0]);
            $total = $b['pu'] + $b['pp'];

            return [
                'id' => $d->id,
                'nama' => $d->nama_lengkap,
                'homebase' => $d->homebase,
                'instansi' => $d->instansi,
                'pu' => $b['pu'],
                'pp' => $b['pp'],
                'total' => $total,
                'persen' => $aktif ? round($total / $aktif * 100) : 0,
                'isi' => $d->homebase ? min(100, (int) round($total / $kuota * 100)) : 0,
                'penuh' => $d->homebase && $total >= $kuota,
            ];
        });

        $homebase = $baris->where('homebase', true)->sortBy([['total', 'desc'], ['nama', 'asc']])->values();

        return [
            'aktif' => $aktif,
            'kuota' => $kuota,
            'persen' => $this->persenKuota(),
            'homebase' => $homebase,
            'luar' => $baris->where('homebase', false)->filter(fn ($b) => $b['total'] > 0)->sortByDesc('total')->values(),
            'penuh' => $homebase->where('penuh', true)->count(),
            'terisi' => $homebase->sum('total'),
            'kapasitas' => $homebase->count() * $kuota,
        ];
    }
}
