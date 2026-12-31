<?php

namespace App\Livewire\Staf;

use App\Enums\Izin;
use App\Enums\JenisUjian;
use App\Models\HariLibur;
use App\Models\Periode;
use App\Services\LayananJadwal;
use App\Services\LayananPeriode;
use App\Support\KalenderKerja;
use App\Support\Pengaturan;
use App\Support\PeriodePendaftaran;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/** Kalender pendaftaran: admin/staf mengisi sendiri tanggal buka & tutup tiap pendaftaran (klik/tarik tanggal, seret untuk memindah). */
#[Title('Kalender pendaftaran')]
class KalenderPendaftaran extends Component
{
    /** Pilihan pendaftaran di formulir → jenis periode. */
    public const PILIHAN = ['judul' => 'Pengajuan judul', 'kompre' => 'Kompre', 'sempro' => 'Sempro', 'semhas' => 'Semhas', 'sidang' => 'Sidang'];

    #[Url]
    public string $bulan = '';

    public bool $form = false;

    public ?int $ubahId = null;

    /** @var list<string> */
    public array $pilih = [];

    public string $nama = '';

    public string $buka = '';

    public string $tutup = '';

    public string $batas = '';

    public string $dari = '';

    public string $sampai = '';

    public string $catatan = '';

    public bool $isi = false;

    /** @var array<string, array{aktif: bool, posisi: string, hari: int|string}> */
    public array $pola = [];

    public int $jumlahBulan = 12;

    public bool $otomatis = false;

