<?php

namespace App\Livewire\Kelola;

use App\Models\AsistenLog;
use App\Models\Faq;
use App\Models\TanyaTakTerjawab;
use App\Services\AsistenSimtama;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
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

    /** Pilihan FAQ tujuan per baris ("t{id}" belum terjawab, "l{id}" umpan balik) untuk "Tambahkan ke FAQ". @var array<string, string> */
    public array $peta = [];

    public ?int $dariLog = null;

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
        if ($this->dariLog) {
            AsistenLog::query()->whereKey($this->dariLog)->update(['ditangani' => true]);
        }
        $this->reset('editId', 'f', 'form', 'dariTanya', 'dariLog');
        session()->flash('status', 'FAQ disimpan.');
    }

    /** Pertanyaan berumpan balik 👎 → formulir FAQ baru. */
    public function jadikanFaqLog(int $id): void
    {
        $l = AsistenLog::query()->findOrFail($id);
        $this->baru();
        $this->tab = 'faq';
        $this->dariLog = $l->id;
        $this->f['pertanyaan'] = $l->pertanyaan;
    }

    /** Tambahkan pertanyaan sebagai cara lain menanyakan FAQ yang dipilih (sumber: t = belum terjawab, l = umpan balik). */
    public function tambahVariasi(string $sumber, int $id): void
    {
        $faq = Faq::query()->find((int) ($this->peta[$sumber.$id] ?? 0));
        $baris = $sumber === 't' ? TanyaTakTerjawab::query()->find($id) : AsistenLog::query()->find($id);
        if (! $faq || ! $baris) {
            $this->addError('peta.'.$sumber.$id, 'Pilih FAQ tujuan dulu.');

            return;
        }
        $kalimat = trim(Str::lower($baris->pertanyaan), " ?!.\t\n");
        if (! in_array($kalimat, array_map('mb_strtolower', $faq->kalimat()), true)) {
            $faq->update(['variasi' => trim($faq->variasi."\n".$kalimat)]);
        }
        $sumber === 't' ? $baris->delete() : $baris->update(['ditangani' => true]);
        unset($this->peta[$sumber.$id]);
        session()->flash('status', 'Ditambahkan ke FAQ "'.$faq->pertanyaan.'".');
    }

    public function abaikanLog(int $id): void
    {
        AsistenLog::query()->whereKey($id)->update(['ditangani' => true]);
    }

    public function hapus(int $id): void
    {
        Faq::query()->whereKey($id)->delete();
    }

    public function abaikan(int $id): void
    {
        TanyaTakTerjawab::query()->whereKey($id)->delete();
    }

    /** Statistik 30 hari terakhir. */
    protected function statistik(): array
    {
        $log = AsistenLog::query()->where('created_at', '>=', now()->subDays(30));
        $total = (clone $log)->count();
        $dinilai = (clone $log)->whereNotNull('nilai')->count();

        return [
            'total' => $total,
            'terjawab' => $total ? round(100 * (clone $log)->where('jenis', '!=', 'tidak')->count() / $total) : null,
            'membantu' => $dinilai ? round(100 * (clone $log)->where('nilai', 1)->count() / $dinilai) : null,
            'dinilai' => $dinilai,
            'pengguna' => (clone $log)->whereNotNull('user_id')->distinct('user_id')->count('user_id'),
            'teratas' => (clone $log)->selectRaw('LOWER(pertanyaan) as p, COUNT(*) as n, SUM(CASE WHEN jenis = ? THEN 1 ELSE 0 END) as gagal', ['tidak'])
                ->groupBy('p')->orderByDesc('n')->limit(10)->get(),
            'faq' => (clone $log)->whereNotNull('faq_id')->selectRaw('faq_id, COUNT(*) as n, SUM(CASE WHEN nilai = -1 THEN 1 ELSE 0 END) as kurang')
                ->groupBy('faq_id')->orderByDesc('n')->limit(8)->with('faq:id,pertanyaan')->get(),
            'jenis' => (clone $log)->selectRaw('jenis, COUNT(*) as n')->groupBy('jenis')->pluck('n', 'jenis'),
        ];
    }

    public function render(AsistenSimtama $asisten)
    {
        return view('livewire.kelola.faq-index', [
            'faq' => Faq::query()->when($this->cari, fn ($q) => $q->where(fn ($w) => $w->where('pertanyaan', 'like', "%{$this->cari}%")->orWhere('jawaban', 'like', "%{$this->cari}%")->orWhere('variasi', 'like', "%{$this->cari}%")))
                ->orderByDesc('dipakai')->orderBy('pertanyaan')->get(),
            'tanya' => TanyaTakTerjawab::query()->orderByDesc('jumlah')->orderByDesc('terakhir_at')->limit(200)->get(),
            'jumlahTanya' => TanyaTakTerjawab::query()->count(),
            'umpan' => $this->tab === 'umpan' ? AsistenLog::query()->with('faq:id,pertanyaan')->where('nilai', -1)->where('ditangani', false)->latest()->limit(200)->get() : collect(),
            'jumlahUmpan' => AsistenLog::query()->where('nilai', -1)->where('ditangani', false)->count(),
            'statistik' => $this->tab === 'statistik' ? $this->statistik() : null,
            'pilihanFaq' => in_array($this->tab, ['tanya', 'umpan'], true) ? Faq::query()->where('aktif', true)->orderBy('pertanyaan')->pluck('pertanyaan', 'id') : collect(),
            'hasilCoba' => trim($this->coba) !== '' ? $asisten->jawab($this->coba, null, false) : null,
            'rute' => array_filter(self::RUTE, fn ($r, $k) => Route::has($k), ARRAY_FILTER_USE_BOTH),
        ]);
    }
}
