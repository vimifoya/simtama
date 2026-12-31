<?php

namespace App\Livewire\Pengaturan;

use App\Enums\Izin;
use App\Models\Dosen;
use App\Support\Pengaturan;
use App\Support\SkemaPengaturan;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Kartu pengaturan admin yang dibentuk dari App\Support\SkemaPengaturan.
 * Tiap kartu disimpan sendiri, bisa dikembalikan ke bawaan, dan tercatat di Log sistem (lewat Pengaturan::set).
 */
class Aturan extends Component
{
    #[Locked]
    public string $halaman = '';

    /** Nilai isian per kunci (titik diganti "__" agar aman untuk wire:model). */
    public array $nilai = [];

    public string $tambahDosen = '';

    public function mount(string $halaman, Pengaturan $p): void
    {
        abort_unless(SkemaPengaturan::kartu($halaman), 404);
        $this->halaman = $halaman;
        $this->izinkan();
        $this->muat($p);
    }

    /** Halaman pengaturan yang disisipkan di halaman lain memakai izin halaman itu. */
    protected function izinkan(): void
    {
        $izin = match ($this->halaman) {
            'seminar' => Izin::KelolaUjian,
            'penyimpanan' => Izin::KelolaPenyimpanan,
            default => Izin::KelolaPengaturan,
        };
        abort_unless(auth()->user()?->can($izin->value), 403);
    }

    public static function aman(string $kunci): string
    {
        return str_replace('.', '__', $kunci);
    }

    protected function muat(Pengaturan $p): void
    {
        foreach ($this->semuaIsian() as $i) {
            $v = $p->get($i['kunci']);
            $this->nilai[self::aman($i['kunci'])] = match ($i['tipe']) {
                'daftar' => implode("\n", (array) $v),
                'ya_tidak' => (bool) $v,
                'tanggal' => (string) $v,
                'waktu' => $v ? Carbon::parse($v)->format('Y-m-d\TH:i') : '',
                'pengecualian' => collect((array) $v)->map(fn ($r, $id) => ['dosen_id' => (string) $id, 'pu' => (string) ($r['pu'] ?? ''), 'pp' => (string) ($r['pp'] ?? '')])->values()->all(),
                'durasi' => collect((array) $v)->map(fn ($r) => ['batas' => (string) ($r[0] ?? ''), 'skor' => (string) $r[1]])->all(),
                'rubrik' => collect((array) $v)->map(fn ($daftar) => array_values((array) $daftar))->all(),
                'peringkat' => collect((array) $v)->map(fn ($r, $k) => ['kode' => (string) $k, 'label' => (string) $r[0], 'skor' => (string) ($r[1] ?? '')])->values()->all(),
                default => $v,
            };
        }
    }

    /** @return list<array<string, mixed>> */
    protected function semuaIsian(?string $kartu = null): array
    {
        return collect(SkemaPengaturan::kartu($this->halaman))
            ->when($kartu, fn ($c) => $c->where('kunci', $kartu))
            ->flatMap(fn ($k) => array_map([SkemaPengaturan::class, 'isian'], $k['isian']))->values()->all();
    }

