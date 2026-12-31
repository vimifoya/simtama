<?php

namespace App\Livewire\Koordinator;

use App\Enums\StatusJudul;
use App\Models\Dosen;
use App\Models\PengajuanJudul;
use App\Models\ReviewJudul;
use App\Services\BebanBimbingan;
use App\Services\KemiripanJudul;
use App\Services\LayananJudul;
use App\Services\LayananReviewJudul;
use App\Services\RekomendasiDosen;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Koordinator Skripsi: memeriksa judul, menyerahkan ke dosen reviewer (calon PU/PP),
 * lalu memutuskan dari hasil review dan menetapkan PU/PP.
 */
#[Title('Pengajuan judul')]
class Judul extends Component
{
    #[Url]
    public string $status = 'diajukan';

    #[Url(as: 'q')]
    public string $cari = '';

    public ?int $pilihId = null;

    public ?int $pu = null;

    public ?int $pp = null;

    /** Reviewer yang akan ditunjuk (calon PU / calon PP). */
    public ?int $reviewerPu = null;

    public ?int $reviewerPp = null;

    /** Ganti reviewer: id review → dosen pengganti. */
    public array $gantiDosen = [];

    public string $catatan = '';

    public function pilih(int $id): void
    {
        $p = PengajuanJudul::query()->with('reviewAktif', 'tawaran')->findOrFail($id);
        $this->resetValidation();
        $this->reset('gantiDosen', 'catatan');
        $this->pilihId = $p->id;
        $acc = $p->reviewAktif->where('keputusan', 'acc')->pluck('dosen_id', 'peran_calon');
        $this->pu = $acc['pu'] ?? $p->usul_pu_id;
        $this->pp = $acc['pp'] ?? $p->usul_pp_id;
        ['pu' => $this->reviewerPu, 'pp' => $this->reviewerPp] = app(LayananReviewJudul::class)->bawaan($p);
        // Hasil review dengan catatan revisi: catatan reviewer disiapkan untuk diteruskan (boleh dirapikan).
        if ($p->status === StatusJudul::HasilReview) {
            $this->catatan = $p->reviewAktif->filter(fn ($r) => $r->keputusan === 'revisi' && $r->catatan)
                ->map(fn ($r) => ReviewJudul::PERAN[$r->peran_calon].': '.$r->catatan)->implode("\n");
        }
    }

    /** Pakai dosen yang disarankan. */
    public function pakaiSaran(string $prop, int $id): void
    {
        abort_unless(in_array($prop, ['pu', 'pp', 'reviewerPu', 'reviewerPp'], true), 422);
        $this->{$prop} = $id;
        $lain = ['pu' => 'pp', 'pp' => 'pu', 'reviewerPu' => 'reviewerPp', 'reviewerPp' => 'reviewerPu'][$prop];
        if ($this->{$lain} === $id) {
            $this->{$lain} = null;
        }
    }

    public function tutup(): void
    {
        $this->reset('pilihId', 'pu', 'pp', 'catatan', 'reviewerPu', 'reviewerPp', 'gantiDosen');
    }

    protected function terpilih(): PengajuanJudul
    {
        return PengajuanJudul::query()->with('mahasiswa')->findOrFail($this->pilihId);
    }

    public function kirimReviewer(LayananReviewJudul $review): void
    {
        $this->resetValidation();
        $review->kirim($this->terpilih(), $this->reviewerPu ? Dosen::findOrFail($this->reviewerPu) : null,
            $this->reviewerPp ? Dosen::findOrFail($this->reviewerPp) : null, auth()->user());
        $this->tutup();
        session()->flash('status', 'Judul diserahkan ke reviewer.');
    }

    public function ganti(int $reviewId, LayananReviewJudul $review): void
    {
        $r = ReviewJudul::query()->where('pengajuan_judul_id', $this->pilihId)->findOrFail($reviewId);
        $baru = (int) ($this->gantiDosen[$reviewId] ?? 0);
        if (! $baru) {
            $this->addError('ganti', 'Pilih dosen pengganti.');

            return;
        }
        $review->ganti($r, Dosen::findOrFail($baru), auth()->user());
        unset($this->gantiDosen[$reviewId]);
        session()->flash('status', 'Reviewer diganti.');
    }

