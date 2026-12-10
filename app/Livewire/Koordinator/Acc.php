<?php

namespace App\Livewire\Koordinator;

use App\Models\PermohonanAcc;
use App\Models\Persetujuan;
use App\Services\LayananBimbingan;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/** Koordinator Skripsi: ACC proposal setelah PU dan PP menyetujui. */
#[Title('ACC proposal')]
class Acc extends Component
{
    #[Url]
    public string $tab = 'menunggu';

    public ?int $tolakId = null;

    public string $catatan = '';

    public function putuskan(int $id, bool $setuju, LayananBimbingan $layanan): void
    {
        $this->resetErrorBag();
        $ps = Persetujuan::query()->where('peran', 'koord')->findOrFail($id);
        $layanan->putuskanAcc($ps, auth()->user(), $setuju, $setuju ? null : $this->catatan);
        $this->reset('tolakId', 'catatan');
        session()->flash('status', $setuju ? 'Proposal di-ACC. Mahasiswa bisa mendaftar Seminar Proposal.' : 'Permohonan dikembalikan.');
    }

    public function render()
    {
        $dasar = PermohonanAcc::query()->with(['skripsi.mahasiswa', 'skripsi.pembimbingAktif.dosen', 'persetujuan.dosen', 'persetujuan.pemutus', 'berkas'])->where('jenis', 'acc_proposal');
        $siap = fn ($q) => $q->where('status', 'menunggu')->whereDoesntHave('persetujuan', fn ($p) => $p->where('peran', '!=', 'koord')->where('status', '!=', 'setuju'));

        $rows = match ($this->tab) {
            'proses' => (clone $dasar)->where('status', 'menunggu')->whereHas('persetujuan', fn ($p) => $p->where('peran', '!=', 'koord')->where('status', 'menunggu'))->oldest()->get(),
            'selesai' => (clone $dasar)->where('status', '!=', 'menunggu')->latest('selesai_at')->limit(100)->get(),
            default => $siap(clone $dasar)->oldest()->get(),
        };

        return view('livewire.koordinator.acc', [
            'rows' => $rows,
            'jumlahSiap' => $siap(PermohonanAcc::query()->where('jenis', 'acc_proposal'))->count(),
        ]);
    }
}
