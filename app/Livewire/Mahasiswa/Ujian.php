<?php

namespace App\Livewire\Mahasiswa;

use App\Enums\JenisUjian;
use App\Enums\StatusUjian;
use App\Enums\TahapSkripsi;
use App\Models\Mahasiswa;
use App\Models\Periode;
use App\Models\Ujian as UjianModel;
use App\Services\LayananKelulusan;
use App\Services\LayananUjian;
use App\Support\BatasUnggah;
use App\Support\SyaratAlur;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Mahasiswa: daftar seminar/sidang sesuai tahap (Sempro → Semhas → Sidang), unggah syarat, jadwal,
 * hasil, revisi, lalu administrasi akhir sampai kelulusan disahkan.
 */
#[Title('Seminar & sidang')]
class Ujian extends Component
{
    use WithFileUploads;

    public bool $form = false;

    /** @var array<int, mixed> persyaratan_id => upload */
    public array $berkas = [];

    public $revisiFile;

    public string $revisiCatatan = '';

    /** Khusus sidang. */
    public $toefl = '';

    public $turnitin = '';

    public bool $formAkhir = false;

    public string $abstrak = '';

    public function updatedFormAkhir(bool $buka): void
    {
        if ($buka) {
            $this->abstrak = (string) $this->mahasiswa()->skripsiAktif?->abstrak;
        }
    }

    /** @var array<int, mixed> persyaratan_id => upload (administrasi akhir) */
    public array $akhir = [];

    protected function mahasiswa(): Mahasiswa
    {
        return auth()->user()->mahasiswa()->with('skripsiAktif.pembimbingAktif')->firstOr(fn () => abort(403, 'Akun ini tidak terhubung ke data mahasiswa.'));
    }

    public function mount(): void
    {
        $this->mahasiswa();
    }

    protected function jenis(Mahasiswa $m): JenisUjian
    {
        return $m->skripsiAktif ? app(LayananUjian::class)->jenisUntuk($m->skripsiAktif) : JenisUjian::Sempro;
    }

    protected function kini(Mahasiswa $m): ?UjianModel
    {
        $s = $m->skripsiAktif;
        if (! $s) {
            return null;
        }
        $semua = $s->ujian()->where('jenis', $this->jenis($m)->value)->get();

        return $semua->first(fn ($u) => $u->status->berjalan() || $u->dalamRevisi()) ?? $semua->first();
    }

    public function buka(LayananUjian $layanan): void
    {
        $m = $this->mahasiswa();
        abort_if($layanan->hambatan($m, $this->jenis($m), Periode::untukPendaftar('ujian', $this->kini($m), $this->jenis($m))), 422);
        $this->reset('berkas');
        $kini = $this->kini($m);
        $this->toefl = (string) ($kini?->skor_toefl ?? '');
        $this->turnitin = (string) ($kini?->persen_turnitin ?? '');
        $this->resetErrorBag();
        $this->form = true;
    }