    public function simpan(string $kartu, Pengaturan $p): void
    {
        $this->izinkan();
        $isian = $this->semuaIsian($kartu);
        abort_if($isian === [], 404);
        $aturan = [];
        $nama = [];
        foreach ($isian as $i) {
            $k = 'nilai.'.self::aman($i['kunci']);
            $nama[$k] = Str::lower($i['label']);
            $aturan += match ($i['tipe']) {
                'angka' => [$k => ['required', 'integer', 'between:'.($i['min'] ?? 0).','.($i['max'] ?? 100000)]],
                'desimal' => [$k => ['required', 'numeric', 'between:'.($i['min'] ?? 0).','.($i['max'] ?? 100000)]],
                'ya_tidak' => [$k => ['boolean']],
                'pilihan' => [$k => ['nullable', Rule::in(array_map('strval', array_keys(SkemaPengaturan::opsi($i))))]],
                'daftar' => [$k => ['required', 'string', 'max:5000']],
                'tanggal' => [$k => ['nullable', 'date_format:Y-m-d']],
                'waktu' => [$k => ['nullable', 'date']],
                'teks', 'teks_panjang' => [$k => ['nullable', 'string', 'max:'.($i['max'] ?? 1000)]],
                'pengecualian' => [$k => ['array'], "$k.*.dosen_id" => ['required', 'distinct', 'exists:dosen,id'], "$k.*.pu" => ['nullable', 'integer', 'between:0,500'], "$k.*.pp" => ['nullable', 'integer', 'between:0,500']],
                'durasi' => [$k => ['required', 'array', 'min:1'], "$k.*.batas" => ['nullable', 'numeric', 'between:0,120'], "$k.*.skor" => ['required', 'integer', 'between:0,100']],
                'bobot_akhir' => ["$k.*.*" => ['required', 'integer', 'between:0,100']],
                'rubrik' => ["$k.*" => ['required', 'array', 'min:1'], "$k.*.*.nama" => ['required', 'string', 'max:200'], "$k.*.*.bobot" => ['required', 'integer', 'between:1,100']],
                'peringkat' => [$k => ['required', 'array', 'min:1'], "$k.*.label" => ['required', 'string', 'max:120'], "$k.*.skor" => ['nullable', 'integer', 'between:0,100']],
                default => [],
            };
        }
        $this->validate($aturan, ['nilai.kemiripan__merah.gte' => 'Harus sama atau lebih besar dari ambang judul mirip.'], $nama);

        $simpan = [];
        foreach ($isian as $i) {
            $v = $this->nilai[self::aman($i['kunci'])] ?? null;
            $simpan[$i['kunci']] = $this->bentuk($i, $v);
        }
        $this->cekSilang($simpan);
        $p->set($simpan);
        $this->muat($p);
        session()->flash('status', 'Pengaturan disimpan.');
    }

    /** Ubah isian form ke bentuk yang disimpan. */
    protected function bentuk(array $i, mixed $v): mixed
    {
        return match ($i['tipe']) {
            'angka' => (int) $v,
            'desimal' => (float) $v,
            'ya_tidak' => (bool) $v,
            'daftar' => collect(preg_split('/\R/', (string) $v))->map(fn ($r) => trim($r))->filter()->unique()->values()->all(),
            'tanggal', 'pilihan', 'teks', 'teks_panjang' => $v === '' ? null : $v,
            'waktu' => $v ? Carbon::parse($v)->format('Y-m-d H:i:s') : null,
            'pengecualian' => collect((array) $v)->mapWithKeys(fn ($r) => [(string) $r['dosen_id'] => [
                'pu' => $r['pu'] === '' || $r['pu'] === null ? null : (int) $r['pu'],
                'pp' => $r['pp'] === '' || $r['pp'] === null ? null : (int) $r['pp'],
            ]])->all(),
            'durasi' => collect((array) $v)->map(fn ($r) => [$r['batas'] === '' || $r['batas'] === null ? null : ((float) $r['batas'] == (int) $r['batas'] ? (int) $r['batas'] : (float) $r['batas']), (int) $r['skor']])
                ->sortBy(fn ($r) => $r[0] ?? PHP_INT_MAX)->values()->all(),
            'bobot_akhir' => collect((array) $v)->map(fn ($b) => array_map('intval', (array) $b))->all(),
            'rubrik' => collect((array) $v)->map(fn ($daftar, $jenis) => collect($daftar)->map(fn ($r) => [
                'kode' => filled($r['kode'] ?? null) ? $r['kode'] : ($jenis === 'artikel' ? 'a_' : '').Str::slug(Str::limit($r['nama'], 30, ''), '_'),
                'nama' => trim($r['nama']), 'bobot' => (int) $r['bobot'],
            ])->values()->all())->all(),
            'peringkat' => collect((array) $v)->mapWithKeys(fn ($r) => [
                (filled($r['kode']) ? $r['kode'] : Str::slug($r['label'], '_')) => [trim($r['label']), $r['skor'] === '' || $r['skor'] === null ? null : (int) $r['skor']],
            ])->all(),
            default => $v,
        };
    }

