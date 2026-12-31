<?php

namespace App\Livewire\LaporanMasalah;

use App\Models\LaporanMasalah;
use App\Services\LayananLaporanMasalah;
use App\Support\BatasUnggah;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;

/** Laporkan masalah sistem + Laporanku (semua pemilik akun). */
#[Title('Laporan masalah sistem')]
class Index extends Component
{
    use WithFileUploads;

    #[Url]
    public bool $baru = false;

    #[Url]
    public ?int $buka = null;

    #[Url(except: '')]
    public string $dari = '';

    public string $jenis = '';

    public string $isi = '';

    public string $langkah = '';

    /** @var array<int, mixed> */
    public array $tangkapan = [];

    /** @var array<int, mixed> unggahan baru (pilih berkas / tempel), digabung ke */
    public array $unggahan = [];

    /** Diisi browser: ukuran layar, aplikasi terpasang, dsb. */
    public array $perangkat = [];

    public string $balasan = '';

    public string $catatan = '';

    public bool $belum = false;

    public function mount(): void
    {
        $this->jenis = LayananLaporanMasalah::jenis()[0];
        if (! LaporanMasalah::query()->where('user_id', auth()->id())->exists()) {
            $this->baru = true;
        }
        if ($this->buka && ! LaporanMasalah::query()->where('user_id', auth()->id())->whereKey($this->buka)->exists()) {
            $this->buka = null;
        }
    }

    public function hapusTangkapan(int $i): void
    {
        unset($this->tangkapan[$i]);
        $this->tangkapan = array_values($this->tangkapan);
    }

    public function updatedUnggahan(): void
    {
        $this->validate(['unggahan.*' => ['image', 'max:'.BatasUnggah::kb('laporan_masalah')]], [], ['unggahan.*' => 'tangkapan layar']);
        $this->tangkapan = array_slice(array_values(array_filter(array_merge($this->tangkapan, $this->unggahan))), 0, LayananLaporanMasalah::MAKS_LAMPIRAN);
        $this->unggahan = [];
    }

    public function kirim(LayananLaporanMasalah $l): void
    {
        $this->validate([
            'jenis' => ['required', Rule::in(LayananLaporanMasalah::jenis())],
            'isi' => ['required', 'string', 'min:10', 'max:3000'],
            'langkah' => ['nullable', 'string', 'max:2000'],
            'tangkapan' => ['array', 'max:'.LayananLaporanMasalah::MAKS_LAMPIRAN],
            'tangkapan.*' => ['image', 'max:'.BatasUnggah::kb('laporan_masalah')],
        ], [], ['isi' => 'apa yang terjadi', 'langkah' => 'langkah sebelum terjadi', 'tangkapan.*' => 'tangkapan layar']);

        $p = array_map(fn ($v) => is_scalar($v) ? mb_substr((string) $v, 0, 300) : null, array_intersect_key($this->perangkat, array_flip(['browser', 'layar', 'jendela', 'pwa', 'bahasa', 'koneksi'])));
        $data = array_filter([
            'halaman' => $this->halamanAsal(), 'judul_halaman' => mb_substr((string) ($this->perangkat['judul'] ?? ''), 0, 200),
            'browser' => request()->userAgent(), 'ip' => request()->ip(),
        ] + $p);

        $laporan = $l->kirim(auth()->user(), ['jenis' => $this->jenis, 'isi' => $this->isi, 'langkah' => $this->langkah], $this->tangkapan, $data);
        $this->reset('isi', 'langkah', 'tangkapan', 'baru');
        $this->buka = $laporan->id;
        session()->flash('status', 'Laporan '.$laporan->label().' terkirim ke admin.');
    }

    public function bukaLaporan(int $id): void
    {
        $this->buka = $this->buka === $id ? null : $id;
        $this->reset('balasan', 'catatan', 'belum');
        $this->resetErrorBag();
    }

    public function balas(LayananLaporanMasalah $l): void
    {
        $this->validate(['balasan' => ['required', 'string', 'min:3', 'max:2000']], [], ['balasan' => 'balasan']);
        $l->balas($this->laporan(), auth()->user(), $this->balasan);
        $this->reset('balasan');
        session()->flash('status', 'Balasan terkirim ke admin.');
    }

    public function konfirmasi(bool $beres, LayananLaporanMasalah $l): void
    {
        $this->validate(['catatan' => ['nullable', 'string', 'max:2000']]);
        try {
            $l->konfirmasi($this->laporan(), auth()->user(), $beres, $this->catatan ?: null);
        } catch (ValidationException $e) {
            $this->belum = true;
            throw $e;
        }
        $this->reset('catatan', 'belum');
        session()->flash('status', $beres ? 'Terima kasih, laporan ditutup.' : 'Laporan dibuka lagi dan dikirim ke admin.');
    }

    protected function laporan(): LaporanMasalah
    {
        return LaporanMasalah::query()->where('user_id', auth()->id())->findOrFail($this->buka);
    }

    /** Hanya alamat SIMTAMA sendiri yang disimpan sebagai halaman asal. */
    protected function halamanAsal(): ?string
    {
        $u = $this->dari;

        return $u !== '' && str_starts_with($u, url('/')) ? mb_substr($u, 0, 500) : null;
    }

    public function render(LayananLaporanMasalah $l)
    {
        $daftar = LaporanMasalah::query()->where('user_id', auth()->id())->with('induk')->latest('id')->get();
        $terbuka = $this->buka ? $daftar->firstWhere('id', $this->buka) : null;
        if ($terbuka) {
            $terbuka->load(['tanggapan.pengirim', 'induk.tanggapan']);
        }

        return view('livewire.laporan-masalah.index', [
            'daftar' => $daftar,
            'terbuka' => $terbuka,
            'aktif' => $l->aktif(),
            'sisa' => $l->sisaHariIni(auth()->user()),
            'daftarJenis' => LayananLaporanMasalah::jenis(),
        ]);
    }
}
