<?php

namespace App\Livewire\Staf;

use App\Enums\Izin;
use App\Models\Mahasiswa;
use App\Models\MkPilihan as Mk;
use App\Models\PengecualianKbk;
use App\Services\SyaratKbk;
use App\Support\BacaCsv;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;

/** MK pilihan per KBK (syarat memilih KBK) + pengecualian KBK oleh Koordinator Skripsi. */
#[Title('MK pilihan & KBK')]
class MkPilihan extends Component
{
    use WithFileUploads;

    #[Url]
    public string $tab = 'mk';

    #[Url(as: 'q')]
    public string $cari = '';

    public ?int $editId = null;

    public bool $form = false;

    public string $kode = '';

    public string $nama = '';

    public int $sks = 3;

    public array $kbk = [];

    public bool $aktif = true;

    public $csv;

    public ?array $hasilImpor = null;

    // Pengecualian
    public string $cariMhs = '';

    public ?int $mhsId = null;

    public string $kbkKecuali = '';

    public string $alasan = '';

    public function mount(): void
    {
        abort_unless($this->bolehMk() || $this->bolehKecuali(), 403);
        if (! $this->bolehMk()) {
            $this->tab = 'pengecualian';
        }
    }

    protected function bolehMk(): bool
    {
        $u = auth()->user();

        return $u->can(Izin::KelolaMaster->value) || $u->can(Izin::PutuskanJudul->value);
    }

    protected function bolehKecuali(): bool
    {
        return auth()->user()->can(Izin::PutuskanJudul->value);
    }

    public function baru(): void
    {
        abort_unless($this->bolehMk(), 403);
        $this->reset('editId', 'kode', 'nama', 'kbk');
        $this->sks = 3;
        $this->aktif = true;
        $this->resetErrorBag();
        $this->form = true;
    }

    public function ubah(int $id): void
    {
        abort_unless($this->bolehMk(), 403);
        $mk = Mk::query()->findOrFail($id);
        $this->editId = $mk->id;
        $this->kode = $mk->kode;
        $this->nama = $mk->nama;
        $this->sks = $mk->sks;
        $this->kbk = array_values((array) $mk->kbk);
        $this->aktif = $mk->aktif;
        $this->resetErrorBag();
        $this->form = true;
    }

    public function simpan(): void
    {
        abort_unless($this->bolehMk(), 403);
        $this->kode = strtoupper(trim($this->kode));
        $d = $this->validate([
            'kode' => ['required', 'string', 'max:20', Rule::unique('mk_pilihan', 'kode')->ignore($this->editId)],
            'nama' => ['required', 'string', 'max:150'],
            'sks' => ['required', 'integer', 'between:1,6'],
            'kbk' => ['required', 'array', 'min:1'],
            'kbk.*' => [Rule::in((array) pengaturan('kbk.daftar'))],
            'aktif' => ['boolean'],
        ], [], ['kode' => 'kode MK', 'nama' => 'nama MK', 'kbk' => 'KBK']);
        $d['kbk'] = array_values($d['kbk']);
        Mk::query()->updateOrCreate(['id' => $this->editId], $d);
        $this->form = false;
        session()->flash('status', 'MK pilihan disimpan.');
    }

    public function hapus(int $id): void
    {
        abort_unless($this->bolehMk(), 403);
        Mk::query()->whereKey($id)->first()?->delete();
    }