    /** Validasi yang melibatkan lebih dari satu isian. */
    protected function cekSilang(array $s): void
    {
        $galat = [];
        if (isset($s['kemiripan.ambang'], $s['kemiripan.merah']) && $s['kemiripan.merah'] < $s['kemiripan.ambang']) {
            $galat['nilai.kemiripan__merah'] = 'Harus sama atau lebih besar dari ambang judul mirip.';
        }
        if (isset($s['kuota.mode']) && $s['kuota.mode'] === 'persen' && ($s['kuota.pu'] > 100 || $s['kuota.pp'] > 100)) {
            $galat['nilai.kuota__pu'] = 'Mode persen: isi 0–100.';
        }
        foreach ($s['nilai_akhir.bobot'] ?? [] as $jalur => $b) {
            if (array_sum($b) !== 100) {
                $galat['nilai.nilai_akhir__bobot'] = 'Bobot jalur '.$jalur.' berjumlah '.array_sum($b).'%, harus 100%.';
            }
        }
        if (isset($s['nilai_akhir.durasi']) && last($s['nilai_akhir.durasi'])[0] !== null) {
            $galat['nilai.nilai_akhir__durasi'] = 'Baris terakhir harus tanpa batas bulan (untuk durasi selebihnya).';
        }
        foreach ($s['rubrik'] ?? [] as $jenis => $daftar) {
            $kode = array_column($daftar, 'kode');
            if (count($kode) !== count(array_unique($kode))) {
                $galat['nilai.rubrik'] = 'Ada kriteria rubrik '.$jenis.' yang namanya sama.';
            }
        }
        foreach ($s['jadwal.slot'] ?? [] as $jam) {
            if (! preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $jam)) {
                $galat['nilai.jadwal__slot'] = "Jam \"$jam\" tidak valid, tulis seperti 08:00.";
            }
        }
        if ($galat) {
            throw ValidationException::withMessages($galat);
        }
    }

    public function kembalikan(string $kartu, Pengaturan $p): void
    {
        $this->izinkan();
        $kunci = array_column($this->semuaIsian($kartu), 'kunci');
        abort_if($kunci === [], 404);
        $p->kembalikan($kunci);
        $this->resetValidation();
        $this->muat($p);
        session()->flash('status', 'Dikembalikan ke pengaturan bawaan.');
    }

    // ---- Isian khusus: tambah/hapus baris

    public function tambahBaris(string $kunci, ?string $sub = null): void
    {
        $k = self::aman($kunci);
        $baru = match ($kunci) {
            'kuota.pengecualian' => ['dosen_id' => $this->tambahDosen, 'pu' => '', 'pp' => ''],
            'nilai_akhir.durasi' => ['batas' => '', 'skor' => ''],
            'rubrik' => ['kode' => '', 'nama' => '', 'bobot' => 10],
            'publikasi.peringkat' => ['kode' => '', 'label' => '', 'skor' => ''],
            default => abort(404),
        };
        if ($kunci === 'kuota.pengecualian') {
            if (! $this->tambahDosen || collect($this->nilai[$k] ?? [])->contains('dosen_id', $this->tambahDosen)) {
                return;
            }
            $this->tambahDosen = '';
        }
        if ($sub !== null) {
            $this->nilai[$k][$sub][] = $baru;
        } else {
            $this->nilai[$k][] = $baru;
        }
    }

    public function hapusBaris(string $kunci, int $i, ?string $sub = null): void
    {
        $k = self::aman($kunci);
        if ($sub !== null) {
            unset($this->nilai[$k][$sub][$i]);
            $this->nilai[$k][$sub] = array_values($this->nilai[$k][$sub]);
        } else {
            unset($this->nilai[$k][$i]);
            $this->nilai[$k] = array_values($this->nilai[$k] ?? []);
        }
    }

    public function render()
    {
        $perluDosen = collect($this->semuaIsian())->contains('tipe', 'pengecualian');

        return view('livewire.pengaturan.aturan', [
            'kartu' => SkemaPengaturan::kartu($this->halaman),
            'dosen' => $perluDosen ? Dosen::query()->aktif()->orderBy('nama')->get()->mapWithKeys(fn ($d) => [$d->id => $d->nama_lengkap.($d->homebase ? '' : ' (luar)')]) : collect(),
        ]);
    }
}
