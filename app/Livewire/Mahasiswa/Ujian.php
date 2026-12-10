<?php

namespace App\Livewire\Mahasiswa;

use App\Enums\JenisUjian;
use App\Enums\StatusUjian;
use App\Models\Mahasiswa;
use App\Models\Periode;
use App\Models\Ujian as UjianModel;
use App\Services\LayananUjian;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

/** Mahasiswa: daftar Seminar Proposal, unggah syarat, jadwal, hasil, dan revisi. */
#[Title('Seminar Proposal')]
class Ujian extends Component
{
    use WithFileUploads;

    public bool $form = false;

    /** @var array<int, mixed> persyaratan_id => upload */
    public array $berkas = [];

    public $revisiFile;

    public string $revisiCatatan = '';

    protected function mahasiswa(): Mahasiswa
    {
        return auth()->user()->mahasiswa()->with('skripsiAktif.pembimbingAktif')->firstOr(fn () => abort(403, 'Akun ini tidak terhubung ke data mahasiswa.'));
    }

    public function mount(): void
    {
        $this->mahasiswa();
    }

    protected function kini(Mahasiswa $m): ?UjianModel
    {
        $s = $m->skripsiAktif;
        if (! $s) {
            return null;
        }
        $semua = $s->ujian()->where('jenis', 'sempro')->get();

        return $semua->first(fn ($u) => $u->status->berjalan() || $u->dalamRevisi()) ?? $semua->first();
    }

    public function buka(LayananUjian $layanan): void
    {
        abort_if($layanan->hambatanSempro($this->mahasiswa(), Periode::ujianDibuka()), 422);
        $this->reset('berkas');
        $this->resetErrorBag();
        $this->form = true;
    }

    public function kirim(LayananUjian $layanan): void
    {
        $m = $this->mahasiswa();
        $periode = Periode::ujianDibuka();
        if ($h = $layanan->hambatanSempro($m, $periode)) {
            $this->addError('form', implode(' ', $h));

            return;
        }

        $aturan = $nama = [];
        foreach ($layanan->syarat(JenisUjian::Sempro, $m->skripsiAktif->jalur) as $p) {
            $aturan["berkas.{$p->id}"] = ['nullable', 'file', 'mimes:'.implode(',', $p->ekstensi()), 'max:'.$p->maksKb()];
            $nama["berkas.{$p->id}"] = $p->nama;
        }
        $this->validate($aturan, [], $nama);

        $layanan->daftar($m->skripsiAktif, JenisUjian::Sempro, $periode, array_filter($this->berkas));
        $this->form = false;
        $this->reset('berkas');
        session()->flash('status', 'Pendaftaran Seminar Proposal terkirim ke staf prodi.');
    }

    public function batalkan(LayananUjian $layanan): void
    {
        $u = $this->kini($this->mahasiswa());
        abort_unless($u, 404);
        $layanan->batalkan($u);
        session()->flash('status', 'Pendaftaran dibatalkan.');
    }

    public function tandaiNaskah(LayananUjian $layanan): void
    {
        $u = $this->kini($this->mahasiswa());
        abort_unless($u, 404);
        $layanan->tandaiNaskahDiserahkan($u);
    }

    public function kirimRevisi(LayananUjian $layanan): void
    {
        $u = $this->kini($this->mahasiswa());
        abort_unless($u?->dalamRevisi(), 422);
        $this->validate([
            'revisiFile' => ['required', 'file', 'mimes:pdf', 'max:'.((int) pengaturan('penyimpanan.maks_mb', 20) * 1024)],
            'revisiCatatan' => ['nullable', 'string', 'max:2000'],
        ], [], ['revisiFile' => 'naskah revisi']);
        $layanan->unggahRevisi($u, $this->revisiFile, $this->revisiCatatan);
        $this->reset('revisiFile', 'revisiCatatan');
        session()->flash('status', 'Revisi terkirim ke pembimbing dan penguji.');
    }

    public function render(LayananUjian $layanan)
    {
        $m = $this->mahasiswa();
        $s = $m->skripsiAktif;
        $dibuka = Periode::ujianDibuka();
        $kini = $this->kini($m)?->load(['periode', 'dosen.dosen', 'berkas.berkas', 'berkas.persyaratan', 'revisi.berkas']);
        $hambatan = $layanan->hambatanSempro($m, $dibuka);
        $bisaPerbaiki = $kini?->status === StatusUjian::Perbaikan && $dibuka && $kini->periode_id === $dibuka->id;
        $sedangDaftar = $kini && in_array($kini->status, [StatusUjian::Diajukan, StatusUjian::Perbaikan], true);

        return view('livewire.mahasiswa.ujian', [
            'm' => $m,
            's' => $s,
            'kini' => $kini,
            'dibuka' => $dibuka,
            'berikutnya' => $dibuka ?? Periode::ujianBerikutnya(),
            'hambatan' => $hambatan,
            'bisaDaftar' => ! $hambatan && (! $sedangDaftar || $bisaPerbaiki),
            'bisaPerbaiki' => $bisaPerbaiki,
            'syarat' => $s ? $layanan->syarat(JenisUjian::Sempro, $s->jalur) : collect(),
            'cek' => $s ? [
                ['Lulus Ujian Komprehensif', $m->lulusKompre(), null],
                ['SKS lulus minimal '.pengaturan('sempro.sks_min'), (int) $m->sks_lulus >= (int) pengaturan('sempro.sks_min'), $m->sks_lulus.' SKS'],
                ['ACC proposal PU, PP & Koordinator Skripsi', (bool) $layanan->accProposal($s), null],
            ] : [],
            'batasNaskah' => $kini?->jadwal_mulai ? $layanan->batasNaskah($kini) : null,
            'riwayat' => $s ? $s->ujian()->where('jenis', 'sempro')->with('periode')->get() : collect(),
        ]);
    }
}
