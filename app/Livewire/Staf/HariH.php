<?php

namespace App\Livewire\Staf;

use App\Enums\HasilUjian;
use App\Enums\StatusUjian;
use App\Models\KehadiranAudiens;
use App\Models\Ujian;
use App\Models\UjianDosen;
use App\Services\HadirQr;
use App\Services\LayananTasted;
use App\Services\LayananUjian;
use App\Support\BatasUnggah;
use App\Support\KodeQr;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Staf prodi, hari pelaksanaan: kehadiran dosen (kuorum 3 dari 4 luring), daftar hadir audiens,
 * nilai tiap dosen (diisi staf dari lembar penilaian), kunci hasil dengan scan berita acara bertanda tangan,
 * dan keputusan revisi PU/PP atas nama dosen bila diperlukan.
 */
#[Title('Hari pelaksanaan')]
class HariH extends Component
{
    use WithFileUploads;

    public Ujian $ujian;

    public ?int $atasNamaId = null; // ujian_dosen.id

    public ?string $atasNamaAksi = null; // nilai | revisi

    /** @var array<string, mixed> */
    public array $skor = [];

    public string $catatan = '';

    public string $revisiCatatan = '';

    public $bukti = null;

    public string $hasil = '';

    public string $catatanHasil = '';

    public $ba = null;

    /** @var array<int, string|null> ujian_dosen.id => kehadiran */
    public array $hadir = [];

    public string $nim = '';

    public string $tastedNomor = '';

    public function mount(Ujian $ujian): void
    {
        $this->ujian = $ujian;
        $this->hadir = $ujian->dosen()->pluck('kehadiran', 'id')->all();
    }

    public function simpanKehadiran(LayananUjian $layanan): void
    {
        $layanan->catatKehadiran($this->ujian->load('dosen'), $this->hadir);
        $this->ujian->refresh();
        session()->flash('status', $this->ujian->status === StatusUjian::Berlangsung
            ? 'Kuorum terpenuhi. Isi nilai tiap dosen dari lembar penilaian.'
            : 'Kuorum tidak terpenuhi. Mahasiswa diminta daftar ulang bulan berikutnya.');
    }

    protected function dosenUjian(int $id): UjianDosen
    {
        return UjianDosen::query()->where('ujian_id', $this->ujian->id)->with(['ujian.skripsi.mahasiswa', 'dosen'])->findOrFail($id);
    }

    public function bukaAtasNama(string $aksi, int $id): void
    {
        abort_unless(in_array($aksi, ['nilai', 'revisi'], true), 404);
        $d = $this->dosenUjian($id);
        $this->resetValidation();
        $this->reset('bukti', 'revisiCatatan');
        $this->atasNamaAksi = $aksi;
        $this->atasNamaId = $d->id;
        $this->skor = (array) ($d->skor ?? []);
        $this->catatan = (string) $d->catatan;
    }

    public function tutupAtasNama(): void
    {
        $this->reset('atasNamaId', 'atasNamaAksi', 'skor', 'catatan', 'revisiCatatan', 'bukti');
    }