    public function mount(): void
    {
        abort_unless($this->jenisBoleh() !== [], 403);
        if (! preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $this->bulan)) {
            $this->bulan = today()->format('Y-m');
        }
    }

    protected static function boleh(string $jenis): bool
    {
        $u = auth()->user();

        return match ($jenis) {
            'kompre' => $u->can(Izin::KelolaKompre->value),
            'judul' => $u->can(Izin::KelolaUjian->value) || $u->can(Izin::PutuskanJudul->value),
            default => $u->can(Izin::KelolaUjian->value),
        };
    }

    /** @return list<string> */
    protected function jenisBoleh(): array
    {
        return array_values(array_filter(['judul', 'kompre', 'ujian'], fn ($j) => self::boleh($j)));
    }

    protected function awal(): CarbonImmutable
    {
        return CarbonImmutable::createFromFormat('!Y-m', $this->bulan);
    }

    protected function periode(int $id): Periode
    {
        $p = Periode::query()->terjadwal()->findOrFail($id);
        abort_unless(self::boleh($p->jenis), 403);

        return $p;
    }

    public function geserBulan(int $n): void
    {
        $this->bulan = $this->awal()->addMonths(max(-12, min(12, $n)))->format('Y-m');
    }

    public function hariIni(): void
    {
        $this->bulan = today()->format('Y-m');
    }

    /** Dipanggil saat tanggal diklik atau ditarik. */
    public function tambah(string $dari = '', string $sampai = ''): void
    {
        $this->tutupForm();
        $a = $dari !== '' ? CarbonImmutable::parse($dari) : ($this->awal()->isSameMonth(today()) ? CarbonImmutable::today() : $this->awal());
        $b = $sampai !== '' ? CarbonImmutable::parse($sampai) : $a;
        [$this->buka, $this->tutup] = $a->lte($b) ? [$a->toDateString(), $b->toDateString()] : [$b->toDateString(), $a->toDateString()];
        $this->form = true;
    }

    public function ubah(int $id): void
    {
        $p = $this->periode($id);
        $this->tutupForm();
        $this->ubahId = $p->id;
        $this->pilih = $p->jenis === 'ujian' ? ($p->untuk ?? array_column(JenisUjian::cases(), 'value')) : [$p->jenis];
        $this->nama = $p->namaBuatan() ? '' : (string) $p->nama;
        $this->buka = $p->buka->toDateString();
        $this->tutup = $p->tutup->toDateString();
        $this->batas = (string) $p->batas_proses?->toDateString();
        $this->dari = (string) $p->pelaksanaan_dari?->toDateString();
        $this->sampai = (string) $p->pelaksanaan_sampai?->toDateString();
        $this->catatan = (string) $p->catatan;
        $this->form = true;
    }

    public function tutupForm(): void
    {
        $this->reset(['form', 'ubahId', 'pilih', 'nama', 'buka', 'tutup', 'batas', 'dari', 'sampai', 'catatan', 'isi']);
        $this->resetValidation();
    }

    public function simpan(LayananPeriode $l): void
    {
        $this->validate([
            'pilih' => ['required', 'array', 'min:1'],
            'pilih.*' => ['in:'.implode(',', array_keys(self::PILIHAN))],
            'nama' => ['nullable', 'string', 'max:100'],
            'buka' => ['required', 'date'],
            'tutup' => ['required', 'date', 'after_or_equal:buka'],
            'batas' => ['nullable', 'date', 'after_or_equal:tutup'],
            'dari' => ['nullable', 'required_with:sampai', 'date', 'after:tutup'],
            'sampai' => ['nullable', 'required_with:dari', 'date', 'after_or_equal:dari'],
            'catatan' => ['nullable', 'string', 'max:255'],
        ], ['pilih.required' => 'Pilih minimal satu pendaftaran.'], [
            'buka' => 'tanggal buka', 'tutup' => 'tanggal tutup', 'batas' => 'batas melengkapi berkas', 'dari' => 'pelaksanaan mulai', 'sampai' => 'pelaksanaan selesai',
        ]);

        $p = $this->ubahId ? $this->periode($this->ubahId) : null;
        $seminar = array_values(array_intersect(array_column(JenisUjian::cases(), 'value'), $this->pilih));
        $jenis = $p ? [$p->jenis] : array_values(array_filter([
            in_array('judul', $this->pilih, true) ? 'judul' : null, in_array('kompre', $this->pilih, true) ? 'kompre' : null, $seminar ? 'ujian' : null,
        ]));
        foreach ($jenis as $j) {
            abort_unless(self::boleh($j), 403);
        }
        $data = ['nama' => trim($this->nama), 'buka' => $this->buka, 'tutup' => $this->tutup, 'batas_proses' => $this->batas,
            'pelaksanaan_dari' => $this->dari, 'pelaksanaan_sampai' => $this->sampai, 'catatan' => trim($this->catatan)];
        try {
            DB::transaction(function () use ($jenis, $data, $seminar, $l, $p) {
                foreach ($jenis as $j) {
                    $l->simpan($data + ['jenis' => $j, 'untuk' => $j === 'ujian' ? $seminar : null], $p);
                }
            });
        } catch (ValidationException $e) {
            $this->setErrorBag(collect($e->errors())->mapWithKeys(fn ($v, $k) => [$k === 'untuk' ? 'pilih' : $k => $v])->all());

            return;
        }
        $this->bulan = CarbonImmutable::parse($this->buka)->format('Y-m');
        $this->tutupForm();
        session()->flash('status', 'Jadwal pendaftaran disimpan.');
    }

    /** Diseret ke tanggal lain; lamanya tetap. */
    public function pindah(int $id, string $buka, LayananPeriode $l): void
    {
        $p = $this->periode($id);
        try {
            $l->geser($p, CarbonImmutable::parse($buka));
            session()->flash('status', $p->jenisLabel().' dipindah ke '.$p->refresh()->rentang().'.');
        } catch (ValidationException $e) {
            session()->flash('status', collect($e->errors())->flatten()->first());
        }
    }

    public function hapus(LayananPeriode $l): void
    {
        $p = $this->periode((int) $this->ubahId);
        try {
            $l->hapus($p);
        } catch (ValidationException $e) {
            $this->setErrorBag(['buka' => collect($e->errors())->flatten()->first()]);

            return;
        }
        $this->tutupForm();
        session()->flash('status', 'Jadwal pendaftaran dihapus.');
    }

    public function salin(LayananPeriode $l): void
    {
        $n = $l->salinBulanLalu($this->awal(), $this->jenisBoleh());
        session()->flash('status', $n ? "{$n} jadwal disalin dari bulan lalu. Sesuaikan tanggalnya bila perlu." : 'Tidak ada yang disalin: bulan lalu kosong atau tanggalnya sudah terisi.');
    }

    public function bukaIsi(): void
    {
        $this->tutupForm();
        $this->pola = array_intersect_key(LayananPeriode::polaBawaan(), array_flip($this->jenisBoleh()));
        $this->otomatis = (bool) pengaturan('periode.otomatis');
        $this->isi = true;
    }

    public function jalankanIsi(LayananPeriode $l, Pengaturan $atur): void
    {
        $this->pola = array_intersect_key($this->pola, array_flip($this->jenisBoleh()));
        $this->validate([
            'jumlahBulan' => ['required', 'integer', 'between:1,24'],
            'pola.*.aktif' => ['boolean'], 'pola.*.posisi' => ['required', 'in:awal,akhir'], 'pola.*.hari' => ['required', 'integer', 'between:1,23'],
        ], [], ['jumlahBulan' => 'jumlah bulan', 'pola.*.hari' => 'jumlah hari']);
        $n = $l->isiOtomatis($this->awal(), $this->jumlahBulan, $this->pola);
        if (auth()->user()->can(Izin::KelolaPengaturan->value)) {
            $atur->set(['periode.otomatis' => $this->otomatis, 'periode.pola' => $this->pola + LayananPeriode::polaBawaan()]);
        }
        $this->tutupForm();
        session()->flash('status', $n ? "{$n} jadwal ditambahkan. Bulan yang sudah terisi tidak diubah." : 'Semua bulan sudah terisi, tidak ada yang ditambahkan.');
    }

    public function ubahJudulBerperiode(Pengaturan $atur): void
    {
        abort_unless(self::boleh('judul'), 403);
        $atur->set(['periode.judul.aktif' => ! pengaturan('periode.judul.aktif')]);
        session()->flash('status', pengaturan('periode.judul.aktif') ? 'Pengajuan judul mengikuti kalender.' : 'Pengajuan judul dibuka setiap saat.');
    }

    /** Warna batang per jenis. */
    public static function warna(Periode $p): string
    {
        return match ($p->jenis) {
            'judul' => 'bg-sky-100 text-sky-900 ring-sky-300',
            'kompre' => 'bg-gold/40 text-navy ring-gold-600/60',
            default => 'bg-navy text-white ring-navy',
        };
    }

    public function render(KalenderKerja $kerja, LayananPeriode $l, LayananJadwal $jadwal, PeriodePendaftaran $hitung)
    {
        $awal = $this->awal();
        $mulai = $awal->startOfWeek();
        $akhir = $awal->endOfMonth()->endOfWeek()->startOfDay();
        $periode = Periode::query()->terjadwal()->whereDate('buka', '<=', $akhir->toDateString())->whereDate('tutup', '>=', $mulai->toDateString())
            ->when(! $hitung->judulBerperiode(), fn ($q) => $q->where('jenis', '!=', 'judul'))
            ->withCount(['ujian', 'kompre', 'pengajuanJudul'])->orderBy('buka')->orderBy('id')->get();

        $minggu = [];
        for ($s = $mulai; $s->lte($akhir); $s = $s->addWeek()) {
            $ahad = $s->addDays(6);
            $jalur = [];
            $batang = [];
            foreach ($periode->filter(fn (Periode $p) => $p->buka->lte($ahad) && $p->tutup->gte($s)) as $p) {
                $a = max(0, (int) $s->diffInDays($p->buka, false));
                $b = min(6, (int) $s->diffInDays($p->tutup, false));
                for ($i = 0; ($jalur[$i] ?? -1) >= $a; $i++);
                $jalur[$i] = $b;
                $batang[] = ['p' => $p, 'a' => $a, 'b' => $b, 'baris' => $i, 'awal' => $p->buka->gte($s), 'akhir' => $p->tutup->lte($ahad)];
            }
            $minggu[] = ['hari' => array_map(fn ($i) => $s->addDays($i), range(0, 6)), 'batang' => $batang, 'jalur' => count($jalur)];
        }

        return view('livewire.staf.kalender-pendaftaran', [
            'awal' => $awal,
            'minggu' => $minggu,
            'libur' => HariLibur::query()->whereBetween('tanggal', [$mulai->toDateString(), $akhir->toDateString().' 23:59:59'])->get()->mapWithKeys(fn ($h) => [CarbonImmutable::parse($h->tanggal)->toDateString() => $h->keterangan]),
            'hariStaf' => $kerja->hariKerja(KalenderKerja::STAF),
            'daftar' => $periode->filter(fn (Periode $p) => $p->buka->isSameMonth($awal) || $p->tutup->isSameMonth($awal))->values(),
            'masa' => fn (Periode $p) => $p->jenis === 'ujian' ? $jadwal->rentangMasa($p) : null,
            'kosong' => $l->belumDiisi(),
            'jenisBoleh' => $this->jenisBoleh(),
            'judulBerperiode' => (bool) pengaturan('periode.judul.aktif'),
            'edit' => $this->ubahId ? Periode::query()->find($this->ubahId) : null,
        ]);
    }
}
