<?php

namespace App\Livewire\Dosen;

use App\Models\Artikel;
use App\Models\BimbinganLog;
use App\Models\Dosen;
use App\Models\Persetujuan as PersetujuanModel;
use App\Models\Skripsi;
use App\Services\LayananBimbingan;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/** PU/PP: menyetujui log bimbingan, ACC proposal & rekomendasi Semhas/Sidang; riwayat per mahasiswa. */
#[Title('Persetujuan bimbingan')]
class Persetujuan extends Component
{
    #[Url]
    public ?int $skripsi = null;

    /** @var array<int, string> tanggapan per log */
    public array $tanggapan = [];

    public ?int $accId = null;

    public string $catatan = '';

    protected function dosen(): Dosen
    {
        return auth()->user()->dosen()->firstOr(fn () => abort(403, 'Akun ini tidak terhubung ke data dosen.'));
    }

    public function mount(): void
    {
        $this->dosen();
        if ($this->skripsi) {
            abort_unless(Skripsi::with('pembimbingAktif')->findOrFail($this->skripsi)->peranDosen($this->dosen()), 403);
        }
    }

    public function putuskanLog(int $id, bool $setuju, LayananBimbingan $layanan): void
    {
        $log = BimbinganLog::query()->findOrFail($id);
        $layanan->putuskanLog($log, $this->dosen(), $setuju, $this->tanggapan[$id] ?? null);
        unset($this->tanggapan[$id]);
    }

    public function setujuiSemua(LayananBimbingan $layanan): void
    {
        $n = 0;
        foreach (BimbinganLog::query()->where('dosen_id', $this->dosen()->id)->where('status', 'menunggu')->when($this->skripsi, fn ($q) => $q->where('skripsi_id', $this->skripsi))->get() as $log) {
            $layanan->putuskanLog($log, $this->dosen(), true, $this->tanggapan[$log->id] ?? null);
            $n++;
        }
        session()->flash('status', "{$n} log disetujui.");
    }

    public function putuskanAcc(int $id, bool $setuju, LayananBimbingan $layanan): void
    {
        $this->resetErrorBag();
        $ps = PersetujuanModel::query()->with('permohonan.skripsi.mahasiswa')->findOrFail($id);
        $layanan->putuskanAcc($ps, auth()->user(), $setuju, $this->accId === $id ? $this->catatan : null);
        $this->reset('accId', 'catatan');
        session()->flash('status', $setuju ? 'Persetujuan tersimpan.' : 'Permohonan dikembalikan ke mahasiswa.');
    }

    public function render()
    {
        $d = $this->dosen();

        return view('livewire.dosen.persetujuan', [
            'logMenunggu' => BimbinganLog::query()->with(['skripsi.mahasiswa', 'berkas'])->where('dosen_id', $d->id)->where('status', 'menunggu')
                ->when($this->skripsi, fn ($q) => $q->where('skripsi_id', $this->skripsi))->orderBy('tanggal')->get(),
            'accMenunggu' => PersetujuanModel::query()->with(['permohonan.skripsi.mahasiswa', 'permohonan.berkas', 'permohonan.persetujuan.dosen'])
                ->where('dosen_id', $d->id)->where('status', 'menunggu')->whereHas('permohonan', fn ($q) => $q->where('status', 'menunggu'))
                ->when($this->skripsi, fn ($q) => $q->whereHas('permohonan', fn ($p) => $p->where('skripsi_id', $this->skripsi)))->get(),
            'artikel' => $this->skripsi ? Artikel::query()->where('skripsi_id', $this->skripsi)->with(['riwayat', 'loa', 'naskah'])->latest('id')->get() : collect(),
            'detail' => $this->skripsi ? Skripsi::with(['mahasiswa', 'pembimbingAktif.dosen', 'log' => fn ($q) => $q->with('dosen')->orderByDesc('tanggal')])->find($this->skripsi) : null,
        ]);
    }
}
