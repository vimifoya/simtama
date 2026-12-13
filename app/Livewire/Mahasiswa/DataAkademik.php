<?php

namespace App\Livewire\Mahasiswa;

use App\Models\Mahasiswa;
use App\Services\LayananAkademik;
use App\Services\PenyimpananBerkas;
use App\Support\BatasUnggah;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

/** Mahasiswa mengisi SKS, IPK, nilai D/E + transkrip; disahkan Dosen PA. Transisi: khusus pembaruan dari angka riwayat. */
#[Title('Data akademik')]
class DataAkademik extends Component
{
    use WithFileUploads;

    public bool $form = false;

    public ?int $sks_lulus = null;

    public string $ipk = '';

    public string $ada_de = '0';

    public $transkrip;

    protected function mahasiswa(): Mahasiswa
    {
        return auth()->user()->mahasiswa()->with('dosenPa')->firstOr(fn () => abort(403, 'Akun ini tidak terhubung ke data mahasiswa.'));
    }

    public function mount(LayananAkademik $layanan): void
    {
        abort_unless($layanan->bisaPerbarui($this->mahasiswa()), 404);
    }

    public function buka(LayananAkademik $layanan): void
    {
        $m = $this->mahasiswa();
        $dasar = $layanan->menunggu($m) ?? $layanan->terakhirSah($m);
        $this->sks_lulus = $dasar?->sks_lulus ?? ($m->sks_lulus ?: null);
        $this->ipk = $dasar ? number_format((float) $dasar->ipk, 2) : ($m->ipk !== null ? number_format((float) $m->ipk, 2) : '');
        $this->ada_de = $dasar?->ada_de ? '1' : '0';
        $this->transkrip = null;
        $this->resetErrorBag();
        $this->form = true;
    }

    public function kirim(LayananAkademik $layanan, PenyimpananBerkas $penyimpanan): void
    {
        $m = $this->mahasiswa();
        $this->ipk = str_replace(',', '.', $this->ipk);
        $menunggu = $layanan->menunggu($m);
        $d = $this->validate([
            'sks_lulus' => ['required', 'integer', 'between:0,200'],
            'ipk' => ['required', 'numeric', 'between:0,4'],
            'ada_de' => ['required', 'in:0,1'],
            'transkrip' => [$menunggu?->transkrip_id ? 'nullable' : 'required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:'.BatasUnggah::kb('transkrip_kompre')],
        ], [], ['sks_lulus' => 'SKS lulus', 'ipk' => 'IPK', 'ada_de' => 'nilai D/E', 'transkrip' => 'transkrip/KHS']);

        $berkas = $this->transkrip ? $penyimpanan->simpan($this->transkrip, 'akademik/'.$m->nim, $m) : null;
        $layanan->ajukan($m, $d, $berkas);

        $this->form = false;
        $this->reset('transkrip');
        session()->flash('status', $m->dosenPa ? 'Data akademik terkirim ke Dosen PA.' : 'Data akademik terkirim.');
    }

    public function render(LayananAkademik $layanan)
    {
        $m = $this->mahasiswa();
        $menunggu = $layanan->menunggu($m)?->load('transkrip');
        $terakhir = $m->dataAkademik()->where('status', '!=', 'diganti')->latest('id')->first();
        $sah = $layanan->terakhirSah($m);
        $transisi = ! $layanan->berlaku($m);
        // Transisi tanpa pembaruan sah: angka dari riwayat transisi menjadi data sah terakhir.
        if ($transisi && ! $sah && $m->sks_lulus !== null) {
            $sah = new \App\Models\DataAkademik(['sks_lulus' => $m->sks_lulus, 'ipk' => $m->ipk ?? 0, 'ada_de' => (bool) $m->ada_de, 'status' => 'sah']);
        }

        return view('livewire.mahasiswa.data-akademik', [
            'm' => $m,
            'menunggu' => $menunggu,
            'sah' => $sah,
            'transisi' => $transisi,
            'ditolak' => $terakhir?->status === 'ditolak' ? $terakhir : null,
            'hambatan' => $layanan->hambatan($m),
            'riwayat' => $m->dataAkademik()->with(['transkrip', 'pemutus'])->where('status', '!=', 'diganti')->latest('id')->get(),
            'batas' => $menunggu ? $layanan->batasPa($menunggu) : null,
            'maksMb' => BatasUnggah::mb('transkrip_kompre'),
        ]);
    }
}
