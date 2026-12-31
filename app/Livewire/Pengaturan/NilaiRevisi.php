<?php

namespace App\Livewire\Pengaturan;

use App\Models\SkalaNilai;
use App\Support\Pengaturan;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Nilai & batas revisi')]
class NilaiRevisi extends Component
{
    public string $satuan = 'kalender';

    public int $minorHari = 14;

    public int $majorHari = 30;

    /** @var list<array{huruf: string, nilai_min: string|float, bobot: string|float, lulus: bool}> */
    public array $skala = [];

    public string $uji = '';

    public string $pengingat = '';

    public function mount(Pengaturan $p): void
    {
        $this->satuan = (string) $p->get('revisi.satuan');
        $this->minorHari = (int) $p->get('revisi.minor_hari');
        $this->majorHari = (int) $p->get('revisi.major_hari');
        $this->pengingat = implode(', ', (array) $p->get('pengingat.hari'));
        $this->skala = SkalaNilai::query()->orderByDesc('nilai_min')->get(['huruf', 'nilai_min', 'bobot', 'lulus'])->toArray();
    }

    public function kembalikanRevisi(Pengaturan $p): void
    {
        $p->kembalikan(['revisi.satuan', 'revisi.minor_hari', 'revisi.major_hari', 'pengingat.hari']);
        $this->resetValidation();
        $this->mount($p);
        session()->flash('status', 'Batas revisi dikembalikan ke bawaan.');
    }

    public function simpanRevisi(Pengaturan $p): void
    {
        $this->validate([
            'satuan' => ['required', 'in:kalender,kerja_dosen'],
            'minorHari' => ['required', 'integer', 'between:1,365'],
            'majorHari' => ['required', 'integer', 'between:1,365'],
            'pengingat' => ['nullable', 'regex:/^\s*\d{1,3}(\s*,\s*\d{1,3})*\s*$/'],
        ], ['pengingat.regex' => 'Tulis angka hari dipisah koma, mis. 14, 3.']);
        $hari = collect(explode(',', $this->pengingat))->map(fn ($h) => (int) trim($h))->filter(fn ($h) => $h > 0)->unique()->sortDesc()->values()->all();
        $p->set(['revisi.satuan' => $this->satuan, 'revisi.minor_hari' => $this->minorHari, 'revisi.major_hari' => $this->majorHari, 'pengingat.hari' => $hari]);
        $this->pengingat = implode(', ', $hari);
        session()->flash('status', 'Batas revisi disimpan.');
    }

    public function tambahBaris(): void
    {
        $this->skala[] = ['huruf' => '', 'nilai_min' => 0, 'bobot' => 0, 'lulus' => false];
    }

    public function hapusBaris(int $i): void
    {
        unset($this->skala[$i]);
        $this->skala = array_values($this->skala);
    }

    public function simpanSkala(): void
    {
        $this->validate([
            'skala' => ['required', 'array', 'min:2'],
            'skala.*.huruf' => ['required', 'string', 'max:3', 'distinct'],
            'skala.*.nilai_min' => ['required', 'numeric', 'between:0,100', 'distinct'],
            'skala.*.bobot' => ['required', 'numeric', 'between:0,4'],
            'skala.*.lulus' => ['boolean'],
        ], [], ['skala.*.huruf' => 'huruf', 'skala.*.nilai_min' => 'batas bawah', 'skala.*.bobot' => 'bobot']);

        if (! collect($this->skala)->contains(fn ($s) => (float) $s['nilai_min'] == 0.0)) {
            $this->addError('skala', 'Harus ada satu huruf dengan batas bawah 0 agar semua nilai bisa dikonversi.');

            return;
        }

        DB::transaction(function () {
            SkalaNilai::query()->delete();
            foreach ($this->skala as $s) {
                SkalaNilai::query()->create([
                    'huruf' => strtoupper(trim($s['huruf'])), 'nilai_min' => $s['nilai_min'], 'bobot' => $s['bobot'], 'lulus' => (bool) $s['lulus'],
                ]);
            }
        });
        $this->skala = collect($this->skala)->sortByDesc(fn ($s) => (float) $s['nilai_min'])->values()->all();
        session()->flash('status', 'Konversi nilai disimpan.');
    }

    public function render()
    {
        $hasilUji = is_numeric($this->uji) ? SkalaNilai::konversi((float) $this->uji) : null;

        return view('livewire.pengaturan.nilai-revisi', ['hasilUji' => $hasilUji]);
    }
}