    protected function validasiBukti(): void
    {
        $this->validate(
            ['bukti' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:'.BatasUnggah::kb('bukti_atas_nama')]],
            [], ['bukti' => 'scan lembar bertanda tangan'],
        );
    }

    public function simpanNilaiAtasNama(LayananUjian $layanan): void
    {
        $layanan->nilaiAtasNama($this->dosenUjian($this->atasNamaId), $this->skor, $this->catatan, auth()->user());
        $this->tutupAtasNama();
        $this->ujian->refresh();
        session()->flash('status', 'Nilai disimpan.');
    }

    public function kunciHasil(LayananUjian $layanan): void
    {
        $this->validate([
            'hasil' => ['required', Rule::enum(HasilUjian::class)],
            'catatanHasil' => ['nullable', 'string', 'max:2000'],
            'ba' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:'.BatasUnggah::kb('bukti_atas_nama')],
        ], [], ['hasil' => 'keputusan', 'ba' => 'scan berita acara']);
        $layanan->kunciOlehStaf($this->ujian->load('dosen'), HasilUjian::from($this->hasil), $this->catatanHasil, $this->ba, auth()->user());
        $this->reset('hasil', 'catatanHasil', 'ba');
        $this->ujian->refresh();
        session()->flash('status', 'Hasil dikunci. Mahasiswa diberi tahu dan revisi dikirim ke PU & PP.');
    }

    public function simpanRevisiAtasNama(bool $setuju, LayananUjian $layanan): void
    {
        $this->validasiBukti();
        $layanan->revisiAtasNama($this->dosenUjian($this->atasNamaId), $setuju, $this->revisiCatatan, $this->bukti, auth()->user());
        $this->tutupAtasNama();
        $this->ujian->refresh();
        session()->flash('status', $setuju ? 'Persetujuan revisi dicatat atas nama dosen.' : 'Catatan revisi dikirim ke mahasiswa atas nama dosen.');
    }

    public function tambah(LayananUjian $layanan): void
    {
        $this->validate(['nim' => ['required', 'string', 'max:20']], [], ['nim' => 'NPM']);
        $k = $layanan->tambahAudiens($this->ujian, $this->nim, auth()->user());
        $this->reset('nim');
        $this->dispatch('audiens-ditambah');
        if (! $k->wasRecentlyCreated) {
            $this->addError('nim', $k->mahasiswa->nama.' sudah tercatat.');
        }
    }

    public function aturQr(bool $aktif, HadirQr $qr): void
    {
        $this->resetErrorBag();
        $qr->atur($this->ujian, $aktif);
        $this->ujian->refresh();
    }

    public function hapus(int $id): void
    {
        abort_unless(in_array($this->ujian->status, [StatusUjian::Dijadwalkan, StatusUjian::Berlangsung], true), 422);
        KehadiranAudiens::query()->where('ujian_id', $this->ujian->id)->whereKey($id)->delete();
    }

    // ------------------------------------------------ TASTED (sistem kampus)

    public function catatTasted(LayananTasted $t): void
    {
        $this->validate(['tastedNomor' => ['nullable', 'string', 'max:64']], [], ['tastedNomor' => 'nomor BA']);
        $t->catat($this->ujian, auth()->user(), $this->tastedNomor ?: null);
        $this->reset('tastedNomor');
        $this->ujian->refresh();
        session()->flash('status', 'Ditandai sudah dicatat di TASTED.');
    }

    public function batalTasted(LayananTasted $t): void
    {
        $t->batal($this->ujian, auth()->user());
        $this->ujian->refresh();
    }

    public function catatNilaiTasted(LayananTasted $t): void
    {
        $t->catatNilaiUjian($this->ujian, auth()->user());
        $this->ujian->refresh();
        session()->flash('status', 'Nilai ditandai sudah dicatat di TASTED.');
    }

    public function render(LayananUjian $layanan)
    {
        $this->ujian->load(['skripsi.mahasiswa', 'dosen.dosen.user', 'dosen.buktiRevisi', 'periode', 'baScan']);
        $terpilih = $this->atasNamaId ? $this->ujian->dosen->firstWhere('id', $this->atasNamaId) : null;

        return view('livewire.staf.hari-h', [
            'u' => $this->ujian,
            'audiens' => $this->ujian->audiens()->with('mahasiswa')->latest('id')->get(),
            'komposisi' => $layanan->komposisiAudiens($this->ujian),
            'hambatanKunci' => $layanan->hambatanKunci($this->ujian),
            'qr' => $this->dataQr(),
            'layanan' => $layanan,
            'terpilih' => $terpilih,
            'rubrik' => $terpilih && $this->atasNamaAksi === 'nilai' ? $layanan->rubrikUjian($this->ujian) : [],
            'rubrikArtikel' => $terpilih && $this->atasNamaAksi === 'nilai' ? $layanan->rubrikArtikel($this->ujian) : [],
            'tasted' => $this->ujian->statusTasted(),
            'dataTasted' => LayananTasted::aktif() && $this->ujian->jadwal_mulai ? app(LayananTasted::class)->data($this->ujian) : [],
            'nilaiTasted' => LayananTasted::catatNilai() && $this->ujian->dikunci_at && $this->ujian->tasted_at ? app(LayananTasted::class)->dataNilai($this->ujian) : [],
        ]);
    }

    /** @return array{izin: bool, hambatan: list<string>, detik: int, gambar: ?string, url: ?string, jumlah: int} */
    protected function dataQr(): array
    {
        $qr = app(HadirQr::class);
        $u = $this->ujian;
        $url = $u->qr_aktif ? $qr->url($u) : null;

        return [
            'izin' => $qr->diizinkan(), 'hambatan' => $qr->hambatan($u), 'detik' => $qr->detik(),
            'url' => $url, 'gambar' => $url ? KodeQr::dataUri($url, 8) : null,
            'jumlah' => $u->audiens()->where('metode', 'qr')->count(),
        ];
    }
}
