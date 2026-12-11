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

    public int $kompreSks = 120;

    public $kompreIpk = 2.75;

    public $kompreLulus = 70;

    public bool $wajibKompre = true;

    public int $minLog = 10;

    public int $batasPa = 3;

    public string $transisiSebelum = '';

    public string $pengingat = '';

    public int $miripAmbang = 40;

    public int $miripMerah = 70;

    public function mount(Pengaturan $p): void
    {
        $this->satuan = (string) $p->get('revisi.satuan');
        $this->minorHari = (int) $p->get('revisi.minor_hari');
        $this->majorHari = (int) $p->get('revisi.major_hari');
        $this->kompreSks = (int) $p->get('kompre.sks_min');
        $this->kompreIpk = (float) $p->get('kompre.ipk_min');
        $this->kompreLulus = (float) $p->get('kompre.nilai_lulus');
        $this->wajibKompre = (bool) $p->get('judul.wajib_lulus_kompre');
        $this->minLog = (int) $p->get('bimbingan.min_log');
        $this->batasPa = (int) $p->get('akademik.batas_pa_hari');
        $this->miripAmbang = (int) $p->get('kemiripan.ambang');
        $this->miripMerah = (int) $p->get('kemiripan.merah');
        $this->transisiSebelum = (string) $p->get('kompre.transisi_sebelum');
        $this->pengingat = implode(', ', (array) $p->get('pengingat.hari'));
        $this->skala = SkalaNilai::query()->orderByDesc('nilai_min')->get(['huruf', 'nilai_min', 'bobot', 'lulus'])->toArray();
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

    public function simpanSyarat(Pengaturan $p): void
    {
        $this->validate([
            'kompreSks' => ['required', 'integer', 'between:0,200'],
            'kompreIpk' => ['required', 'numeric', 'between:0,4'],
            'kompreLulus' => ['required', 'numeric', 'between:0,100'],
            'wajibKompre' => ['boolean'],
            'minLog' => ['required', 'integer', 'between:1,50'],
            'batasPa' => ['required', 'integer', 'between:1,30'],
            'miripAmbang' => ['required', 'integer', 'between:10,95'],
            'miripMerah' => ['required', 'integer', 'between:10,100', 'gte:miripAmbang'],
            'transisiSebelum' => ['nullable', 'date_format:Y-m-d'],
        ], [], ['minLog' => 'log bimbingan minimal', 'kompreSks' => 'SKS minimum', 'kompreIpk' => 'IPK minimum', 'kompreLulus' => 'nilai lulus', 'batasPa' => 'batas pengesahan PA', 'miripAmbang' => 'ambang judul mirip', 'miripMerah' => 'ambang sangat mirip']);
        $p->set([
            'kompre.sks_min' => $this->kompreSks, 'kompre.ipk_min' => (float) $this->kompreIpk,
            'kompre.nilai_lulus' => (float) $this->kompreLulus, 'judul.wajib_lulus_kompre' => $this->wajibKompre,
            'bimbingan.min_log' => $this->minLog,
            'akademik.batas_pa_hari' => $this->batasPa,
            'kemiripan.ambang' => $this->miripAmbang, 'kemiripan.merah' => $this->miripMerah,
            'kompre.transisi_sebelum' => $this->transisiSebelum ?: null,
        ]);
        session()->flash('status', 'Syarat Kompre & judul disimpan.');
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
