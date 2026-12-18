<?php

namespace App\Livewire\Dosen;

use App\Enums\StatusJudul;
use App\Models\Dosen;
use App\Models\ReviewJudul as Review;
use App\Services\KemiripanJudul;
use App\Services\LayananReviewJudul;
use App\Services\PenyimpananBerkas;
use App\Support\BatasUnggah;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;

/** Dosen reviewer (calon PU/PP): menilai judul + draf proposal, hasil kembali ke Koordinator Skripsi. */
#[Title('Review judul')]
class ReviewJudul extends Component
{
    use WithFileUploads;

    #[Url]
    public string $tab = 'menunggu';

    public ?int $bukaId = null;

    public string $keputusan = '';

    public string $catatan = '';

    public $berkas;

    protected function dosen(): Dosen
    {
        return auth()->user()->dosen()->firstOr(fn () => abort(403, 'Akun ini tidak terhubung ke data dosen.'));
    }

    public function mount(): void
    {
        $this->dosen();
    }

    public function buka(int $id): void
    {
        $r = Review::query()->where('dosen_id', $this->dosen()->id)->findOrFail($id);
        $this->resetErrorBag();
        $this->reset('keputusan', 'catatan', 'berkas');
        $this->bukaId = $this->bukaId === $r->id ? null : $r->id;
    }

    public function kirim(LayananReviewJudul $layanan, PenyimpananBerkas $penyimpanan): void
    {
        $d = $this->dosen();
        $r = Review::query()->where('dosen_id', $d->id)->with('pengajuan.mahasiswa')->findOrFail($this->bukaId);
        $this->validate([
            'keputusan' => ['required', Rule::in(array_keys(Review::KEPUTUSAN))],
            'catatan' => [$this->keputusan === 'acc' ? 'nullable' : 'required', 'string', 'max:3000'],
            'berkas' => ['nullable', 'file', 'mimes:pdf,doc,docx,jpg,jpeg,png', 'max:'.BatasUnggah::kb('proposal_judul')],
        ], ['catatan.required' => $this->keputusan === 'revisi' ? 'Tulis catatan revisi.' : 'Tulis alasan tidak bersedia.'], ['keputusan' => 'keputusan', 'berkas' => 'berkas coretan']);

        $berkasId = $this->berkas ? $penyimpanan->simpan($this->berkas, 'review-judul', $r)->id : null;
        $layanan->putuskan($r, $d, $this->keputusan, trim($this->catatan) ?: null, $berkasId);
        $this->reset('bukaId', 'keputusan', 'catatan', 'berkas');
        session()->flash('status', 'Hasil review terkirim ke Koordinator Skripsi.');
    }

    public function render()
    {
        $d = $this->dosen();
        $dasar = Review::query()->where('dosen_id', $d->id)->with(['pengajuan.mahasiswa', 'pengajuan.proposal', 'berkas']);
        $menunggu = (clone $dasar)->menunggu()->whereHas('pengajuan', fn ($q) => $q->where('status', StatusJudul::Direview))->orderBy('tenggat')->get();
        $riwayat = $this->tab === 'riwayat' ? (clone $dasar)->whereNotNull('keputusan')->latest('diputuskan_at')->limit(100)->get() : collect();
        $buka = $this->bukaId ? $menunggu->firstWhere('id', $this->bukaId) : null;

        return view('livewire.dosen.review-judul', [
            'menunggu' => $menunggu,
            'riwayat' => $riwayat,
            'buka' => $buka,
            'lalu' => $buka ? Review::query()->where('pengajuan_judul_id', $buka->pengajuan_judul_id)->where('dosen_id', $d->id)
                ->where('putaran', '<', $buka->putaran)->whereNotNull('keputusan')->orderBy('putaran')->get() : collect(),
            'mirip' => $buka ? app(KemiripanJudul::class)->cari($buka->pengajuan->judul, ['mahasiswa_id' => $buka->pengajuan->mahasiswa_id, 'pengajuan_id' => $buka->pengajuan_judul_id]) : collect(),
            'maksMb' => BatasUnggah::mb('proposal_judul'),
        ]);
    }
}
