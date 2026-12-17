<?php

namespace App\Livewire\Koordinator;

use App\Models\Dosen;
use App\Models\Skripsi;
use App\Services\BebanBimbingan;
use App\Services\LayananJudul;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/** Koordinator Skripsi: daftar skripsi aktif, PU/PP, dan ganti pembimbing. */
#[Title('Pembimbing')]
class Pembimbing extends Component
{
    #[Url(as: 'q')]
    public string $cari = '';

    #[Url]
    public ?int $dosen = null;

    public ?int $gantiId = null;

    public string $peran = 'pu';

    public ?int $dosenBaru = null;

    public string $alasan = '';

    public function ganti(int $skripsiId, string $peran): void
    {
        $this->resetValidation();
        $this->gantiId = $skripsiId;
        $this->peran = $peran === 'pp' ? 'pp' : 'pu';
        $this->reset('dosenBaru', 'alasan');
    }

    public function simpan(LayananJudul $layanan): void
    {
        $this->validate(['dosenBaru' => ['required', 'exists:dosen,id'], 'alasan' => ['required', 'string', 'max:255']], [], ['dosenBaru' => 'dosen pengganti']);
        $layanan->gantiPembimbing(Skripsi::query()->aktif()->findOrFail($this->gantiId), $this->peran, Dosen::findOrFail($this->dosenBaru), $this->alasan, auth()->user());
        $this->reset('gantiId', 'dosenBaru', 'alasan');
        session()->flash('status', 'Pembimbing diganti.');
    }

    public function render(BebanBimbingan $beban)
    {
        $rows = Skripsi::query()->aktif()->with(['mahasiswa', 'pembimbingAktif.dosen'])
            ->when($this->cari, fn ($q) => $q->where(fn ($w) => $w->where('judul', 'like', "%{$this->cari}%")
                ->orWhereHas('mahasiswa', fn ($m) => $m->where('nama', 'like', "%{$this->cari}%")->orWhere('nim', 'like', "%{$this->cari}%"))))
            ->when($this->dosen, fn ($q) => $q->whereHas('pembimbingAktif', fn ($p) => $p->where('dosen_id', $this->dosen)))
            ->latest()->limit(300)->get();

        $terpilih = $this->gantiId ? $rows->firstWhere('id', $this->gantiId) ?? Skripsi::with(['mahasiswa', 'pembimbingAktif.dosen'])->find($this->gantiId) : null;

        return view('livewire.koordinator.pembimbing', [
            'rows' => $rows,
            'terpilih' => $terpilih,
            'ringkasan' => $beban->ringkasan(),
            'pilihan' => $terpilih
                ? Dosen::query()->aktif()->orderByDesc('homebase')->orderBy('nama')->get()->map(fn (Dosen $d) => ['id' => $d->id, 'nama' => $d->nama_lengkap, 'homebase' => $d->homebase, 'beban' => $beban->jumlah($d), 'teks' => $beban->teks($d, $this->peran), 'alasan' => $beban->alasanTidakBisa($d, $this->peran)])
                : collect(),
        ]);
    }
}
