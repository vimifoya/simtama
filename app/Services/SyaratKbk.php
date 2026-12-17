<?php

namespace App\Services;

use App\Models\LogSistem;
use App\Models\Mahasiswa;
use App\Models\MkPilihan;
use App\Models\PengecualianKbk;
use App\Models\SkalaNilai;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Syarat memilih KBK (Agung 2026-12-17): lulus minimal `kbk.min_mk` MK pilihan ber-KBK itu dengan nilai minimal
 * `kbk.nilai_min` (bawaan 3 MK, C). MK yang masuk lebih dari satu KBK dihitung untuk semuanya. Nilai MK pilihan
 * diisi mahasiswa di Data akademik dan disahkan Dosen PA (disalin ke `mahasiswa.mk_pilihan`).
 * Koordinator Skripsi bisa memberi pengecualian per KBK (wajib alasan). Mahasiswa transisi tidak terkena.
 */
class SyaratKbk
{
    protected ?Collection $mk = null;

    public function __construct(protected LayananAkademik $akademik) {}

    public function minMk(): int
    {
        return max(0, (int) pengaturan('kbk.min_mk'));
    }

    public function nilaiMin(): string
    {
        return (string) pengaturan('kbk.nilai_min');
    }

    public function berlaku(Mahasiswa $m): bool
    {
        return config('simtama.syarat_kbk', true) && $this->minMk() > 0 && ! $this->akademik->transisi($m);
    }

    /** Mahasiswa belum pernah mengisi MK pilihan yang sudah disahkan. */
    public function belumIsi(Mahasiswa $m): bool
    {
        return $this->berlaku($m) && $m->mk_pilihan === null;
    }

    /** Huruf yang memenuhi nilai minimal (dari skala nilai admin). @return list<string> */
    public function hurufLulus(): array
    {
        $skala = SkalaNilai::query()->orderByDesc('nilai_min')->get(['huruf', 'nilai_min']);
        $batas = $skala->firstWhere('huruf', $this->nilaiMin())?->nilai_min;

        return $skala->filter(fn ($s) => $batas === null ? $s->nilai_min >= 60 : $s->nilai_min >= $batas)->pluck('huruf')->all();
    }

    /** @return Collection<int, MkPilihan> */
    public function daftarMk(): Collection
    {
        return $this->mk ??= MkPilihan::query()->orderBy('kode')->get()->keyBy('id');
    }

    /** KBK sebuah entri MK (data master terbaru; bila MK sudah dihapus memakai salinan saat diisi). @return list<string> */
    protected function kbkMk(array $entri): array
    {
        return (array) ($this->daftarMk()->get($entri['id'] ?? 0)?->kbk ?? $entri['kbk'] ?? []);
    }

    /**
     * Status tiap KBK untuk mahasiswa ini.
     *
     * @return array<string, array{boleh: bool, lulus: int, min: int, alasan: ?string, pengecualian: ?string}>
     */
    public function status(Mahasiswa $m): array
    {
        $daftar = (array) pengaturan('kbk.daftar');
        $berlaku = $this->berlaku($m);
        $huruf = $this->hurufLulus();
        $min = $this->minMk();
        $pengecualian = $berlaku ? PengecualianKbk::query()->where('mahasiswa_id', $m->id)->pluck('alasan', 'kbk') : collect();
        $lulus = collect((array) $m->mk_pilihan)->filter(fn ($e) => in_array($e['nilai'] ?? null, $huruf, true));

        $hasil = [];
        foreach ($daftar as $kbk) {
            $n = $lulus->filter(fn ($e) => in_array($kbk, $this->kbkMk($e), true))->count();
            $kecuali = $pengecualian[$kbk] ?? null;
            $boleh = ! $berlaku || $n >= $min || $kecuali !== null;
            $hasil[$kbk] = [
                'boleh' => $boleh, 'lulus' => $n, 'min' => $min, 'pengecualian' => $kecuali,
                'alasan' => $boleh ? null : ($m->mk_pilihan === null
                    ? 'Isi MK pilihan yang sudah lulus di Data akademik'
                    : "Lulus $n dari $min MK pilihan KBK ini (nilai minimal {$this->nilaiMin()})"),
            ];
        }

        return $hasil;
    }

    public function alasan(Mahasiswa $m, string $kbk): ?string
    {
        if (! $this->berlaku($m)) {
            return null;
        }

        $st = $this->status($m);

        return array_key_exists($kbk, $st) ? $st[$kbk]['alasan'] : 'KBK tidak dikenal';
    }

    /** Hambatan umum untuk pengajuan judul (kosong = ada KBK yang boleh dipilih). @return list<string> */
    public function hambatan(Mahasiswa $m): array
    {
        if (! $this->berlaku($m)) {
            return [];
        }
        if ($m->mk_pilihan === null) {
            return ['Isi MK pilihan yang sudah lulus beserta nilainya di Data akademik, lalu tunggu pengesahan Dosen PA.'];
        }
        if (! collect($this->status($m))->contains('boleh', true)) {
            return ["Belum memenuhi syarat KBK mana pun: lulus minimal {$this->minMk()} MK pilihan satu KBK dengan nilai minimal {$this->nilaiMin()}."];
        }

        return [];
    }

    public function beriPengecualian(Mahasiswa $m, string $kbk, string $alasan, User $oleh): PengecualianKbk
    {
        $p = PengecualianKbk::query()->updateOrCreate(['mahasiswa_id' => $m->id, 'kbk' => $kbk], ['alasan' => $alasan, 'oleh' => $oleh->id]);
        LogSistem::catat('judul', 'pengecualian', "Pengecualian syarat KBK \"$kbk\" untuk {$m->nim} {$m->nama}: $alasan", $m);

        return $p;
    }
}
