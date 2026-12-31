<?php

namespace App\Livewire\Mahasiswa;

use App\Enums\StatusKompre;
use App\Models\KomprePendaftaran;
use App\Models\Mahasiswa;
use App\Models\Periode;
use App\Services\LayananAkademik;
use App\Services\LayananKompre;
use App\Services\PenyimpananBerkas;
use App\Support\BatasUnggah;
use App\Support\SyaratAlur;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Title('Ujian Komprehensif')]
class Kompre extends Component
{
    use WithFileUploads;

    public bool $form = false;

    public string $kbk = '';

    public string $tema = '';

    public string $fokus = '';

    public bool $pernyataan = false;

    public $transkrip;

    protected function mahasiswa(): Mahasiswa
    {
        return auth()->user()->mahasiswa()->with('dosenPa')->firstOr(fn () => abort(403, 'Akun ini tidak terhubung ke data mahasiswa.'));
    }

    public function mount(): void
    {
        $this->mahasiswa();
    }

    /** Periode formulir: pendaftaran yang sedang diperbaiki tetap diproses walau pendaftaran baru ditutup. */
    protected function periodeFormulir(Mahasiswa $m): ?Periode
    {
        return Periode::untukPendaftar('kompre', $m->kompre()->with('periode')->where('status', StatusKompre::Perbaikan)->latest('id')->first());
    }

    public function buka(): void
    {
        $m = $this->mahasiswa();
        $periode = $this->periodeFormulir($m);
        abort_if(app(LayananKompre::class)->hambatan($m, $periode), 422);

        $ada = $m->kompre()->where('periode_id', $periode->id)->first();
        $this->kbk = $ada->kbk ?? ($m->kompre()->latest()->value('kbk') ?? '');
        $this->tema = $ada->tema ?? '';
        $this->fokus = (string) ($ada->fokus ?? '');
        $this->pernyataan = (bool) ($ada->pernyataan_tanpa_de ?? false);
        $this->transkrip = null;
        $this->form = true;
    }

    public function kirim(LayananKompre $layanan, PenyimpananBerkas $penyimpanan): void
    {
        $m = $this->mahasiswa();
        $periode = $this->periodeFormulir($m);
        if ($h = $layanan->hambatan($m, $periode)) {
            $this->addError('form', implode(' ', $h));

            return;
        }
        $ada = $m->kompre()->where('periode_id', $periode->id)->first();
        abort_if($ada && $ada->status !== StatusKompre::Perbaikan, 422);

        $maks = BatasUnggah::kb('transkrip_kompre');
        $d = $this->validate([
            'kbk' => ['required', Rule::in(pengaturan('kbk.daftar'))],
            'tema' => ['required', 'string', 'max:255'],
            'fokus' => ['nullable', 'string', 'max:1000'],
            'pernyataan' => ['accepted'],
            'transkrip' => [$ada?->transkrip_id ? 'nullable' : 'required', 'file', 'mimes:pdf', 'max:'.$maks],
        ], ['pernyataan.accepted' => 'Centang pernyataan ini untuk melanjutkan.'], ['kbk' => 'KBK', 'tema' => 'tema skripsi', 'transkrip' => 'transkrip/KHS']);

        DB::transaction(function () use ($m, $periode, $d, $layanan, $penyimpanan, $ada) {
            $data = ['kbk' => $d['kbk'], 'tema' => $d['tema'], 'fokus' => $d['fokus'] ?: null, 'pernyataan_tanpa_de' => true];
            if ($this->transkrip) {
                $data['transkrip_id'] = $penyimpanan->simpan($this->transkrip, 'kompre/'.$m->nim, $m)->id;
            }
            $layanan->daftar($m, $periode, $data);
            if ($this->transkrip && $ada?->transkrip) {
                $penyimpanan->hapus($ada->transkrip);
            }
        });

        $this->form = false;
        $this->reset('transkrip');
        session()->flash('status', 'Pendaftaran Kompre terkirim.');
    }

    public function render(LayananKompre $layanan)
    {
        $m = $this->mahasiswa();
        $dibuka = $this->periodeFormulir($m);
        $riwayat = $m->kompre()->with(['periode', 'penguji', 'transkrip'])->orderByDesc('periode_id')->get();
        $kini = $riwayat->first(fn (KomprePendaftaran $k) => $k->status->berjalan()) ?? $riwayat->first();
        $hambatan = $layanan->hambatan($m, $dibuka);
        $kelompok = SyaratAlur::kelompok($m);
        $sks = SyaratAlur::nilai('sks', 'kompre', $kelompok);
        $ipk = SyaratAlur::nilai('ipk', 'kompre', $kelompok);
        $bisaPerbaiki = $kini && $kini->status === StatusKompre::Perbaikan && $dibuka && $kini->periode_id === $dibuka->id;

        return view('livewire.mahasiswa.kompre', [
            'm' => $m,
            'dibuka' => $dibuka,
            'berikutnya' => $dibuka ?? Periode::kompreBerikutnya(),
            'riwayat' => $riwayat,
            'kini' => $kini,
            'hambatan' => $hambatan,
            'bisaDaftar' => ! $hambatan && (! $kini || $kini->periode_id !== $dibuka?->id || $bisaPerbaiki),
            'bisaPerbaiki' => $bisaPerbaiki,
            'syarat' => array_values(array_filter([
                SyaratAlur::nilai('akademik', 'kompre', $kelompok) ? app(LayananAkademik::class)->cek($m) : null,
                $sks ? ['SKS lulus minimal '.$sks, $m->sks_lulus >= $sks, $m->sks_lulus.' SKS'] : null,
                ! $ipk ? null : ['IPK minimal '.number_format($ipk, 2), $m->ipk === null || (float) $m->ipk >= $ipk, $m->ipk ? number_format((float) $m->ipk, 2) : 'belum diisi'],
                ['Dosen PA (menyetujui form)', (bool) $m->dosenPa, $m->dosenPa?->nama_lengkap ?? 'PA belum ditetapkan'],
            ])),
            'maksMb' => BatasUnggah::mb('transkrip_kompre'),
        ]);
    }
}
