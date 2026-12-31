<?php

namespace App\Livewire\Dosen;

use App\Enums\Jalur;
use App\Models\Dosen;
use App\Models\MinatTawaran;
use App\Services\LayananTawaran;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Title;
use Livewire\Component;

/** Dosen: kelola judul tawaran dan pilih mahasiswa peminat. */
#[Title('Tawaran judul saya')]
class Tawaran extends Component
{
    public bool $form = false;

    public ?int $ubahId = null;

    public array $tawaran = ['judul' => '', 'deskripsi' => '', 'kbk' => '', 'jalur' => 'reguler', 'syarat' => '', 'kuota' => 1];

    protected function dosen(): Dosen
    {
        return auth()->user()->dosen()->firstOr(fn () => abort(403, 'Akun ini tidak terhubung ke data dosen.'));
    }

    public function mount(): void
    {
        $this->dosen();
    }

    public function baru(): void
    {
        $this->reset('tawaran', 'ubahId');
        $this->tawaran['kbk'] = $this->dosen()->kbk ?? '';
        $this->resetErrorBag();
        $this->form = true;
    }

    public function ubah(int $id): void
    {
        $t = $this->dosen()->tawaranJudul()->findOrFail($id);
        $this->ubahId = $t->id;
        $this->tawaran = ['judul' => $t->judul, 'deskripsi' => $t->deskripsi, 'kbk' => $t->kbk, 'jalur' => $t->jalur->value, 'syarat' => (string) $t->syarat, 'kuota' => $t->kuota];
        $this->resetErrorBag();
        $this->form = true;
    }

    public function simpanDraf(LayananTawaran $l): void
    {
        $this->simpan($l, false);
    }

    public function simpan(LayananTawaran $l, bool $ajukan = true): void
    {
        $d = $this->validate([
            'tawaran.judul' => ['required', 'string', 'min:10', 'max:500'],
            'tawaran.deskripsi' => ['required', 'string', 'min:20', 'max:3000'],
            'tawaran.kbk' => ['required', Rule::in(pengaturan('kbk.daftar'))],
            'tawaran.jalur' => ['required', Rule::enum(Jalur::class)],
            'tawaran.syarat' => ['nullable', 'string', 'max:1000'],
            'tawaran.kuota' => ['required', 'integer', 'between:1,10'],
        ], [], ['tawaran.judul' => 'judul', 'tawaran.deskripsi' => 'deskripsi', 'tawaran.kbk' => 'KBK', 'tawaran.jalur' => 'jalur', 'tawaran.syarat' => 'syarat', 'tawaran.kuota' => 'kuota'])['tawaran'];
        $d['syarat'] = filled($d['syarat'] ?? null) ? $d['syarat'] : null;
        $dosen = $this->dosen();
        $lama = $this->ubahId ? $dosen->tawaranJudul()->findOrFail($this->ubahId) : null;
        $statusLama = $lama?->status;
        $t = $l->simpan($dosen, $d, $lama, $ajukan);
        $this->form = false;
        session()->flash('status', match (true) {
            $t->status === 'draf' || ($t->status === 'dikembalikan') => 'Draf tawaran disimpan.',
            $t->status === 'menunggu' && $statusLama !== 'menunggu' => 'Tawaran dikirim ke Koordinator Skripsi untuk di-ACC.',
            default => 'Tawaran diperbarui.',
        });
        $this->reset('ubahId');
    }

    public function ajukan(int $id, LayananTawaran $l): void
    {
        $dosen = $this->dosen();
        $l->ajukan($dosen->tawaranJudul()->findOrFail($id), $dosen);
        session()->flash('status', 'Tawaran dikirim ke Koordinator Skripsi untuk di-ACC.');
    }

    public function aturTerbuka(int $id, bool $terbuka, LayananTawaran $l): void
    {
        $dosen = $this->dosen();
        $l->aturTerbuka($dosen->tawaranJudul()->findOrFail($id), $dosen, $terbuka);
        session()->flash('status', $terbuka ? 'Tawaran ditampilkan lagi.' : 'Tawaran ditarik dan tidak tampil lagi.');
    }

    public function pilih(int $minatId, LayananTawaran $l): void
    {
        $this->resetErrorBag();
        $l->pilih($this->minat($minatId), $this->dosen());
        session()->flash('status', 'Mahasiswa dipilih dan diberi tahu untuk mengajukan judul.');
    }

    public function tolak(int $minatId, LayananTawaran $l): void
    {
        $l->tolak($this->minat($minatId), $this->dosen());
    }

    protected function minat(int $id): MinatTawaran
    {
        return MinatTawaran::query()->whereHas('tawaran', fn ($q) => $q->where('dosen_id', $this->dosen()->id))->findOrFail($id);
    }

    public function render(LayananTawaran $l)
    {
        $dosen = $this->dosen();

        $ubah = $this->ubahId ? $dosen->tawaranJudul()->find($this->ubahId) : null;

        return view('livewire.dosen.tawaran', [
            'statusUbah' => $ubah?->status,
            'daftar' => $dosen->tawaranJudul()->withCount(['minat as terpilih_count' => fn ($q) => $q->where('status', 'dipilih')])
                ->with(['minat' => fn ($q) => $q->whereIn('status', ['menunggu', 'dipilih'])->with('mahasiswa.user.foto')->oldest()])
                ->orderByDesc('terbuka')->latest()->get(),
            'alasanTidakBoleh' => $l->alasanTidakBolehMenawarkan($dosen),
        ]);
    }
}
