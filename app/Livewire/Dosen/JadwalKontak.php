<?php

namespace App\Livewire\Dosen;

use App\Models\Dosen;
use App\Models\JadwalBimbingan;
use App\Models\PengumumanDosen;
use App\Services\LayananKontakDosen;
use App\Services\PenyimpananBerkas;
use App\Support\BatasUnggah;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

/** Dosen mengatur jadwal bimbingan, cara dihubungi, masa tidak tersedia, dan pengumuman untuk mahasiswa bimbingan. Staf bisa mengisikan untuk dosen lain. */
#[Title('Jadwal & pengumuman')]
class JadwalKontak extends Component
{
    use WithFileUploads;

    #[Locked]
    public int $dosenId;

    public array $kontak = [];

    public array $cuti = [];

    public ?int $jadwalId = null;

    public bool $formJadwal = false;

    public array $jadwal = [];

    public bool $formUmum = false;

    public array $umum = [];

    public array $pilih = [];

    public $lampiran;

    public function mount(?Dosen $dosen = null): void
    {
        $u = auth()->user();
        $d = $dosen?->exists ? $dosen : ($u->dosen ?? abort(403, 'Akun ini tidak terhubung ke data dosen.'));
        abort_unless(app(LayananKontakDosen::class)->bolehKelola($u, $d), 403);
        $this->dosenId = $d->id;
        $this->kontak = [
            'kontak_email' => $d->kontak_email, 'kontak_wa' => $d->kontak_wa, 'wa' => (string) ($d->wa ?: $d->phone),
            'kontak_jam' => (string) $d->kontak_jam, 'kontak_catatan' => (string) $d->kontak_catatan,
            'templat_wa' => (string) $d->templat_wa, 'templat_email' => (string) $d->templat_email,
        ];
        $this->cuti = ['cuti_dari' => $d->cuti_dari?->toDateString() ?? '', 'cuti_sampai' => $d->cuti_sampai?->toDateString() ?? '', 'cuti_ket' => (string) $d->cuti_ket];
    }

    protected function dosen(): Dosen
    {
        return Dosen::query()->findOrFail($this->dosenId);
    }

    public function simpanKontak(): void
    {
        $this->validate([
            'kontak.kontak_email' => ['boolean'],
            'kontak.kontak_wa' => ['boolean'],
            'kontak.wa' => [Rule::requiredIf((bool) ($this->kontak['kontak_wa'] ?? false)), 'nullable', 'regex:/^[0-9+\s-]{9,20}$/'],
            'kontak.kontak_jam' => ['nullable', 'string', 'max:100'],
            'kontak.kontak_catatan' => ['nullable', 'string', 'max:255'],
            'kontak.templat_wa' => ['nullable', 'string', 'max:500'],
            'kontak.templat_email' => ['nullable', 'string', 'max:200'],
        ], ['kontak.wa.regex' => 'Nomor WA tidak valid.'], ['kontak.wa' => 'nomor WA']);
        if (! $this->kontak['kontak_email'] && ! $this->kontak['kontak_wa']) {
            $this->addError('kontak.kontak_email', 'Pilih minimal satu cara dihubungi.');

            return;
        }
        $d = $this->dosen();
        if ($this->kontak['kontak_email'] && ! app(LayananKontakDosen::class)->emailDosen($d)) {
            $this->addError('kontak.kontak_email', 'Email belum tercatat. Hubungi staf prodi.');

            return;
        }
        $d->update(array_map(fn ($v) => $v === '' ? null : $v, $this->kontak));
        session()->flash('status', 'Cara menghubungi disimpan.');
    }

    public function simpanCuti(): void
    {
        $this->validate([
            'cuti.cuti_dari' => ['nullable', 'date'],
            'cuti.cuti_sampai' => ['required', 'date', 'after_or_equal:today', 'after_or_equal:cuti.cuti_dari'],
            'cuti.cuti_ket' => ['nullable', 'string', 'max:150'],
        ], [], ['cuti.cuti_dari' => 'tanggal mulai', 'cuti.cuti_sampai' => 'tanggal selesai', 'cuti.cuti_ket' => 'keterangan']);
        $this->dosen()->update(array_map(fn ($v) => $v === '' ? null : $v, $this->cuti));
        session()->flash('status', 'Masa tidak tersedia disimpan.');
    }

    public function hapusCuti(): void
    {
        $this->dosen()->update(['cuti_dari' => null, 'cuti_sampai' => null, 'cuti_ket' => null]);
        $this->cuti = ['cuti_dari' => '', 'cuti_sampai' => '', 'cuti_ket' => ''];
    }

    public function jadwalBaru(): void
    {
        $this->resetErrorBag();
        $this->jadwalId = null;
        $this->jadwal = ['hari' => 1, 'mulai' => '09:00', 'selesai' => '11:00', 'tempat' => '', 'catatan' => ''];
        $this->formJadwal = true;
    }

    public function jadwalUbah(int $id): void
    {
        $j = $this->dosen()->jadwalBimbingan()->findOrFail($id);
        $this->resetErrorBag();
        $this->jadwalId = $j->id;
        $this->jadwal = ['hari' => $j->hari, 'mulai' => substr($j->mulai, 0, 5), 'selesai' => substr($j->selesai, 0, 5), 'tempat' => (string) $j->tempat, 'catatan' => (string) $j->catatan];
        $this->formJadwal = true;
    }

