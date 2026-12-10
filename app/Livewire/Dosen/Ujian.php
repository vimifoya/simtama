<?php

namespace App\Livewire\Dosen;

use App\Enums\HasilUjian;
use App\Enums\StatusUjian;
use App\Models\Dosen;
use App\Models\DosenTidakTersedia;
use App\Models\UjianDosen;
use App\Services\LayananArtikel;
use App\Services\LayananUjian;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/** Dosen (PU/PP/penguji): jadwal, konfirmasi naskah, nilai rubrik, kunci keputusan (ketua), revisi, ketersediaan. */
#[Title('Seminar & ujian')]
class Ujian extends Component
{
    #[Url]
    public string $tab = 'aktif';

    public ?string $aksi = null; // nilai | kunci | revisi

    public ?int $pilihId = null; // ujian_dosen.id

    /** @var array<string, mixed> */
    public array $skor = [];

    public string $catatan = '';

    public string $hasil = '';

    public string $tglTidak = '';

    public string $sesiTidak = '';

    public string $ketTidak = '';

    protected function dosen(): Dosen
    {
        return auth()->user()->dosen ?? abort(403, 'Akun ini tidak terhubung ke data dosen.');
    }

    public function mount(): void
    {
        $this->dosen();
    }

    protected function milikSaya(int $id): UjianDosen
    {
        return UjianDosen::query()->where('dosen_id', $this->dosen()->id)->with(['ujian.dosen.dosen', 'ujian.skripsi.mahasiswa', 'dosen'])->findOrFail($id);
    }

    public function buka(string $aksi, int $id): void
    {
        $ud = $this->milikSaya($id);
        $this->resetValidation();
        $this->aksi = $aksi;
        $this->pilihId = $id;
        $this->skor = (array) ($ud->skor ?? []);
        // Sidang publikasi: indikator peringkat jurnal (Lamp. 30) diisi awal dari peringkat artikel yang diterima.
        if ($aksi === 'nilai' && ! isset($this->skor['a_peringkat']) && app(LayananUjian::class)->rubrikArtikel($ud->ujian)) {
            $skor = app(LayananArtikel::class)->diterima($ud->ujian->skripsi)?->skorPeringkat();
            if ($skor !== null) {
                $this->skor['a_peringkat'] = $skor;
            }
        }
        $this->catatan = $aksi === 'nilai' ? (string) $ud->catatan : ($aksi === 'kunci' ? (string) $ud->ujian->catatan : '');
        $this->hasil = '';
    }

    public function tutup(): void
    {
        $this->reset('aksi', 'pilihId', 'skor', 'catatan', 'hasil');
    }

    public function naskah(int $id, LayananUjian $layanan): void
    {
        $layanan->konfirmasiNaskah($this->milikSaya($id));
    }

    public function simpanNilai(LayananUjian $layanan): void
    {
        $layanan->nilai($this->milikSaya($this->pilihId), $this->skor, $this->catatan);
        $this->tutup();
        session()->flash('status', 'Nilai disimpan.');
    }

    public function kunci(LayananUjian $layanan): void
    {
        $ud = $this->milikSaya($this->pilihId);
        abort_unless($ud->peran === 'ketua', 403);
        $this->validate(['hasil' => ['required', Rule::enum(HasilUjian::class)], 'catatan' => ['nullable', 'string', 'max:2000']], [], ['hasil' => 'keputusan']);
        $layanan->kunci($ud->ujian, HasilUjian::from($this->hasil), $this->catatan);
        $this->tutup();
        session()->flash('status', 'Keputusan dikunci. Berita acara terbit dan mahasiswa diberi tahu.');
    }

    public function putuskanRevisi(bool $setuju, LayananUjian $layanan): void
    {
        $this->resetErrorBag();
        try {
            $layanan->putuskanRevisi($this->milikSaya($this->pilihId), $setuju, $this->catatan);
        } catch (ValidationException $e) {
            $this->addError('catatan', $e->validator->errors()->first());

            return;
        }
        $this->tutup();
        session()->flash('status', $setuju ? 'Revisi disetujui.' : 'Catatan revisi dikirim ke mahasiswa.');
    }

    public function tambahTidak(): void
    {
        $this->validate([
            'tglTidak' => ['required', 'date', 'after_or_equal:today'],
            'sesiTidak' => ['nullable', Rule::in(array_keys(DosenTidakTersedia::SESI))],
            'ketTidak' => ['nullable', 'string', 'max:150'],
        ], [], ['tglTidak' => 'tanggal']);
        DosenTidakTersedia::query()->updateOrCreate(
            ['dosen_id' => $this->dosen()->id, 'tanggal' => $this->tglTidak, 'sesi' => $this->sesiTidak ?: null],
            ['keterangan' => $this->ketTidak ?: null],
        );
        $this->reset('tglTidak', 'sesiTidak', 'ketTidak');
    }

    public function hapusTidak(int $id): void
    {
        DosenTidakTersedia::query()->where('dosen_id', $this->dosen()->id)->whereKey($id)->delete();
    }

    public function render(LayananUjian $layanan)
    {
        $d = $this->dosen();
        $aktif = [StatusUjian::Terverifikasi, StatusUjian::PengujiDitetapkan, StatusUjian::Dijadwalkan, StatusUjian::Berlangsung, StatusUjian::Selesai];
        $rows = UjianDosen::query()->where('dosen_id', $d->id)
            ->whereHas('ujian', fn ($q) => $this->tab === 'aktif'
                ? $q->whereIn('status', $aktif)->where(fn ($w) => $w->where('status', '!=', StatusUjian::Selesai->value)->orWhere('hasil', '!=', HasilUjian::Ulang->value))
                : $q->where(fn ($g) => $g->whereNotIn('status', $aktif)->orWhere(fn ($w) => $w->where('status', StatusUjian::Selesai->value)->where('hasil', HasilUjian::Ulang->value))))
            ->with(['ujian.skripsi.mahasiswa', 'ujian.dosen.dosen', 'ujian.revisi.berkas', 'ujian.periode'])
            ->get()->sortBy(fn ($ud) => $ud->ujian->jadwal_mulai?->timestamp ?? PHP_INT_MAX)->values();

        $terpilih = $this->pilihId ? $this->milikSaya($this->pilihId) : null;

        return view('livewire.dosen.ujian', [
            'rows' => $rows,
            'terpilih' => $terpilih,
            'rubrik' => $terpilih ? $layanan->rubrik($terpilih->ujian->jenis) : [],
            'rubrikArtikel' => $terpilih ? $layanan->rubrikArtikel($terpilih->ujian) : [],
            'artikel' => $terpilih && $layanan->rubrikArtikel($terpilih->ujian) ? app(LayananArtikel::class)->diterima($terpilih->ujian->skripsi)?->load('loa') : null,
            'hambatanKunci' => $terpilih && $this->aksi === 'kunci' ? $layanan->hambatanKunci($terpilih->ujian) : [],
            'tidak' => DosenTidakTersedia::query()->where('dosen_id', $d->id)->whereDate('tanggal', '>=', today())->orderBy('tanggal')->get(),
            'layanan' => $layanan,
        ]);
    }
}
