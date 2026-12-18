<?php

namespace App\Livewire\Kelola;

use App\Models\Unduhan;
use App\Services\PenyimpananBerkas;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Title('Unduhan')]
class UnduhanIndex extends Component
{
    use WithFileUploads;

    public bool $form = false;

    public ?int $editId = null;

    public string $judul = '';

    public string $keterangan = '';

    public string $kategori = 'template';

    public bool $publik = true;

    public bool $utama = false;

    public int $urutan = 0;

    public $file;

    public function baru(): void
    {
        $this->reset(['editId', 'judul', 'keterangan', 'utama', 'urutan', 'file']);
        $this->kategori = 'template';
        $this->publik = true;
        $this->form = true;
    }

    public function edit(int $id): void
    {
        $u = Unduhan::query()->findOrFail($id);
        $this->editId = $u->id;
        $this->judul = $u->judul;
        $this->keterangan = (string) $u->keterangan;
        $this->kategori = $u->kategori;
        $this->publik = $u->publik;
        $this->utama = $u->utama;
        $this->urutan = $u->urutan;
        $this->file = null;
        $this->form = true;
    }

    public function simpan(PenyimpananBerkas $penyimpanan): void
    {
        $maks = (int) pengaturan('penyimpanan.maks_mb', 20) * 1024;
        $d = $this->validate([
            'judul' => ['required', 'string', 'max:200'],
            'keterangan' => ['nullable', 'string', 'max:255'],
            'kategori' => ['required', Rule::in(array_keys(Unduhan::KATEGORI))],
            'publik' => ['boolean'],
            'utama' => ['boolean'],
            'urutan' => ['integer', 'min:0', 'max:999'],
            'file' => [$this->editId ? 'nullable' : 'required', 'file', 'max:'.$maks, 'mimes:pdf,doc,docx,xls,xlsx,ppt,pptx,zip,odt,ods'],
        ], [], ['file' => 'berkas']);

        DB::transaction(function () use ($d, $penyimpanan) {
            $u = $this->editId ? Unduhan::query()->findOrFail($this->editId) : new Unduhan;
            $lama = $u->berkas;
            if ($this->file) {
                $berkas = $penyimpanan->simpan($this->file, 'publik/unduhan');
                $u->berkas_id = $berkas->id;
            }
            $u->fill(collect($d)->except(['file', 'utama'])->all() + ['keterangan' => $d['keterangan'] ?: null]);
            $u->save();
            if ($this->file && $lama) {
                $penyimpanan->hapus($lama);
            }
            $d['utama'] ? $u->jadikanUtama() : $u->update(['utama' => false]);
        });

        session()->flash('status', 'Berkas unduhan disimpan.');
        $this->form = false;
        $this->reset('file');
    }

    public function jadikanUtama(int $id): void
    {
        Unduhan::query()->findOrFail($id)->jadikanUtama();
    }

    public function hapus(int $id, PenyimpananBerkas $penyimpanan): void
    {
        $u = Unduhan::query()->with('berkas')->findOrFail($id);
        DB::transaction(function () use ($u, $penyimpanan) {
            $berkas = $u->berkas;
            $u->delete();
            $penyimpanan->hapus($berkas);
        });
        session()->flash('status', 'Berkas unduhan dihapus.');
    }

    public function render()
    {
        return view('livewire.kelola.unduhan', [
            'rows' => Unduhan::query()->with('berkas')->orderByDesc('utama')->orderBy('urutan')->orderBy('judul')->get(),
            'maksMb' => (int) pengaturan('penyimpanan.maks_mb', 20),
        ]);
    }
}
