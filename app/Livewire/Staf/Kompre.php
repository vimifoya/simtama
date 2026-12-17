<?php

namespace App\Livewire\Staf;

use App\Enums\StatusKompre;
use App\Models\Dosen;
use App\Models\KomprePendaftaran;
use App\Models\Mahasiswa;
use App\Models\Periode;
use App\Services\LayananKompre;
use Carbon\CarbonImmutable;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/** Staf prodi: verifikasi berkas, penguji & jadwal, nilai Kompre, catat data lama. */
#[Title('Kelola Kompre')]
class Kompre extends Component
{
    #[Url]
    public ?int $periode = null;

    #[Url]
    public string $status = '';

    #[Url(as: 'q')]
    public string $cari = '';

    /** Panel aktif: [aksi, id] — aksi: periksa|atur|nilai */
    public ?string $aksi = null;

    public ?int $pilihId = null;

    public string $catatan = '';

    public ?int $pengujiId = null;

    public string $jadwal = '';

    public string $ruang = '';

    public $k1 = '';

    public $k2 = '';

    // Data lama
    public bool $formLama = false;

    public string $lamaNim = '';

    public string $lamaBulan = '';

    public string $lamaKbk = '';

    public $lamaNilai = '';

    public function mount(): void
    {
        $this->periode ??= Periode::kompreBerikutnya()?->id;
    }

    public function pilih(string $aksi, int $id): void
    {
        $k = KomprePendaftaran::query()->findOrFail($id);
        $this->resetValidation();
        $this->aksi = $aksi;
        $this->pilihId = $id;
        $this->catatan = '';
        $this->pengujiId = $k->penguji_id;
        $this->jadwal = $k->jadwal?->format('Y-m-d\TH:i') ?? '';
        $this->ruang = (string) $k->ruang;
        $this->k1 = $k->nilai_klaster1 ?? '';
        $this->k2 = $k->nilai_klaster2 ?? '';
    }

    public function tutup(): void
    {
        $this->reset('aksi', 'pilihId');
    }

    protected function terpilih(): KomprePendaftaran
    {
        return KomprePendaftaran::query()->with('mahasiswa')->findOrFail($this->pilihId);
    }

    public function valid(LayananKompre $layanan): void
    {
        $layanan->verifikasi($this->terpilih(), auth()->user());
        $this->tutup();
        session()->flash('status', 'Berkas valid. Mahasiswa ditetapkan sebagai peserta.');
    }

    public function perbaikan(LayananKompre $layanan): void
    {
        $this->validate(['catatan' => ['required', 'string', 'max:500']]);
        $layanan->kembalikan($this->terpilih(), $this->catatan, 'Staf Prodi');
        $this->tutup();
        session()->flash('status', 'Pendaftaran dikembalikan untuk diperbaiki.');
    }

    /** Daftar ruang dari pengaturan, ditambah ruang yang sudah tersimpan (bila sudah tidak ada di daftar). */
    private function ruangPilihan(): array
    {
        $daftar = array_values(array_filter((array) pengaturan('ujian.ruang', [])));
        $lama = $this->pilihId ? KomprePendaftaran::query()->whereKey($this->pilihId)->value('ruang') : null;

        return $lama && ! in_array($lama, $daftar, true) ? [...$daftar, $lama] : $daftar;
    }

    public function simpanAtur(LayananKompre $layanan): void
    {
        $this->validate([
            'pengujiId' => ['nullable', Rule::exists('dosen', 'id')->where('aktif', true)],
            'jadwal' => ['nullable', 'date'],
            'ruang' => ['nullable', 'string', Rule::in($this->ruangPilihan())],
        ], [], ['pengujiId' => 'penguji']);
        $layanan->atur($this->terpilih(), $this->pengujiId ? Dosen::find($this->pengujiId) : null, $this->jadwal ? CarbonImmutable::parse($this->jadwal) : null, $this->ruang ?: null);
        $this->tutup();
        session()->flash('status', 'Penguji dan jadwal disimpan.');
    }

    public function simpanNilai(LayananKompre $layanan): void
    {
        $this->validate(['k1' => ['required', 'numeric', 'between:0,100'], 'k2' => ['required', 'numeric', 'between:0,100']], [], ['k1' => 'nilai Klaster 1', 'k2' => 'nilai Klaster 2']);
        $layanan->nilai($this->terpilih(), (float) $this->k1, (float) $this->k2, auth()->user());
        $this->tutup();
        session()->flash('status', 'Nilai disimpan.');
    }

    public function catatLama(LayananKompre $layanan): void
    {
        $this->validate([
            'lamaNim' => ['required', Rule::exists('mahasiswa', 'nim')],
            'lamaBulan' => ['required', 'date_format:Y-m'],
            'lamaKbk' => ['required', Rule::in(pengaturan('kbk.daftar'))],
            'lamaNilai' => ['nullable', 'numeric', 'between:0,100'],
        ], [], ['lamaNim' => 'NIM', 'lamaBulan' => 'bulan', 'lamaKbk' => 'KBK', 'lamaNilai' => 'nilai akhir']);

        $tgl = CarbonImmutable::createFromFormat('Y-m', $this->lamaBulan)->startOfMonth();
        $periode = Periode::untuk('kompre', $tgl->year, $tgl->month);
        if (! $periode) {
            $this->addError('lamaBulan', 'Bulan ini tidak punya hari kerja staf.');

            return;
        }
        $m = Mahasiswa::query()->where('nim', $this->lamaNim)->first();
        $layanan->catatLama($m, $periode, $this->lamaKbk, $this->lamaNilai === '' ? null : (float) $this->lamaNilai, auth()->user());
        $this->reset('formLama', 'lamaNim', 'lamaBulan', 'lamaKbk', 'lamaNilai');
        session()->flash('status', "Kelulusan Kompre {$m->nama} dicatat.");
    }

    public function render()
    {
        $dasar = KomprePendaftaran::query()->when($this->periode, fn ($q) => $q->where('periode_id', $this->periode));
        $hitung = (clone $dasar)->selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status');

        $rows = (clone $dasar)->with(['mahasiswa', 'pa', 'penguji', 'transkrip'])
            ->when($this->status, fn ($q) => $q->where('status', $this->status))
            ->when($this->cari, fn ($q) => $q->whereHas('mahasiswa', fn ($w) => $w->where('nama', 'like', "%{$this->cari}%")->orWhere('nim', 'like', "%{$this->cari}%")))
            ->get()->sortBy(fn ($k) => [array_search($k->status, StatusKompre::cases()), $k->mahasiswa->nim])->values();

        $periodeAktif = $this->periode ? Periode::find($this->periode) : null;

        return view('livewire.staf.kompre', [
            'ruangList' => $this->ruangPilihan(),
            'daftarPeriode' => Periode::query()->where('jenis', 'kompre')->orderByDesc('tahun')->orderByDesc('bulan')->limit(24)->get(),
            'periodeAktif' => $periodeAktif,
            'hitung' => $hitung,
            'rows' => $rows,
            'dosen' => Dosen::query()->aktif()->orderByDesc('homebase')->orderBy('nama')->get(),
            'terpilih' => $this->pilihId ? KomprePendaftaran::with(['mahasiswa', 'transkrip'])->find($this->pilihId) : null,
            'nilaiLulus' => (float) pengaturan('kompre.nilai_lulus'),
        ]);
    }
}
