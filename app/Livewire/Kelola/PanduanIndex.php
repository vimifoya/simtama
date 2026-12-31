<?php

namespace App\Livewire\Kelola;

use App\Enums\Peran;
use App\Models\Berkas;
use App\Models\Panduan;
use App\Services\PenyimpananBerkas;
use App\Support\BatasUnggah;
use App\Support\Tur;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

/** Staf: tulis artikel Pusat Panduan (per peran, bergambar, tampil di tombol ? halaman & jawaban asisten). */
#[Title('Kelola panduan')]
class PanduanIndex extends Component
{
    use WithFileUploads;

    /** Halaman tempat panduan bisa muncul (tombol ?) dan tujuan tombol "Buka halaman". */
    public const HALAMAN = [
        'dashboard' => 'Beranda',
        'mahasiswa.akademik' => 'Mahasiswa · Data akademik', 'mahasiswa.kompre' => 'Mahasiswa · Ujian Kompre', 'mahasiswa.tawaran' => 'Mahasiswa · Judul tawaran',
        'mahasiswa.dosen' => 'Mahasiswa · Dosen & jadwal', 'mahasiswa.skripsi' => 'Mahasiswa · Pengajuan judul', 'mahasiswa.bimbingan' => 'Mahasiswa · Bimbingan',
        'mahasiswa.artikel' => 'Mahasiswa · Artikel & LoA', 'mahasiswa.ujian' => 'Mahasiswa · Seminar & sidang', 'mahasiswa.transisi' => 'Mahasiswa · Riwayat transisi',
        'dosen.bimbingan' => 'Dosen · Mahasiswa bimbingan', 'dosen.persetujuan' => 'Dosen · Persetujuan', 'dosen.ujian' => 'Dosen · Seminar & ujian',
        'dosen.jadwal' => 'Dosen · Jadwal & pengumuman', 'dosen.tawaran' => 'Dosen · Tawaran judul', 'dosen.kompre' => 'Dosen · Kompre', 'akademik.pengesahan' => 'Pengesahan data akademik',
        'koord.judul' => 'Koord. Skripsi · Pengajuan judul', 'koord.acc' => 'Koord. Skripsi · ACC & perubahan', 'koord.penguji' => 'Koord. Skripsi · Penetapan penguji',
        'koord.pembimbing' => 'Koord. Skripsi · Pembimbing & beban', 'kaprodi.sidang' => 'Koord. Prodi · Rekomendasi sidang', 'laporan' => 'Rekap & laporan',
        'master.mahasiswa' => 'Staf · Data mahasiswa', 'master.dosen' => 'Staf · Data dosen', 'akun.index' => 'Staf · Akun', 'kelola.kompre' => 'Staf · Kelola Kompre',
        'kelola.ujian' => 'Staf · Kelola seminar', 'kelola.ujian.hari' => 'Staf · Hari pelaksanaan seminar', 'kelola.kelulusan' => 'Staf · Kelulusan',
        'kelola.transisi' => 'Staf · Mahasiswa transisi', 'transisi.verifikasi' => 'Verifikasi transisi', 'kelola.aktivasi' => 'Staf · Aktivasi akun (QR)',
        'kelola.pengumuman' => 'Staf · Pengumuman', 'kelola.faq' => 'Staf · Asisten & FAQ', 'kelola.panduan' => 'Staf · Kelola panduan', 'kelola.unduhan' => 'Staf · Unduhan',
        'pengaturan.umum' => 'Admin · Umum & kalender', 'pengaturan.nilai' => 'Admin · Nilai & revisi', 'pengaturan.syarat' => 'Syarat & aturan seminar',
        'pengaturan.penyimpanan' => 'Admin · Penyimpanan', 'profile.edit' => 'Profil & kata sandi', 'notifikasi.index' => 'Notifikasi',
    ];

    #[Url(as: 'q')]
    public string $cari = '';

    #[Url(as: 'ubah')]
    public ?int $editId = null;

    public bool $form = false;

    /** @var array<string, mixed> */
    public array $f = [];

    /** @var list<int> */
    public array $gambar = [];

    /** @var array<int, TemporaryUploadedFile> */
    public array $gambarBaru = [];

    public function mount(): void
    {
        $this->kosongkan();
        if ($this->editId) {
            $this->ubah($this->editId);
        }
    }

    protected function kosongkan(): void
    {
        $this->f = ['judul' => '', 'ringkasan' => '', 'isi' => '', 'peran' => [], 'halaman' => [], 'rute' => '', 'tur' => '', 'variasi' => '', 'urutan' => 100, 'aktif' => true];
        $this->gambar = [];
        $this->gambarBaru = [];
    }

    public function baru(): void
    {
        $this->editId = null;
        $this->kosongkan();
        $this->resetValidation();
        $this->form = true;
    }

