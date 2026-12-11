<?php

namespace App\Livewire\Staf;

use App\Enums\Izin;
use App\Enums\TahapSkripsi;
use App\Models\BerkasAkhir;
use App\Models\Skripsi;
use App\Services\LayananKelulusan;
use Carbon\CarbonImmutable;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/** Staf prodi: periksa administrasi akhir, lihat rincian nilai akhir, dan sahkan kelulusan. Koordinator Prodi: lihat saja. */
#[Title('Kelulusan')]
class Kelulusan extends Component
{
    #[Url]
    public string $tab = 'periksa';

    public ?int $pilihId = null;

    /** @var array<int, string> berkas_akhir.id => catatan tolak */
    public array $catatan = [];

    public string $tanggal = '';

    protected function bolehUbah(): bool
    {
        return auth()->user()->can(Izin::KelolaKelulusan->value);
    }

    public function pilih(int $id): void
    {
        $this->reset('catatan');
        $this->resetErrorBag();
        $this->pilihId = $this->pilihId === $id ? null : $id;
        $this->tanggal = today()->toDateString();
    }

    protected function terpilih(): Skripsi
    {
        return Skripsi::query()->with(['mahasiswa', 'berkasAkhir.persyaratan', 'berkasAkhir.berkas', 'pembimbingAktif.dosen'])->findOrFail($this->pilihId);
    }

    public function tandai(int $id, string $status, LayananKelulusan $layanan): void
    {
        abort_unless($this->bolehUbah(), 403);
        $b = BerkasAkhir::query()->where('skripsi_id', $this->pilihId)->findOrFail($id);
        $this->resetErrorBag("catatan.$id");
        try {
            $layanan->periksa($b, $status, $this->catatan[$id] ?? null, auth()->user());
        } catch (ValidationException $e) {
            $this->addError("catatan.$id", $e->validator->errors()->first());
        }
    }

    public function validSisa(LayananKelulusan $layanan): void
    {
        abort_unless($this->bolehUbah(), 403);
        foreach (BerkasAkhir::query()->where('skripsi_id', $this->pilihId)->where('status', 'menunggu')->with('skripsi')->get() as $b) {
            $layanan->periksa($b, 'valid', null, auth()->user());
        }
    }

    public function selesai(LayananKelulusan $layanan): void
    {
        abort_unless($this->bolehUbah(), 403);
        $s = $this->terpilih();
        $layanan->selesaiPeriksa($s);
        $valid = $s->fresh()->akhir_status === 'valid';
        session()->flash('status', $valid ? 'Berkas akhir valid. Kelulusan siap disahkan.' : 'Dikembalikan ke mahasiswa untuk diperbaiki.');
        if (! $valid) {
            $this->pilihId = null;
        }
    }

    public function sahkan(LayananKelulusan $layanan): void
    {
        abort_unless($this->bolehUbah(), 403);
        $this->validate(['tanggal' => ['required', 'date', 'before_or_equal:today']], [], ['tanggal' => 'tanggal lulus']);
        $s = $this->terpilih();
        $layanan->sahkan($s, auth()->user(), CarbonImmutable::parse($this->tanggal));
        $this->pilihId = null;
        session()->flash('status', "{$s->mahasiswa->nama} dinyatakan lulus.");
    }

    /** Tampilkan/sembunyikan skripsi lulus di arsip publik. */
    public function arsip(): void
    {
        abort_unless($this->bolehUbah(), 403);
        $s = Skripsi::query()->where('tahap', TahapSkripsi::Lulus)->findOrFail($this->pilihId);
        $s->update(['arsip_publik' => ! $s->arsip_publik]);
        session()->flash('status', $s->arsip_publik ? 'Skripsi tampil di arsip publik.' : 'Skripsi disembunyikan dari arsip publik.');
    }

    public function render(LayananKelulusan $layanan)
    {
        $dasar = Skripsi::query()->with(['mahasiswa', 'pembimbingAktif.dosen'])->where('aktif', true);
        $q = match ($this->tab) {
            'siap' => (clone $dasar)->where('tahap', TahapSkripsi::RevisiAkhir)->where('akhir_status', 'valid')->oldest('akhir_diajukan_at'),
            'belum' => (clone $dasar)->where('tahap', TahapSkripsi::RevisiAkhir)->where(fn ($w) => $w->whereNull('akhir_status')->orWhere('akhir_status', 'perbaikan'))->oldest('updated_at'),
            'lulus' => (clone $dasar)->where('tahap', TahapSkripsi::Lulus)->latest('tgl_lulus')->limit(200),
            default => (clone $dasar)->where('tahap', TahapSkripsi::RevisiAkhir)->where('akhir_status', 'diajukan')->oldest('akhir_diajukan_at'),
        };
        $hitung = fn ($status) => Skripsi::query()->where('aktif', true)->where('tahap', TahapSkripsi::RevisiAkhir)->where('akhir_status', $status)->count();
        $terpilih = $this->pilihId ? $this->terpilih() : null;

        return view('livewire.staf.kelulusan', [
            'rows' => $q->get(),
            'jumlah' => ['periksa' => $hitung('diajukan'), 'siap' => $hitung('valid')],
            'terpilih' => $terpilih,
            'syarat' => $terpilih ? $layanan->syarat($terpilih) : collect(),
            'rincian' => $terpilih ? ($terpilih->rincian_nilai ?? $layanan->rincian($terpilih)) : null,
            'hambatan' => $terpilih && $terpilih->tahap === TahapSkripsi::RevisiAkhir ? $layanan->hambatanSahkan($terpilih) : [],
            'bolehUbah' => $this->bolehUbah(),
        ]);
    }
}