    public function kirim(LayananUjian $layanan): void
    {
        $m = $this->mahasiswa();
        $periode = Periode::untukPendaftar('ujian', $this->kini($m), $this->jenis($m));
        $jenis = $this->jenis($m);
        if ($h = $layanan->hambatan($m, $jenis, $periode)) {
            $this->addError('form', implode(' ', $h));

            return;
        }

        $aturan = $nama = [];
        foreach ($layanan->syarat($jenis, $m->skripsiAktif->jalur, $m->skripsiAktif) as $p) {
            $aturan["berkas.{$p->id}"] = ['nullable', 'file', 'mimes:'.implode(',', $p->ekstensi()), 'max:'.$p->maksKb()];
            $nama["berkas.{$p->id}"] = $p->nama;
        }
        $this->validate($aturan, [], $nama);

        $data = $jenis === JenisUjian::Sidang ? ['skor_toefl' => $this->toefl, 'persen_turnitin' => $this->turnitin] : [];
        $layanan->daftar($m->skripsiAktif, $jenis, $periode, array_filter($this->berkas), $data);
        $this->form = false;
        $this->reset('berkas');
        session()->flash('status', "Pendaftaran {$jenis->label()} terkirim ke staf prodi.");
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
            'revisiFile' => ['required', 'file', 'mimes:pdf', 'max:'.BatasUnggah::kb('revisi_ujian')],
            'revisiCatatan' => ['nullable', 'string', 'max:2000'],
        ], [], ['revisiFile' => 'naskah revisi']);
        $layanan->unggahRevisi($u, $this->revisiFile, $this->revisiCatatan);
        $this->reset('revisiFile', 'revisiCatatan');
        session()->flash('status', 'Revisi terkirim ke pembimbing dan penguji.');
    }

    public function kirimAkhir(LayananKelulusan $kelulusan): void
    {
        $s = $this->mahasiswa()->skripsiAktif;
        abort_unless($s, 404);
        $aturan = $nama = [];
        foreach ($kelulusan->syarat($s) as $p) {
            $aturan["akhir.{$p->id}"] = ['nullable', 'file', 'mimes:'.implode(',', $p->ekstensi()), 'max:'.$p->maksKb()];
            $nama["akhir.{$p->id}"] = $p->nama;
        }
        $aturan['abstrak'] = ['nullable', 'string', 'max:5000'];
        $this->validate($aturan, [], $nama);
        try {
            $kelulusan->ajukan($s, array_filter($this->akhir));
            $s->update(['abstrak' => trim($this->abstrak) ?: null]);
        } catch (ValidationException $e) {
            throw ValidationException::withMessages(collect($e->errors())->mapWithKeys(fn ($v, $k) => [str_replace('berkas.', 'akhir.', $k) => $v])->all());
        }
        $this->reset('akhir', 'formAkhir');
        session()->flash('status', 'Berkas administrasi akhir terkirim ke staf prodi.');
    }

    public function render(LayananUjian $layanan, LayananKelulusan $kelulusan)
    {
        $m = $this->mahasiswa();
        $s = $m->skripsiAktif;
        $jenis = $this->jenis($m);
        $kini = $this->kini($m)?->load(['periode', 'dosen.dosen', 'berkas.berkas', 'berkas.persyaratan', 'revisi.berkas']);
        $dibuka = Periode::untukPendaftar('ujian', $kini, $jenis);
        $hambatan = $layanan->hambatan($m, $jenis, $dibuka);
        $tahapAkhir = $s && in_array($s->tahap, [TahapSkripsi::RevisiAkhir, TahapSkripsi::Lulus], true);
        $bisaPerbaiki = $kini?->status === StatusUjian::Perbaikan && $dibuka && $kini->periode_id === $dibuka->id;
        $sedangDaftar = $kini && in_array($kini->status, [StatusUjian::Diajukan, StatusUjian::Perbaikan], true);
        $syarat = $s ? $layanan->syarat($jenis, $s->jalur, $s) : collect();

        return view('livewire.mahasiswa.ujian', [
            'm' => $m,
            's' => $s,
            'kini' => $kini,
            'dibuka' => $dibuka,
            'berikutnya' => $dibuka ?? Periode::ujianBerikutnya($jenis),
            'hambatan' => $hambatan,
            'bisaDaftar' => ! $hambatan && (! $sedangDaftar || $bisaPerbaiki),
            'bisaPerbaiki' => $bisaPerbaiki,
            'jenis' => $jenis,
            'toeflMin' => SyaratAlur::nilai('toefl', 'sidang', SyaratAlur::kelompok($m, $s)),
            'turnitinMaks' => SyaratAlur::nilai('turnitin', 'sidang', SyaratAlur::kelompok($m, $s)),
            'syarat' => $syarat,
            'tersimpan' => $this->form ? $layanan->berkasTersimpan($m, $syarat, $kini) : collect(),
            'cek' => $layanan->cek($m, $jenis),
            'batasWaktu' => $s && ! $layanan->lulus($s, $jenis) ? $layanan->batasWaktu($s, $jenis) : null,
            'batasNaskah' => $kini?->jadwal_mulai ? $layanan->batasNaskah($kini) : null,
            'riwayat' => $s ? $s->ujian()->with('periode')->get() : collect(),
            'tahapAkhir' => $tahapAkhir,
            'syaratAkhir' => $tahapAkhir ? $kelulusan->syarat($s) : collect(),
            'berkasAkhir' => $tahapAkhir ? $s->berkasAkhir()->with('berkas')->get()->keyBy('persyaratan_id') : collect(),
            'rincian' => $tahapAkhir ? ($s->rincian_nilai ?? $kelulusan->rincian($s)) : null,
        ])->title($jenis->label());
    }
}
