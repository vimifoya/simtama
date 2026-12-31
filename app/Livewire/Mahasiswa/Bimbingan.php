<?php

namespace App\Livewire\Mahasiswa;

use App\Enums\FaseBimbingan;
use App\Models\Dosen;
use App\Models\PermohonanAcc;
use App\Models\Skripsi;
use App\Services\LayananBimbingan;
use App\Services\PenyimpananBerkas;
use App\Support\BatasUnggah;
use App\Support\RantaiPersetujuan;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Title('Bimbingan')]
class Bimbingan extends Component
{
    use WithFileUploads;

    #[Url]
    public string $fase = '';

    public bool $form = false;

    public ?int $dosenId = null;

    public string $tanggal = '';

    public string $topik = '';

    public string $uraian = '';

    public $berkas;

    public bool $formAcc = false;

    public $naskah;

    public string $catatanAcc = '';

    protected function skripsi(): Skripsi
    {
        $m = auth()->user()->mahasiswa()->firstOr(fn () => abort(403, 'Akun ini tidak terhubung ke data mahasiswa.'));

        return $m->skripsiAktif()->with(['pembimbingAktif.dosen', 'mahasiswa'])->firstOr(fn () => abort(403, 'Belum ada judul skripsi yang disetujui.'));
    }

    public function mount(): void
    {
        $this->skripsi();
    }

    public function baru(): void
    {
        $this->resetValidation();
        $this->reset('dosenId', 'topik', 'uraian', 'berkas');
        $this->tanggal = today()->toDateString();
        $this->form = true;
    }

    public function simpan(LayananBimbingan $layanan, PenyimpananBerkas $penyimpanan): void
    {
        $s = $this->skripsi();
        $maks = BatasUnggah::kb('log_bimbingan');
        $d = $this->validate([
            'dosenId' => ['required', 'integer'],
            'tanggal' => ['required', 'date', 'before_or_equal:today'],
            'topik' => ['required', 'string', 'max:255'],
            'uraian' => ['nullable', 'string', 'max:3000'],
            'berkas' => ['nullable', 'file', 'max:'.$maks, 'mimes:pdf,doc,docx,ppt,pptx,zip,png,jpg,jpeg'],
        ], [], ['dosenId' => 'pembimbing', 'topik' => 'topik bimbingan']);

        $data = ['tanggal' => $d['tanggal'], 'topik' => $d['topik'], 'uraian' => $d['uraian'] ?: null];
        if ($this->berkas) {
            $data['berkas_id'] = $penyimpanan->simpan($this->berkas, 'bimbingan/'.$s->mahasiswa->nim, $s)->id;
        }
        $layanan->catat($s, Dosen::findOrFail($d['dosenId']), $data);

        $this->form = false;
        $this->reset('berkas');
        session()->flash('status', 'Log bimbingan terkirim ke pembimbing.');
    }

    public function hapus(int $id): void
    {
        $log = $this->skripsi()->log()->where('status', 'menunggu')->findOrFail($id);
        $log->delete();
    }

    public function ajukanAcc(LayananBimbingan $layanan, PenyimpananBerkas $penyimpanan): void
    {
        $s = $this->skripsi();
        $maks = BatasUnggah::kb('naskah_acc');
        $this->validate(['naskah' => ['required', 'file', 'mimes:pdf', 'max:'.$maks], 'catatanAcc' => ['nullable', 'string', 'max:500']], [], ['naskah' => 'naskah']);
        $berkas = $penyimpanan->simpan($this->naskah, 'acc/'.$s->mahasiswa->nim, $s);
        $p = $layanan->ajukanAcc($s, $berkas->id, $this->catatanAcc);
        $this->reset('formAcc', 'naskah', 'catatanAcc');
        session()->flash('status', 'Permohonan '.lcfirst($p->aturan()['judul']).' terkirim. Disetujui '.RantaiPersetujuan::teks($p->jenis).'.');
    }

    public function render(LayananBimbingan $layanan)
    {
        $s = $this->skripsi();
        $faseAktif = $s->faseBimbingan();
        $fase = FaseBimbingan::tryFrom($this->fase) ?? $faseAktif;

        $logs = $s->log()->with(['dosen', 'berkas'])->where('fase', $fase->value)->orderByDesc('tanggal')->orderByDesc('id')->get();
        // Kartu persetujuan mengikuti tahap; bila tahap ini tidak butuh persetujuan, tampilkan yang terakhir.
        $jenis = $layanan->jenisAcc($s) ?? $s->permohonanAcc()->whereNotIn('jenis', PermohonanAcc::PERUBAHAN)->latest('id')->value('jenis') ?? 'acc_proposal';
        $acc = $s->permohonanAcc()->with(['persetujuan.dosen', 'persetujuan.pemutus', 'berkas'])->where('jenis', $jenis)->latest()->get();

        return view('livewire.mahasiswa.bimbingan', [
            's' => $s,
            'faseLihat' => $fase,
            'faseAktif' => $faseAktif,
            'logs' => $logs,
            'disetujui' => $logs->where('status', 'disetujui')->count(),
            'perDosen' => $logs->where('status', 'disetujui')->countBy('dosen_id'),
            'min' => $layanan->minLog($s, $jenis),
            'acc' => $acc->first(),
            'riwayatAcc' => $acc->skip(1),
            'hambatanAcc' => $layanan->hambatanAcc($s, $jenis),
            'aturanAcc' => PermohonanAcc::ATURAN[$jenis],
            'rantaiAcc' => RantaiPersetujuan::teks($jenis),
            'maksMb' => BatasUnggah::mb('log_bimbingan'),
            'maksAcc' => BatasUnggah::mb('naskah_acc'),
        ]);
    }
}
