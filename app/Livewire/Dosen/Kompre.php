<?php

namespace App\Livewire\Dosen;

use App\Enums\StatusKompre;
use App\Models\Dosen;
use App\Models\KomprePendaftaran;
use App\Services\LayananKompre;
use Livewire\Attributes\Title;
use Livewire\Component;

/** Dosen: persetujuan Kompre sebagai Dosen PA, dan daftar ujian sebagai penguji KBK. */
#[Title('Kompre')]
class Kompre extends Component
{
    public ?int $kembalikanId = null;

    public string $catatan = '';

    protected function dosen(): Dosen
    {
        return auth()->user()->dosen()->firstOr(fn () => abort(403, 'Akun ini tidak terhubung ke data dosen.'));
    }

    public function mount(): void
    {
        $this->dosen();
    }

    protected function milikSaya(int $id): KomprePendaftaran
    {
        return KomprePendaftaran::query()->where('pa_id', $this->dosen()->id)->findOrFail($id);
    }

    public function setujui(int $id, LayananKompre $layanan): void
    {
        $layanan->setujuiPa($this->milikSaya($id));
        session()->flash('status', 'Pendaftaran Kompre disetujui.');
    }

    public function kembalikan(LayananKompre $layanan): void
    {
        $this->validate(['catatan' => ['required', 'string', 'max:500']], [], ['catatan' => 'catatan']);
        $layanan->kembalikan($this->milikSaya($this->kembalikanId), $this->catatan, 'Dosen PA');
        $this->reset('kembalikanId', 'catatan');
        session()->flash('status', 'Pendaftaran dikembalikan ke mahasiswa.');
    }

    public function render()
    {
        $d = $this->dosen();

        return view('livewire.dosen.kompre', [
            'menunggu' => KomprePendaftaran::query()->with(['mahasiswa', 'periode', 'transkrip'])
                ->where('pa_id', $d->id)->where('status', StatusKompre::Diajukan)->oldest()->get(),
            'pa' => KomprePendaftaran::query()->with(['mahasiswa', 'periode'])
                ->where('pa_id', $d->id)->where('status', '!=', StatusKompre::Diajukan)->latest('updated_at')->limit(15)->get(),
            'menguji' => KomprePendaftaran::query()->with(['mahasiswa', 'periode'])
                ->where('penguji_id', $d->id)->orderByRaw('jadwal is null')->orderByDesc('jadwal')->limit(30)->get(),
        ]);
    }
}
