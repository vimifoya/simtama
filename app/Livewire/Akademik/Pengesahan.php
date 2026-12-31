<?php

namespace App\Livewire\Akademik;

use App\Models\DataAkademik;
use App\Services\LayananAkademik;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Pengesahan data akademik mahasiswa reguler. Dosen PA: mahasiswanya, kapan saja.
 * Koordinator Skripsi, Koordinator Prodi, staf, admin: semua, setelah batas waktu PA lewat (atau mahasiswa tanpa PA).
 */
#[Title('Pengesahan data akademik')]
class Pengesahan extends Component
{
    use WithPagination;

    #[Url]
    public string $status = 'menunggu';

    #[Url]
    public string $cari = '';

    public ?int $betulkanId = null;

    public ?int $tolakId = null;

    public ?int $sks_lulus = null;

    public string $ipk = '';

    public string $ada_de = '0';

    public string $catatan = '';

    public function mount(): void
    {
        $u = auth()->user();
        abort_unless($u->dosen || LayananAkademik::peranCadangan($u), 403);
    }

    public function updating($nama): void
    {
        if (in_array($nama, ['status', 'cari'], true)) {
            $this->resetPage();
        }
    }

    protected function data(int $id): DataAkademik
    {
        return app(LayananAkademik::class)->untuk(auth()->user())->with('mahasiswa')->findOrFail($id);
    }

    public function sahkan(int $id, LayananAkademik $layanan): void
    {
        $layanan->sahkan($this->data($id), auth()->user());
        session()->flash('status', 'Data akademik disahkan.');
    }

    public function betulkan(int $id): void
    {
        $d = $this->data($id);
        $this->resetErrorBag();
        $this->tolakId = null;
        $this->betulkanId = $d->id;
        $this->sks_lulus = $d->sks_lulus;
        $this->ipk = number_format((float) $d->ipk, 2);
        $this->ada_de = $d->ada_de ? '1' : '0';
    }

    public function simpanBetulkan(LayananAkademik $layanan): void
    {
        $this->ipk = str_replace(',', '.', $this->ipk);
        $v = $this->validate([
            'sks_lulus' => ['required', 'integer', 'between:0,200'],
            'ipk' => ['required', 'numeric', 'between:0,4'],
            'ada_de' => ['required', 'in:0,1'],
        ], [], ['sks_lulus' => 'SKS lulus', 'ipk' => 'IPK']);
        $layanan->sahkan($this->data($this->betulkanId), auth()->user(), $v);
        $this->betulkanId = null;
        session()->flash('status', 'Data akademik dibetulkan dan disahkan.');
    }

    public function tolak(int $id): void
    {
        $this->resetErrorBag();
        $this->betulkanId = null;
        $this->tolakId = $id;
        $this->catatan = '';
    }

    public function kirimTolak(LayananAkademik $layanan): void
    {
        $this->validate(['catatan' => ['required', 'string', 'min:5', 'max:1000']], [], ['catatan' => 'catatan']);
        $layanan->tolak($this->data($this->tolakId), auth()->user(), $this->catatan);
        $this->tolakId = null;
        session()->flash('status', 'Data akademik dikembalikan ke mahasiswa.');
    }

    public function render(LayananAkademik $layanan)
    {
        $u = auth()->user();
        $q = $layanan->untuk($u)->with(['mahasiswa.dosenPa', 'transkrip', 'pemutus'])
            ->when($this->status !== 'semua', fn ($w) => $w->where('status', $this->status), fn ($w) => $w->where('status', '!=', 'diganti'))
            ->when($this->cari !== '', fn ($w) => $w->whereHas('mahasiswa', fn ($m) => $m->where('nama', 'like', "%{$this->cari}%")->orWhere('nim', 'like', "%{$this->cari}%")))
            ->orderByRaw("case when status = 'menunggu' then 0 else 1 end")->latest('id');

        return view('livewire.akademik.pengesahan', [
            'daftar' => $q->paginate(20),
            'layanan' => $layanan,
            'cadangan' => (bool) LayananAkademik::peranCadangan($u),
        ]);
    }
}