    public function setujui(LayananJudul $layanan): void
    {
        $this->validate(['pu' => ['required', 'exists:dosen,id'], 'pp' => ['required', 'exists:dosen,id', 'different:pu']],
            ['pp.different' => 'PU dan PP harus dosen yang berbeda.'], ['pu' => 'PU', 'pp' => 'PP']);
        $layanan->setujui($this->terpilih(), Dosen::findOrFail($this->pu), Dosen::findOrFail($this->pp), auth()->user(), $this->catatan ?: null);
        $this->tutup();
        session()->flash('status', 'Judul disetujui, PU dan PP ditetapkan.');
    }

    public function putuskan(string $hasil, LayananJudul $layanan): void
    {
        $this->validate(['catatan' => ['required', 'string', 'max:3000']], ['catatan.required' => 'Tulis catatan untuk mahasiswa.']);
        $layanan->putuskan($this->terpilih(), StatusJudul::from($hasil), $this->catatan, auth()->user());
        $this->tutup();
        session()->flash('status', $hasil === 'revisi' ? 'Judul dikembalikan untuk direvisi.' : 'Judul ditolak.');
    }

    public function render(BebanBimbingan $beban, LayananReviewJudul $review)
    {
        $dasar = PengajuanJudul::query()->when($this->cari, fn ($q) => $q->where(fn ($w) => $w->where('judul', 'like', "%{$this->cari}%")
            ->orWhereHas('mahasiswa', fn ($m) => $m->where('nama', 'like', "%{$this->cari}%")->orWhere('nim', 'like', "%{$this->cari}%"))));

        $terpilih = $this->pilihId ? PengajuanJudul::with(['mahasiswa.dosenPa', 'mahasiswa.kompre' => fn ($q) => $q->where('status', 'lulus'), 'usulPu', 'usulPp', 'proposal',
            'review.dosen', 'review.berkas'])->find($this->pilihId) : null;
        $berjalan = $terpilih && in_array($terpilih->status, StatusJudul::berjalan(), true);
        $reviewerAktif = $review->aktif();

        $dosen = $berjalan
            ? Dosen::query()->aktif()->orderByDesc('homebase')->orderBy('nama')->get()->map(fn (Dosen $d) => [
                'id' => $d->id, 'nama' => $d->nama_lengkap, 'kbk' => $d->kbk, 'homebase' => $d->homebase, 'jabatan' => $d->jabatan_label,
                'beban' => $beban->jumlah($d), 'teks' => $beban->teks($d), 'pu' => $beban->alasanTidakBisa($d, 'pu', $terpilih->id), 'pp' => $beban->alasanTidakBisa($d, 'pp', $terpilih->id),
            ])
            : collect();

        $putaranIni = $terpilih?->review->where('aktif', true) ?? collect();
        $lewat = $putaranIni->contains(fn (ReviewJudul $r) => $r->lewatTenggat());
        $status = $terpilih?->status;

        return view('livewire.koordinator.judul', [
            'hitung' => PengajuanJudul::query()->selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status'),
            'rows' => (clone $dasar)->with(['mahasiswa', 'usulPu', 'usulPp', 'skripsi.pembimbingAktif.dosen', 'reviewAktif.dosen'])
                ->when($this->status, fn ($q) => $q->where('status', $this->status))
                ->orderByRaw("case when status in ('diajukan', 'hasil_review') then 0 when status = 'direview' then 1 else 2 end")->oldest()->limit(200)->get(),
            'terpilih' => $terpilih,
            'reviewerAktif' => $reviewerAktif,
            'maksReviewer' => $review->maksReviewer(),
            'putaranIni' => $putaranIni,
            // Panel keputusan akhir: tanpa reviewer, hasil review masuk, atau review lewat tenggat.
            'bolehPutus' => $status === StatusJudul::HasilReview || ($status === StatusJudul::Diajukan && ! $reviewerAktif) || ($status === StatusJudul::Direview && $lewat),
            'lewat' => $lewat,
            'hambatanRevisi' => $berjalan ? app(LayananJudul::class)->hambatanRevisi($terpilih) : null,
            'saran' => $berjalan ? [
                'pu' => app(RekomendasiDosen::class)->pembimbing($terpilih->judul, $terpilih->kbk, 'pu'),
                'pp' => app(RekomendasiDosen::class)->pembimbing($terpilih->judul, $terpilih->kbk, 'pp'),
            ] : null,
            'mirip' => $terpilih ? app(KemiripanJudul::class)->cari($terpilih->judul, ['mahasiswa_id' => $terpilih->mahasiswa_id, 'pengajuan_id' => $terpilih->id]) : collect(),
            'dosen' => $dosen,
        ]);
    }
}
