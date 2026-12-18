<?php

namespace App\Livewire\Kelola;

use App\Models\Pengumuman;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Title('Pengumuman')]
class PengumumanIndex extends Component
{
    use WithPagination;

    public bool $form = false;

    public ?int $editId = null;

    public string $judul = '';

    public string $kategori = 'umum';

    public string $isi = '';

    public bool $disematkan = false;

    public string $status = 'terbit';

    public ?string $terbit_pada = null;

    public ?string $tampil_sampai = null;

    public function baru(): void
    {
        $this->reset(['editId', 'judul', 'isi', 'disematkan', 'tampil_sampai']);
        $this->kategori = 'umum';
        $this->status = 'terbit';
        $this->terbit_pada = now()->format('Y-m-d\TH:i');
        $this->form = true;
    }

    public function edit(int $id): void
    {
        $p = Pengumuman::query()->findOrFail($id);
        $this->editId = $p->id;
        $this->judul = $p->judul;
        $this->kategori = $p->kategori;
        $this->isi = $p->isi;
        $this->disematkan = $p->disematkan;
        $this->status = $p->status;
        $this->terbit_pada = $p->terbit_pada?->format('Y-m-d\TH:i');
        $this->tampil_sampai = $p->tampil_sampai?->toDateString();
        $this->form = true;
    }

    public function simpan(): void
    {
        $d = $this->validate([
            'judul' => ['required', 'string', 'max:200'],
            'kategori' => ['required', Rule::in(array_keys(Pengumuman::KATEGORI))],
            'isi' => ['required', 'string', 'max:20000'],
            'disematkan' => ['boolean'],
            'status' => ['required', Rule::in(['draf', 'terbit'])],
            'terbit_pada' => ['nullable', 'date'],
            'tampil_sampai' => ['nullable', 'date'],
        ]);
        $d['terbit_pada'] = $d['terbit_pada'] ?: ($d['status'] === 'terbit' ? now() : null);
        $d['tampil_sampai'] = $d['tampil_sampai'] ?: null;

        if ($this->editId) {
            Pengumuman::query()->findOrFail($this->editId)->update($d);
        } else {
            $slug = Str::slug(Str::limit($d['judul'], 80, ''));
            $d['slug'] = Pengumuman::query()->where('slug', $slug)->exists() ? $slug.'-'.Str::lower(Str::random(5)) : $slug;
            $d['dibuat_oleh'] = auth()->id();
            Pengumuman::query()->create($d);
        }

        session()->flash('status', 'Pengumuman disimpan.');
        $this->form = false;
    }

    public function sematkan(int $id): void
    {
        $p = Pengumuman::query()->findOrFail($id);
        $p->update(['disematkan' => ! $p->disematkan]);
    }

    public function hapus(int $id): void
    {
        Pengumuman::query()->findOrFail($id)->delete();
        session()->flash('status', 'Pengumuman dihapus.');
    }

    public function render()
    {
        return view('livewire.kelola.pengumuman', [
            'rows' => Pengumuman::query()->with('pembuat:id,name')->orderByDesc('disematkan')->orderByDesc('terbit_pada')->orderByDesc('id')->paginate(20),
        ]);
    }
}
