<?php

namespace App\Livewire\Kelola;

use App\Models\Faq;
use App\Models\TanyaTakTerjawab;
use App\Services\AsistenSimtama;
use Illuminate\Support\Facades\Route;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/** Staf: kelola FAQ Asisten SIMTAMA dan tindak lanjuti pertanyaan yang belum terjawab. */
#[Title('Asisten & FAQ')]
class FaqIndex extends Component
{
    /** Halaman yang bisa dijadikan tombol tautan jawaban. */
    public const RUTE = [
        'mahasiswa.kompre' => 'Kompre', 'mahasiswa.skripsi' => 'Skripsi & judul', 'mahasiswa.bimbingan' => 'Bimbingan', 'mahasiswa.ujian' => 'Seminar & sidang',
        'mahasiswa.artikel' => 'Artikel & LoA', 'mahasiswa.akademik' => 'Data akademik', 'mahasiswa.tawaran' => 'Judul tawaran', 'mahasiswa.dosen' => 'Dosen & jadwal',
        'profile.edit' => 'Profil', 'notifikasi.index' => 'Notifikasi', 'arsip' => 'Arsip skripsi',
    ];

    #[Url]
    public string $tab = 'faq';

    #[Url(as: 'q')]
    public string $cari = '';

    public ?int $editId = null;

    public bool $form = false;

    /** @var array{pertanyaan: string, variasi: string, jawaban: string, rute: string, publik: bool, aktif: bool} */
    public array $f = ['pertanyaan' => '', 'variasi' => '', 'jawaban' => '', 'rute' => '', 'publik' => true, 'aktif' => true];

    public ?int $dariTanya = null;

    public string $coba = '';

    public function baru(): void
    {
        $this->reset('editId', 'f', 'dariTanya');
        $this->resetValidation();
        $this->form = true;
    }

    public function ubah(int $id): void
    {
        $faq = Faq::query()->findOrFail($id);
        $this->editId = $faq->id;
        $this->dariTanya = null;
        $this->f = ['pertanyaan' => $faq->pertanyaan, 'variasi' => (string) $faq->variasi, 'jawaban' => $faq->jawaban, 'rute' => (string) $faq->rute, 'publik' => $faq->publik, 'aktif' => $faq->aktif];
        $this->resetValidation();
        $this->form = true;
    }

    /** Pertanyaan yang belum terjawab → formulir FAQ baru. */
    public function jadikanFaq(int $id): void
    {
        $t = TanyaTakTerjawab::query()->findOrFail($id);
        $this->baru();
        $this->tab = 'faq';
        $this->dariTanya = $t->id;
        $this->f['pertanyaan'] = $t->pertanyaan;
    }

    public function simpan(): void
    {
        $this->validate([
            'f.pertanyaan' => ['required', 'string', 'max:300'],
            'f.variasi' => ['nullable', 'string', 'max:3000'],
            'f.jawaban' => ['required', 'string', 'max:3000'],
            'f.rute' => ['nullable', 'in:'.implode(',', array_keys(self::RUTE))],
            'f.publik' => ['boolean'], 'f.aktif' => ['boolean'],
        ], [], ['f.pertanyaan' => 'pertanyaan', 'f.jawaban' => 'jawaban', 'f.variasi' => 'variasi kalimat', 'f.rute' => 'tautan halaman']);
        $data = $this->f + ['label_rute' => $this->f['rute'] ? 'Buka '.self::RUTE[$this->f['rute']] : null];
        $data['rute'] = $data['rute'] ?: null;
        $this->editId ? Faq::query()->whereKey($this->editId)->update($data) : Faq::query()->create($data);
        if ($this->dariTanya) {
            TanyaTakTerjawab::query()->whereKey($this->dariTanya)->delete();
        }
        $this->reset('editId', 'f', 'form', 'dariTanya');
        session()->flash('status', 'FAQ disimpan.');
    }

    public function hapus(int $id): void
    {
        Faq::query()->whereKey($id)->delete();
    }

    public function abaikan(int $id): void
    {
        TanyaTakTerjawab::query()->whereKey($id)->delete();
    }

    public function render(AsistenSimtama $asisten)
    {
        return view('livewire.kelola.faq-index', [
            'faq' => Faq::query()->when($this->cari, fn ($q) => $q->where(fn ($w) => $w->where('pertanyaan', 'like', "%{$this->cari}%")->orWhere('jawaban', 'like', "%{$this->cari}%")->orWhere('variasi', 'like', "%{$this->cari}%")))
                ->orderByDesc('dipakai')->orderBy('pertanyaan')->get(),
            'tanya' => TanyaTakTerjawab::query()->orderByDesc('jumlah')->orderByDesc('terakhir_at')->limit(200)->get(),
            'jumlahTanya' => TanyaTakTerjawab::query()->count(),
            'hasilCoba' => trim($this->coba) !== '' ? $asisten->jawab($this->coba, null, false) : null,
            'rute' => array_filter(self::RUTE, fn ($r, $k) => Route::has($k), ARRAY_FILTER_USE_BOTH),
        ]);
    }
}