    public function ubah(int $id): void
    {
        $p = Panduan::query()->find($id);
        if (! $p) {
            $this->editId = null;

            return;
        }
        $this->editId = $p->id;
        $this->f = [
            'judul' => $p->judul, 'ringkasan' => (string) $p->ringkasan, 'isi' => $p->isi, 'peran' => $p->peran ?? [], 'halaman' => $p->halaman ?? [],
            'rute' => (string) $p->rute, 'tur' => (string) $p->tur, 'variasi' => (string) $p->variasi, 'urutan' => $p->urutan, 'aktif' => $p->aktif,
        ];
        $this->gambar = $p->gambar ?? [];
        $this->gambarBaru = [];
        $this->resetValidation();
        $this->form = true;
    }

    public function updatedGambarBaru(): void
    {
        $this->validate(['gambarBaru.*' => ['image', 'mimes:png,jpg,jpeg,webp', 'max:'.BatasUnggah::kb('gambar_panduan')]], [], ['gambarBaru.*' => 'gambar']);
    }

    public function hapusGambar(int $id): void
    {
        $this->gambar = array_values(array_diff($this->gambar, [$id]));
    }

    public function geser(int $i, int $arah): void
    {
        $j = $i + $arah;
        if (isset($this->gambar[$i], $this->gambar[$j])) {
            [$this->gambar[$i], $this->gambar[$j]] = [$this->gambar[$j], $this->gambar[$i]];
        }
    }

    public function simpan(PenyimpananBerkas $simpan): void
    {
        $this->validate([
            'f.judul' => ['required', 'string', 'max:150'],
            'f.ringkasan' => ['nullable', 'string', 'max:300'],
            'f.isi' => ['required', 'string', 'max:10000'],
            'f.peran' => ['array'], 'f.peran.*' => [Rule::enum(Peran::class)],
            'f.halaman' => ['array'], 'f.halaman.*' => [Rule::in(array_keys(self::HALAMAN))],
            'f.rute' => ['nullable', Rule::in(array_keys(self::HALAMAN))],
            'f.tur' => ['nullable', Rule::in(array_keys(Tur::DAFTAR))],
            'f.variasi' => ['nullable', 'string', 'max:3000'],
            'f.urutan' => ['required', 'integer', 'between:0,9999'],
            'gambarBaru' => ['array', 'max:10'], 'gambarBaru.*' => ['image', 'mimes:png,jpg,jpeg,webp', 'max:'.BatasUnggah::kb('gambar_panduan')],
        ], [], ['f.judul' => 'judul', 'f.isi' => 'isi', 'f.urutan' => 'urutan']);

        $data = [
            'judul' => trim($this->f['judul']), 'ringkasan' => trim((string) $this->f['ringkasan']) ?: null, 'isi' => $this->f['isi'],
            'peran' => array_values($this->f['peran']) ?: null, 'halaman' => array_values($this->f['halaman']) ?: null,
            'rute' => $this->f['rute'] ?: null, 'tur' => $this->f['tur'] ?: null, 'variasi' => trim((string) $this->f['variasi']) ?: null,
            'urutan' => (int) $this->f['urutan'], 'aktif' => (bool) $this->f['aktif'],
        ];
        $p = $this->editId ? Panduan::query()->findOrFail($this->editId) : new Panduan;
        $lama = $p->gambar ?? [];
        $p->fill($data + ['slug' => $p->slug ?: Panduan::slugBaru($data['judul'])]);
        $p->save();

        $id = array_values(array_intersect($this->gambar, $lama));
        foreach ($this->gambarBaru as $file) {
            $id[] = $simpan->simpan($file, 'panduan', $p, auth()->id())->id;
        }
        foreach (Berkas::query()->whereIn('id', array_diff($lama, $id))->get() as $b) {
            $simpan->hapus($b);
        }
        $p->update(['gambar' => $id ?: null]);

        $this->form = false;
        $this->editId = null;
        $this->kosongkan();
        session()->flash('status', 'Panduan disimpan.');
    }

    public function hapus(int $id, PenyimpananBerkas $simpan): void
    {
        $p = Panduan::query()->findOrFail($id);
        foreach ($p->berkasGambar() as $b) {
            $simpan->hapus($b);
        }
        $p->delete();
    }

    public function aktifkan(int $id): void
    {
        $p = Panduan::query()->findOrFail($id);
        $p->update(['aktif' => ! $p->aktif]);
    }

    public function render()
    {
        $daftar = Panduan::query()->orderBy('urutan')->orderBy('judul')
            ->when(trim($this->cari) !== '', fn ($q) => $q->where(fn ($w) => $w->where('judul', 'like', "%{$this->cari}%")->orWhere('isi', 'like', "%{$this->cari}%")))
            ->get();

        return view('livewire.kelola.panduan-index', [
            'daftar' => $daftar,
            'peranPilihan' => Peran::options(),
            'turPilihan' => Tur::pilihan(),
            'berkasGambar' => Berkas::query()->whereIn('id', $this->gambar)->get()->keyBy('id'),
            'pratinjau' => $this->form ? (new Panduan(['isi' => $this->f['isi'] ?? '', 'gambar' => $this->gambar]))->isiHtml() : null,
        ]);
    }
}