    public function jadwalSimpan(): void
    {
        $v = $this->validate([
            'jadwal.hari' => ['required', Rule::in(array_keys(JadwalBimbingan::HARI))],
            'jadwal.mulai' => ['required', 'date_format:H:i'],
            'jadwal.selesai' => ['required', 'date_format:H:i', 'after:jadwal.mulai'],
            'jadwal.tempat' => ['nullable', 'string', 'max:150'],
            'jadwal.catatan' => ['nullable', 'string', 'max:255'],
        ], [], ['jadwal.hari' => 'hari', 'jadwal.mulai' => 'jam mulai', 'jadwal.selesai' => 'jam selesai', 'jadwal.tempat' => 'tempat'])['jadwal'];
        $v = array_map(fn ($x) => $x === '' ? null : $x, $v);
        $d = $this->dosen();
        $this->jadwalId ? $d->jadwalBimbingan()->findOrFail($this->jadwalId)->update($v) : $d->jadwalBimbingan()->create($v);
        $this->formJadwal = false;
    }

    public function jadwalHapus(int $id): void
    {
        $this->dosen()->jadwalBimbingan()->whereKey($id)->delete();
    }

    public function umumBaru(): void
    {
        $this->resetErrorBag();
        $this->umum = ['judul' => '', 'isi' => '', 'sasaran' => 'semua', 'tayang_sampai' => '', 'disematkan' => false];
        $this->pilih = [];
        $this->lampiran = null;
        $this->formUmum = true;
    }

    public function umumKirim(LayananKontakDosen $layanan, PenyimpananBerkas $penyimpanan): void
    {
        $this->validate([
            'umum.judul' => ['required', 'string', 'max:200'],
            'umum.isi' => ['required', 'string', 'max:5000'],
            'umum.sasaran' => ['required', Rule::in(array_keys(PengumumanDosen::SASARAN))],
            'umum.tayang_sampai' => ['nullable', 'date', 'after_or_equal:today'],
            'umum.disematkan' => ['boolean'],
            'pilih' => [Rule::requiredIf(($this->umum['sasaran'] ?? '') === 'pilih'), 'array'],
            'lampiran' => ['nullable', 'file', 'max:'.BatasUnggah::kb('pengumuman_dosen')],
        ], ['pilih.required' => 'Pilih minimal satu mahasiswa.'], ['umum.judul' => 'judul', 'umum.isi' => 'isi', 'umum.tayang_sampai' => 'tayang sampai', 'lampiran' => 'lampiran']);
        $d = $this->dosen();
        if ($layanan->mahasiswaBimbingan($d, $this->umum['sasaran'] === 'pilih' ? 'semua' : $this->umum['sasaran'])->isEmpty()) {
            $this->addError('umum.sasaran', 'Belum ada mahasiswa pada sasaran ini.');

            return;
        }
        $berkas = $this->lampiran ? $penyimpanan->simpan($this->lampiran, 'pengumuman-dosen', $d) : null;
        $p = $layanan->umumkan($d, auth()->user(), $this->umum, $berkas, $this->pilih);
        $this->formUmum = false;
        $this->reset('lampiran', 'pilih');
        session()->flash('status', "Pengumuman terkirim ke {$p->penerima()->count()} mahasiswa.");
    }

    public function umumSemat(int $id): void
    {
        $p = $this->dosen()->pengumumanDosen()->findOrFail($id);
        $p->update(['disematkan' => ! $p->disematkan]);
    }

    public function umumHapus(int $id, PenyimpananBerkas $penyimpanan): void
    {
        $p = $this->dosen()->pengumumanDosen()->with('lampiran')->findOrFail($id);
        $lampiran = $p->lampiran;
        $p->delete();
        if ($lampiran) {
            $penyimpanan->hapus($lampiran);
        }
    }

    /** Pratinjau pesan WA & subjek email dengan data contoh. */
    protected function contoh(LayananKontakDosen $layanan, Dosen $d): array
    {
        $isian = ['dosen' => $d->nama_lengkap, 'nama' => 'Nama Mahasiswa', 'npm' => 'G1A022001', 'judul' => 'Judul Skripsi Mahasiswa', 'peran' => 'Pembimbing Utama'];

        return [
            'wa' => LayananKontakDosen::isiTemplat(($this->kontak['templat_wa'] ?? '') ?: (string) pengaturan('kontak.templat_wa'), $isian),
            'email' => LayananKontakDosen::isiTemplat(($this->kontak['templat_email'] ?? '') ?: (string) pengaturan('kontak.templat_email'), $isian),
        ];
    }

    public function render(LayananKontakDosen $layanan)
    {
        $d = $this->dosen()->load('jadwalBimbingan', 'user');

        return view('livewire.dosen.jadwal-kontak', [
            'd' => $d,
            'milikSendiri' => auth()->user()->dosen?->id === $d->id,
            'email' => $layanan->emailDosen($d),
            'bimbingan' => $layanan->mahasiswaBimbingan($d),
            'daftarUmum' => $d->pengumumanDosen()->withCount('penerima')->with('lampiran')->orderByDesc('disematkan')->latest()->limit(30)->get(),
            'maksMb' => BatasUnggah::mb('pengumuman_dosen'),
            'templatWa' => (string) pengaturan('kontak.templat_wa'),
            'templatEmail' => (string) pengaturan('kontak.templat_email'),
            'contoh' => $this->contoh($layanan, $d),
        ]);
    }
}
