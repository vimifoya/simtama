<?php

namespace App\Livewire\Mahasiswa;

use App\Enums\Jalur;
use App\Models\Artikel as ArtikelModel;
use App\Models\Skripsi;
use App\Services\LayananArtikel;
use App\Services\LayananBimbingan;
use App\Support\BatasUnggah;
use App\Support\SyaratAlur;
use App\Support\TeksAlur;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

/** Mahasiswa jalur publikasi: catat pengiriman artikel ke jurnal/prosiding, perkembangan review, dan LoA. */
#[Title('Artikel & LoA')]
class Artikel extends Component
{
    use WithFileUploads;

    public bool $form = false;

    public string $judul = '';

    public string $venue = '';

    public string $jenis = 'jurnal';

    public string $peringkat = '';

    public string $url = '';

    public string $tglSubmit = '';

    public $naskah;

    // Perbarui status
    public ?int $pilihId = null;

    public string $status = 'review';

    public string $tanggal = '';

    public string $catatan = '';

    public $berkas;

    protected function skripsi(): Skripsi
    {
        $m = auth()->user()->mahasiswa()->firstOr(fn () => abort(403, 'Akun ini tidak terhubung ke data mahasiswa.'));
        $s = $m->skripsiAktif()->with(['mahasiswa', 'pembimbingAktif.dosen'])->firstOr(fn () => abort(403, 'Belum ada skripsi aktif.'));
        abort_unless($s->jalur === Jalur::Publikasi, 403, 'Menu ini untuk jalur publikasi ilmiah.');

        return $s;
    }

    public function mount(): void
    {
        $this->skripsi();
    }

    public function baru(): void
    {
        $s = $this->skripsi();
        $this->resetValidation();
        $this->reset('venue', 'peringkat', 'url', 'naskah');
        $this->judul = $s->artikel()->value('judul') ?? $s->judul;
        $this->jenis = 'jurnal';
        $this->tglSubmit = today()->toDateString();
        $this->form = true;
    }

    public function simpan(LayananArtikel $layanan): void
    {
        $s = $this->skripsi();
        $maks = BatasUnggah::kb('artikel_naskah');
        $d = $this->validate([
            'judul' => ['required', 'string', 'max:500'],
            'venue' => ['required', 'string', 'max:255'],
            'jenis' => ['required', Rule::in(array_keys(ArtikelModel::JENIS))],
            'peringkat' => ['required', Rule::in(array_keys(pengaturan('publikasi.peringkat')))],
            'url' => ['nullable', 'url', 'max:500'],
            'tglSubmit' => ['required', 'date', 'before_or_equal:today'],
            'naskah' => ['required', 'file', 'mimes:pdf,doc,docx', 'max:'.$maks],
        ], [], ['venue' => 'nama jurnal/prosiding', 'tglSubmit' => 'tanggal submit', 'naskah' => 'naskah artikel yang disubmit']);

        $layanan->submit($s, [
            'judul' => $d['judul'], 'venue' => $d['venue'], 'jenis' => $d['jenis'], 'peringkat' => $d['peringkat'],
            'url' => $d['url'] ?: null, 'tgl_submit' => $d['tglSubmit'],
        ], $this->naskah);
        $this->form = false;
        $this->reset('naskah');
        session()->flash('status', 'Pengiriman artikel tercatat. PU dan PP mendapat pemberitahuan.');
    }

    public function pilih(int $id): void
    {
        $this->resetValidation();
        $this->reset('catatan', 'berkas');
        $this->pilihId = $this->pilihId === $id ? null : $id;
        $a = $this->skripsi()->artikel()->findOrFail($id);
        $this->status = $a->status === 'diterima' ? 'terbit' : 'review';
        $this->tanggal = today()->toDateString();
    }

    public function perbarui(LayananArtikel $layanan): void
    {
        $a = $this->skripsi()->artikel()->findOrFail($this->pilihId);
        $this->validate([
            'status' => ['required', Rule::in(['review', 'revisi', 'diterima', 'terbit', 'ditolak'])],
            'tanggal' => ['required', 'date', 'before_or_equal:today'],
            'catatan' => ['nullable', 'string', 'max:1000'],
            'berkas' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,doc,docx,zip', 'max:'.BatasUnggah::kb('artikel_riwayat')],
        ]);
        $layanan->perbarui($a, $this->status, $this->tanggal, $this->catatan, $this->berkas);
        $diterima = $this->status === 'diterima';
        $this->reset('pilihId', 'catatan', 'berkas');
        session()->flash('status', $diterima ? 'LoA tercatat. Skripsi Anda masuk tahap Sidang.' : 'Status artikel diperbarui.');
    }

    public function render(LayananArtikel $layanan, LayananBimbingan $bimbingan)
    {
        $s = $this->skripsi();

        return view('livewire.mahasiswa.artikel', [
            's' => $s,
            'batasSidang' => 'Sidang '.TeksAlur::batas('sidang', SyaratAlur::kelompok($s->mahasiswa, $s)).'.',
            'daftar' => $s->artikel()->with(['riwayat.berkas', 'naskah', 'loa'])->get(),
            'hambatan' => $layanan->hambatanSubmit($s),
            'accArtikel' => $s->permohonanAcc()->where('jenis', 'acc_artikel')->latest('id')->first(),
            'loa' => $layanan->diterima($s),
            'peringkatList' => pengaturan('publikasi.peringkat'),
            'maksMb' => BatasUnggah::mb('artikel_naskah'),
            'maksRiwayat' => BatasUnggah::mb('artikel_riwayat'),
        ]);
    }
}
