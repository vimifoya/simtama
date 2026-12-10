<?php

namespace App\Livewire\Mahasiswa;

use App\Enums\Jalur;
use App\Enums\StatusJudul;
use App\Models\Dosen;
use App\Models\Mahasiswa;
use App\Models\PermohonanAcc;
use App\Services\BebanBimbingan;
use App\Services\LayananBimbingan;
use App\Services\LayananJudul;
use App\Services\PenyimpananBerkas;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Title('Skripsi saya')]
class Skripsi extends Component
{
    use WithFileUploads;

    public bool $form = false;

    public string $judul = '';

    public string $ringkasan = '';

    public string $kbk = '';

    public string $jalur = 'reguler';

    public ?int $usul_pu_id = null;

    public ?int $usul_pp_id = null;

    public string $alasan_usulan = '';

    public $proposal;

    protected function mahasiswa(): Mahasiswa
    {
        return auth()->user()->mahasiswa()->firstOr(fn () => abort(403, 'Akun ini tidak terhubung ke data mahasiswa.'));
    }

    public function mount(): void
    {
        $this->mahasiswa();
    }

    public function buka(LayananJudul $layanan): void
    {
        $m = $this->mahasiswa();
        $revisi = $m->pengajuanJudul()->where('status', StatusJudul::Revisi)->latest()->first();
        abort_if(! $revisi && $layanan->hambatan($m), 422);

        $sumber = $revisi ?? $m->pengajuanJudul()->latest()->first();
        $this->judul = $sumber->judul ?? '';
        $this->ringkasan = $sumber->ringkasan ?? '';
        $this->kbk = $sumber->kbk ?? ($m->kompre()->where('status', 'lulus')->latest()->value('kbk') ?? '');
        $this->jalur = $sumber?->jalur?->value ?? 'reguler';
        $this->usul_pu_id = $sumber?->usul_pu_id;
        $this->usul_pp_id = $sumber?->usul_pp_id;
        $this->alasan_usulan = (string) ($sumber->alasan_usulan ?? '');
        $this->form = true;
    }

    public function kirim(LayananJudul $layanan, PenyimpananBerkas $penyimpanan): void
    {
        $m = $this->mahasiswa();
        $revisi = $m->pengajuanJudul()->where('status', StatusJudul::Revisi)->latest()->first();
        if (! $revisi && ($h = $layanan->hambatan($m))) {
            $this->addError('form', implode(' ', $h));

            return;
        }

        $maks = (int) pengaturan('penyimpanan.maks_mb', 20) * 1024;
        $d = $this->validate([
            'judul' => ['required', 'string', 'min:10', 'max:500'],
            'ringkasan' => ['required', 'string', 'min:30', 'max:3000'],
            'kbk' => ['required', Rule::in(config('simtama.kbk'))],
            'jalur' => ['required', Rule::enum(Jalur::class)],
            'usul_pu_id' => ['nullable', 'integer', 'exists:dosen,id'],
            'usul_pp_id' => ['nullable', 'integer', 'exists:dosen,id', 'different:usul_pu_id'],
            'alasan_usulan' => ['nullable', 'string', 'max:500'],
            'proposal' => ['nullable', 'file', 'mimes:pdf', 'max:'.$maks],
        ], ['usul_pp_id.different' => 'PU dan PP harus dosen yang berbeda.'], [
            'kbk' => 'KBK', 'usul_pu_id' => 'usulan PU', 'usul_pp_id' => 'usulan PP', 'alasan_usulan' => 'alasan usulan', 'proposal' => 'draf proposal',
        ]);

        $data = collect($d)->except('proposal')->map(fn ($v) => $v === '' ? null : $v)->all();
        if ($this->proposal) {
            $data['proposal_id'] = $penyimpanan->simpan($this->proposal, 'judul/'.$m->nim, $m)->id;
        }
        $layanan->ajukan($m, $data, $revisi);

        $this->form = false;
        $this->reset('proposal');
        session()->flash('status', 'Pengajuan judul terkirim ke Koordinator Skripsi.');
    }

    public function render(LayananJudul $layanan, BebanBimbingan $beban)
    {
        $m = $this->mahasiswa();
        $skripsi = $m->skripsiAktif()->with('pembimbingAktif.dosen')->first();
        $pengajuan = $m->pengajuanJudul()->with(['usulPu', 'usulPp', 'proposal', 'pemutus'])->latest()->get();
        $terakhir = $pengajuan->first();

        $pilihanDosen = $this->form
            ? Dosen::query()->aktif()->orderByDesc('homebase')->orderBy('nama')->get()->map(fn (Dosen $d) => [
                'id' => $d->id, 'nama' => $d->nama_lengkap, 'kbk' => $d->kbk, 'homebase' => $d->homebase,
                'pu' => $beban->alasanTidakBisa($d, 'pu'), 'pp' => $beban->alasanTidakBisa($d, 'pp'),
                'beban' => $beban->jumlah($d),
            ])
            : collect();

        return view('livewire.mahasiswa.skripsi', [
            'm' => $m,
            'skripsi' => $skripsi,
            'pengajuan' => $pengajuan,
            'terakhir' => $terakhir,
            'hambatan' => $layanan->hambatan($m),
            'bolehRevisi' => $terakhir?->status === StatusJudul::Revisi,
            'pilihanDosen' => $pilihanDosen,
            'kuota' => $beban->kuota(),
            'logDisetujui' => $skripsi ? app(LayananBimbingan::class)->jumlahDisetujui($skripsi) : 0,
            'minLog' => app(LayananBimbingan::class)->minLog(),
            'accStatus' => $skripsi ? (PermohonanAcc::STATUS[$skripsi->permohonanAcc()->latest()->value('status')][0] ?? null) : null,
            'maksMb' => (int) pengaturan('penyimpanan.maks_mb', 20),
        ]);
    }
}
