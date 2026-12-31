<?php

namespace App\Livewire\Pengaturan;

use App\Enums\Izin;
use App\Models\Persetujuan;
use App\Services\LayananArtikel;
use App\Support\Pengaturan;
use App\Support\RantaiPersetujuan;
use App\Support\SyaratAlur;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/** Alur skripsi yang diatur admin: tabel syarat tiap tahap (SyaratAlur) dan siapa yang menyetujui (RantaiPersetujuan). */
#[Title('Alur skripsi')]
class Alur extends Component
{
    #[Url]
    public string $tab = 'syarat';

    #[Url]
    public string $kelompok = 'umum';

    /** @var array<string, array<string, mixed>> [tahap][syarat] */
    public array $isi = [];

    /** @var array<string, array<string, bool>> [jenis][peran] */
    public array $rantai = [];

    public function mount(): void
    {
        $this->izinkan();
        $this->tab = $this->tab === 'persetujuan' ? 'persetujuan' : 'syarat';
        $this->muat();
    }

    protected function izinkan(): void
    {
        abort_unless(auth()->user()?->can(Izin::KelolaPengaturan->value), 403);
    }

    protected function muat(): void
    {
        $this->kelompok = isset(SyaratAlur::KELOMPOK[$this->kelompok]) ? $this->kelompok : 'umum';
        // 0 ditampilkan kosong: kosong = tidak disyaratkan.
        $this->isi = array_map(fn ($t) => array_map(fn ($v) => is_bool($v) ? $v : ($v === null || ($v == 0) ? '' : (string) $v), $t), SyaratAlur::tabel($this->kelompok));
        foreach (array_keys(RantaiPersetujuan::BAWAAN) as $j) {
            foreach (array_keys(RantaiPersetujuan::GILIRAN) as $p) {
                $this->rantai[$j][$p] = in_array($p, RantaiPersetujuan::peran($j), true);
            }
        }
        $this->resetValidation();
    }

    public function pilihKelompok(string $k): void
    {
        $this->kelompok = $k;
        $this->muat();
    }

    public function simpanSyarat(LayananArtikel $artikel): void
    {
        $this->izinkan();
        $aturan = $nama = [];
        foreach (SyaratAlur::tabel($this->kelompok) as $tahap => $syarat) {
            foreach (array_keys($syarat) as $s) {
                [$label, $tipe, , , $maks] = SyaratAlur::SYARAT[$s];
                $aturan["isi.$tahap.$s"] = $tipe === 'ya' ? ['boolean'] : ['nullable', $tipe === 'angka' ? 'integer' : 'numeric', 'min:0', "max:$maks"];
                $nama["isi.$tahap.$s"] = lcfirst($label).' '.SyaratAlur::TAHAP[$tahap];
            }
        }
        $this->validate($aturan, [], $nama);
        foreach (['semhas', 'sidang'] as $t) {
            if ((int) ($this->isi[$t]['batas'] ?? 0) && (int) ($this->isi[$t]['jeda'] ?? 0) > (int) $this->isi[$t]['batas']) {
                $this->addError("isi.$t.batas", 'Paling lambat harus lebih besar dari paling cepat.');

                return;
            }
        }
        SyaratAlur::simpan($this->kelompok, $this->isi);
        $maju = $artikel->majukanTanpaLoa();
        $this->muat();
        session()->flash('status', 'Syarat alur disimpan. Berlaku untuk pendaftaran berikutnya.'.($maju ? " {$maju} mahasiswa jalur publikasi masuk tahap Sidang." : ''));
    }

    public function kembalikanSyarat(): void
    {
        $this->izinkan();
        SyaratAlur::kembalikan($this->kelompok);
        $this->muat();
        session()->flash('status', 'Syarat '.SyaratAlur::KELOMPOK[$this->kelompok].' dikembalikan ke bawaan.');
    }

    public function simpanRantai(Pengaturan $p): void
    {
        $this->izinkan();
        $this->resetErrorBag();
        $baru = [];
        foreach (RantaiPersetujuan::BAWAAN as $j => $bawaan) {
            $peran = array_values(array_filter(array_keys(RantaiPersetujuan::GILIRAN), fn ($x) => (bool) ($this->rantai[$j][$x] ?? false)));
            if (! $peran) {
                $this->addError("rantai.$j", 'Pilih minimal satu penyetuju.');
            }
            if ($peran !== $bawaan) {
                $baru[$j] = $peran;
            }
        }
        if ($this->getErrorBag()->isNotEmpty()) {
            return;
        }
        $p->set(['alur.persetujuan' => $baru]);
        $this->muat();
        session()->flash('status', 'Penyetuju disimpan. Permohonan yang sudah berjalan tetap memakai susunan lama.');
    }

    public function kembalikanRantai(Pengaturan $p): void
    {
        $this->izinkan();
        $p->kembalikan(['alur.persetujuan']);
        $this->muat();
        session()->flash('status', 'Penyetuju dikembalikan ke bawaan.');
    }

    public function render()
    {
        return view('livewire.pengaturan.alur', [
            'tahap' => SyaratAlur::tahap($this->kelompok),
            'syarat' => array_filter(SyaratAlur::SYARAT, fn ($s) => collect(SyaratAlur::tahap($this->kelompok))->keys()->contains(fn ($t) => SyaratAlur::punya($s, $t, $this->kelompok)), ARRAY_FILTER_USE_KEY),
            'umum' => $this->kelompok === 'umum' ? [] : SyaratAlur::tabel('umum'),
            'jenis' => RantaiPersetujuan::NAMA,
            'peran' => ['pu' => 'PU', 'pp' => 'PP', 'koord' => Persetujuan::PERAN['koord'], 'kaprodi' => 'Koordinator Prodi'],
        ]);
    }
}
