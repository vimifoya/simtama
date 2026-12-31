<?php

namespace App\Livewire\Staf;

use App\Enums\StatusUjian;
use App\Models\Periode;
use App\Models\Ujian as UjianModel;
use App\Models\UjianBerkas;
use App\Services\LayananUjian;
use Carbon\CarbonImmutable;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/** Staf prodi: verifikasi berkas pendaftar seminar & menyusun jadwal per periode. */
#[Title('Seminar & sidang')]
class Ujian extends Component
{
    #[Url]
    public ?int $periode = null;

    #[Url]
    public string $status = '';

    #[Url(as: 'q')]
    public string $cari = '';

    public ?string $aksi = null; // periksa | jadwal

    public ?int $pilihId = null;

    /** @var array<int, string> ujian_berkas.id => catatan tolak */
    public array $catatan = [];

    public string $jadwal = '';

    public string $ruang = '';

    public string $tautan = '';

    public bool $abaikan = false;

    public function mount(): void
    {
        $this->periode ??= Periode::ujianBerikutnya()?->id;
    }

    public function pilih(string $aksi, int $id): void
    {
        $u = UjianModel::query()->findOrFail($id);
        $this->resetValidation();
        $this->aksi = $aksi;
        $this->pilihId = $id;
        $this->catatan = $u->berkas()->pluck('catatan', 'id')->map(fn ($c) => (string) $c)->all();
        $this->jadwal = $u->jadwal_mulai?->format('Y-m-d\TH:i') ?? '';
        $this->ruang = (string) ($u->ruang ?? (pengaturan('ujian.ruang')[0] ?? ''));
        $this->tautan = (string) $u->tautan_daring;
        $this->abaikan = false;
    }

    public function tutup(): void
    {
        $this->reset('aksi', 'pilihId', 'catatan', 'abaikan');
    }

    protected function terpilih(): UjianModel
    {
        return UjianModel::query()->with(['skripsi.mahasiswa', 'dosen.dosen', 'berkas.persyaratan', 'berkas.berkas', 'periode'])->findOrFail($this->pilihId);
    }

    public function tandai(int $berkasId, string $status, LayananUjian $layanan): void
    {
        $b = UjianBerkas::query()->where('ujian_id', $this->pilihId)->findOrFail($berkasId);
        $this->resetErrorBag("catatan.$berkasId");
        try {
            $layanan->periksaBerkas($b, $status, $this->catatan[$berkasId] ?? null, auth()->user());
        } catch (ValidationException $e) {
            $this->addError("catatan.$berkasId", $e->validator->errors()->first());
        }
    }

    public function validSisa(LayananUjian $layanan): void
    {
        foreach (UjianBerkas::query()->where('ujian_id', $this->pilihId)->where('status', 'menunggu')->with('ujian')->get() as $b) {
            $layanan->periksaBerkas($b, 'valid', null, auth()->user());
        }
    }

    public function selesai(LayananUjian $layanan): void
    {
        $u = $this->terpilih();
        $layanan->selesaiVerifikasi($u, auth()->user());
        $status = $u->fresh()->status;
        $this->tutup();
        session()->flash('status', $status === StatusUjian::Perbaikan ? 'Dikembalikan ke mahasiswa untuk diperbaiki.' : 'Berkas valid. '.($status === StatusUjian::Terverifikasi ? 'Menunggu penetapan penguji.' : 'Siap dijadwalkan.'));
    }

    /** Daftar ruang dari pengaturan, ditambah ruang yang sudah tersimpan pada ujian ini (bila sudah tidak ada di daftar). */
    private function ruangPilihan(): array
    {
        $daftar = array_values(array_filter((array) pengaturan('ujian.ruang', [])));
        $lama = $this->pilihId ? UjianModel::query()->whereKey($this->pilihId)->value('ruang') : null;

        return $lama && ! in_array($lama, $daftar, true) ? [...$daftar, $lama] : $daftar;
    }

    public function simpanJadwal(LayananUjian $layanan): void
    {
        $this->validate([
            'jadwal' => ['required', 'date'],
            'ruang' => ['required', 'string', Rule::in($this->ruangPilihan())],
            'tautan' => ['nullable', 'url', 'max:255'],
        ], [], ['jadwal' => 'waktu', 'tautan' => 'tautan daring']);
        $layanan->jadwalkan($this->terpilih(), CarbonImmutable::parse($this->jadwal), $this->ruang, $this->tautan, $this->abaikan);
        $this->tutup();
        session()->flash('status', 'Jadwal disimpan dan dikirim ke mahasiswa serta keempat dosen.');
    }

    public function render(LayananUjian $layanan)
    {
        $dasar = UjianModel::query()->when($this->periode, fn ($q) => $q->where('periode_id', $this->periode));
        $hitung = (clone $dasar)->selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status');

        $rows = (clone $dasar)->with(['skripsi.mahasiswa', 'dosen.dosen', 'berkas'])
            ->when($this->status, fn ($q) => $q->where('status', $this->status))
            ->when($this->cari, fn ($q) => $q->whereHas('skripsi.mahasiswa', fn ($w) => $w->where('nama', 'like', "%{$this->cari}%")->orWhere('nim', 'like', "%{$this->cari}%")))
            ->get()->sortBy(fn ($u) => [array_search($u->status, StatusUjian::cases()), $u->jadwal_mulai?->timestamp ?? 0, $u->skripsi->mahasiswa->nim])->values();

        $terpilih = $this->pilihId ? $this->terpilih() : null;
        $cek = null;
        if ($terpilih && $this->aksi === 'jadwal' && $this->jadwal) {
            try {
                $cek = $layanan->cekJadwal($terpilih, CarbonImmutable::parse($this->jadwal), $this->ruang ?: null);
            } catch (\Throwable) {
                $cek = null;
            }
        }

        return view('livewire.staf.ujian', [
            'daftarPeriode' => Periode::query()->where('jenis', 'ujian')->orderByDesc('tahun')->orderByDesc('bulan')->limit(24)->get(),
            'periodeAktif' => $this->periode ? Periode::find($this->periode) : null,
            'hitung' => $hitung,
            'rows' => $rows,
            'terpilih' => $terpilih,
            'cek' => $cek,
            'ruangList' => $this->ruangPilihan(),
            'durasi' => $layanan->durasi(),
            'batasNaskah' => $terpilih?->jadwal_mulai ? $layanan->batasNaskah($terpilih) : null,
        ]);
    }
}