    public function impor(): void
    {
        abort_unless($this->bolehMk(), 403);
        $this->validate(['csv' => ['required', 'file', 'mimes:csv,txt', 'max:2048']], [], ['csv' => 'berkas CSV']);
        $daftarKbk = (array) pengaturan('kbk.daftar');
        $hasil = ['dibuat' => 0, 'diperbarui' => 0, 'galat' => []];
        foreach (BacaCsv::baca($this->csv->getRealPath()) as $i => $r) {
            $baris = 'Baris '.($i + 2).': ';
            $kode = strtoupper(trim($r['kode'] ?? ''));
            $nama = trim($r['nama'] ?? '');
            if ($kode === '' || $nama === '') {
                $hasil['galat'][] = $baris.'kode dan nama wajib.';

                continue;
            }
            $kbk = [];
            foreach (array_filter(array_map('trim', explode('|', $r['kbk'] ?? ''))) as $k) {
                $cocok = collect($daftarKbk)->first(fn ($x) => strcasecmp($x, $k) === 0);
                $cocok ? $kbk[] = $cocok : $hasil['galat'][] = $baris."KBK \"$k\" tidak ada di daftar KBK.";
            }
            if (! $kbk) {
                $hasil['galat'][] = $baris.'KBK kosong.';

                continue;
            }
            $sks = (int) ($r['sks'] ?? 3);
            $ada = Mk::query()->where('kode', $kode)->first();
            $data = ['nama' => $nama, 'sks' => $sks >= 1 && $sks <= 6 ? $sks : 3, 'kbk' => array_values(array_unique($kbk)), 'aktif' => true];
            $ada ? $ada->update($data) : Mk::query()->create(['kode' => $kode] + $data);
            $hasil[$ada ? 'diperbarui' : 'dibuat']++;
        }
        $this->hasilImpor = $hasil;
        $this->reset('csv');
    }

    public function pilihMhs(int $id): void
    {
        $this->mhsId = $id;
        $this->cariMhs = '';
    }

    public function beriPengecualian(SyaratKbk $syarat): void
    {
        abort_unless($this->bolehKecuali(), 403);
        $this->validate([
            'mhsId' => ['required', 'exists:mahasiswa,id'],
            'kbkKecuali' => ['required', Rule::in((array) pengaturan('kbk.daftar'))],
            'alasan' => ['required', 'string', 'min:5', 'max:500'],
        ], [], ['mhsId' => 'mahasiswa', 'kbkKecuali' => 'KBK', 'alasan' => 'alasan']);
        $syarat->beriPengecualian(Mahasiswa::query()->findOrFail($this->mhsId), $this->kbkKecuali, trim($this->alasan), auth()->user());
        $this->reset('mhsId', 'kbkKecuali', 'alasan');
        session()->flash('status', 'Pengecualian KBK disimpan.');
    }

    public function cabutPengecualian(int $id): void
    {
        abort_unless($this->bolehKecuali(), 403);
        PengecualianKbk::query()->whereKey($id)->first()?->delete();
    }

    public function render()
    {
        $daftarKbk = (array) pengaturan('kbk.daftar');
        $mk = Mk::query()->when($this->cari, fn ($q) => $q->where(fn ($w) => $w->where('kode', 'like', "%{$this->cari}%")->orWhere('nama', 'like', "%{$this->cari}%")))
            ->orderBy('kode')->get();

        return view('livewire.staf.mk-pilihan', [
            'daftarKbk' => $daftarKbk,
            'mk' => $mk,
            'perKbk' => collect($daftarKbk)->mapWithKeys(fn ($k) => [$k => Mk::query()->aktif()->get()->filter(fn ($m) => in_array($k, (array) $m->kbk, true))->count()]),
            'bolehMk' => $this->bolehMk(),
            'bolehKecuali' => $this->bolehKecuali(),
            'calon' => $this->tab === 'pengecualian' && strlen(trim($this->cariMhs)) >= 2
                ? Mahasiswa::query()->where(fn ($q) => $q->where('nama', 'like', "%{$this->cariMhs}%")->orWhere('nim', 'like', "%{$this->cariMhs}%"))->orderBy('nama')->limit(8)->get()
                : collect(),
            'terpilih' => $this->mhsId ? Mahasiswa::query()->find($this->mhsId) : null,
            'pengecualian' => $this->tab === 'pengecualian' ? PengecualianKbk::query()->with(['mahasiswa', 'pemberi'])->latest()->get() : collect(),
            'minMk' => (int) pengaturan('kbk.min_mk'),
            'nilaiMin' => (string) pengaturan('kbk.nilai_min'),
        ]);
    }
}
