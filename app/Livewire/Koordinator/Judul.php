<?php

namespace App\Livewire\Koordinator;

use App\Enums\StatusJudul;
use App\Models\Dosen;
use App\Models\PengajuanJudul;
use App\Services\BebanBimbingan;
use App\Services\KemiripanJudul;
use App\Services\LayananJudul;
use App\Services\RekomendasiDosen;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/** Koordinator Skripsi: memeriksa judul dan menetapkan PU/PP. */
#[Title('Pengajuan judul')]
class Judul extends Component
{
    #[Url]
    public string $status = 'diajukan';

    #[Url(as: 'q')]
    public string $cari = '';

    public ?int $pilihId = null;

    public ?int $pu = null;

    public ?int $pp = null;

    public string $catatan = '';

    public function pilih(int $id): void
    {
        $p = PengajuanJudul::query()->findOrFail($id);
        $this->resetValidation();
        $this->pilihId = $p->id;
        $this->pu = $p->usul_pu_id;
        $this->pp = $p->usul_pp_id;
        $this->catatan = '';
    }

    /** Pakai dosen yang disarankan. */
    public function pakaiSaran(string $prop, int $id): void
    {
        abort_unless(in_array($prop, ['pu', 'pp'], true), 422);
        $this->{$prop} = $id;
        $lain = $prop === 'pu' ? 'pp' : 'pu';
        if ($this->{$lain} === $id) {
            $this->{$lain} = null;
        }
    }

    public function tutup(): void
    {
        $this->reset('pilihId', 'pu', 'pp', 'catatan');
    }

    protected function terpilih(): PengajuanJudul
    {
        return PengajuanJudul::query()->with('mahasiswa')->findOrFail($this->pilihId);
    }

    public function setujui(LayananJudul $layanan): void
    {
        $this->validate(['pu' => ['required', 'exists:dosen,id'], 'pp' => ['required', 'exists:dosen,id', 'different:pu']],
            ['pp.different' => 'PU dan PP harus dosen yang berbeda.'], ['pu' => 'PU', 'pp' => 'PP']);
        $layanan->setujui($this->terpilih(), Dosen::findOrFail($this->pu), Dosen::findOrFail($this->pp), auth()->user(), $this->catatan ?: null);
        $this->tutup();
        session()->flash('status', 'Judul disetujui, PU dan PP ditetapkan.');
    }

    public function putuskan(string $hasil, LayananJudul $layanan): void
    {
        $this->validate(['catatan' => ['required', 'string', 'max:1000']], ['catatan.required' => 'Tulis catatan untuk mahasiswa.']);
        $layanan->putuskan($this->terpilih(), StatusJudul::from($hasil), $this->catatan, auth()->user());
        $this->tutup();
        session()->flash('status', $hasil === 'revisi' ? 'Judul dikembalikan untuk direvisi.' : 'Judul ditolak.');
    }

    public function render(BebanBimbingan $beban)
    {
        $dasar = PengajuanJudul::query()->when($this->cari, fn ($q) => $q->where(fn ($w) => $w->where('judul', 'like', "%{$this->cari}%")
            ->orWhereHas('mahasiswa', fn ($m) => $m->where('nama', 'like', "%{$this->cari}%")->orWhere('nim', 'like', "%{$this->cari}%"))));

        $terpilih = $this->pilihId ? PengajuanJudul::with(['mahasiswa.dosenPa', 'mahasiswa.kompre' => fn ($q) => $q->where('status', 'lulus'), 'usulPu', 'usulPp', 'proposal'])->find($this->pilihId) : null;

        $dosen = $terpilih?->status === StatusJudul::Diajukan
            ? Dosen::query()->aktif()->orderByDesc('homebase')->orderBy('nama')->get()->map(fn (Dosen $d) => [
                'id' => $d->id, 'nama' => $d->nama_lengkap, 'kbk' => $d->kbk, 'homebase' => $d->homebase, 'jabatan' => $d->jabatan_label,
                'beban' => $beban->jumlah($d), 'pu' => $beban->alasanTidakBisa($d, 'pu'), 'pp' => $beban->alasanTidakBisa($d, 'pp'),
            ])
            : collect();

        return view('livewire.koordinator.judul', [
            'hitung' => PengajuanJudul::query()->selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status'),
            'rows' => (clone $dasar)->with(['mahasiswa', 'usulPu', 'usulPp', 'skripsi.pembimbingAktif.dosen'])
                ->when($this->status, fn ($q) => $q->where('status', $this->status))
                ->orderByRaw("case when status = 'diajukan' then 0 else 1 end")->oldest()->limit(200)->get(),
            'terpilih' => $terpilih,
            'saran' => $terpilih?->status === StatusJudul::Diajukan ? [
                'pu' => app(RekomendasiDosen::class)->pembimbing($terpilih->judul, $terpilih->kbk, 'pu'),
                'pp' => app(RekomendasiDosen::class)->pembimbing($terpilih->judul, $terpilih->kbk, 'pp'),
            ] : null,
            'mirip' => $terpilih ? app(KemiripanJudul::class)->cari($terpilih->judul, ['mahasiswa_id' => $terpilih->mahasiswa_id, 'pengajuan_id' => $terpilih->id]) : collect(),
            'dosen' => $dosen,
            'kuota' => $beban->kuota(),
        ]);
    }
}
