<?php

namespace App\Livewire\Staf;

use App\Enums\StatusUjian;
use App\Models\Periode;
use App\Models\Ujian;
use App\Services\LayananJadwal;
use App\Support\KalenderKerja;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/** Papan penjadwalan seminar: kartu "Siap dijadwalkan" → slot (draf) → Terbitkan; susun otomatis; perubahan jadwal mendadak. */
#[Title('Penjadwalan seminar')]
class Penjadwalan extends Component
{
    #[Url]
    public ?int $periode = null;

    #[Url]
    public ?string $mulai = null; // hari pertama yang ditampilkan (Y-m-d)

    #[Url]
    public ?int $ubah = null; // ujian terjadwal yang sedang diubah

    public ?int $pilih = null; // kartu terpilih

    public string $ruangTampil = ''; // '' = semua ruang (preferensi akun)

    public ?string $sel = null; // "Y-m-d H:i" sel yang sedang dipilihkan ruangnya (mode semua ruang)

    public array $terbit = [];

    // Panel ubah jadwal
    public string $tindakan = 'pindah';

    public string $jadwalBaru = '';

    public string $ruangBaru = '';

    public string $tautan = '';

    public string $modeDaring = 'hibrid';

    public array $berhalangan = [];

    public string $alasan = '';

    public bool $paksa = false;

    public function mount(LayananJadwal $l): void
    {
        $u = auth()->user();
        if (request()->query('mode') === 'papan') {
            $u->aturPreferensi('mode_jadwal', 'papan');
        } elseif ($u->preferensi('mode_jadwal') === 'daftar' && ! $this->ubah) {
            $this->redirectRoute('kelola.ujian', ['status' => StatusUjian::PengujiDitetapkan->value], navigate: true);

            return;
        }
        $r = (string) $u->preferensi('jadwal_ruang', '');
        $this->ruangTampil = in_array($r, $l->ruang(), true) ? $r : '';
        $p = $this->periode ? Periode::query()->find($this->periode) : ($l->periodeAktif() ?? Periode::ujianBerikutnya());
        $this->periode = $p?->id;
        if (! $this->mulai && $p) {
            $this->mulai = $l->hari($p)->first()->toDateString();
        }
        if ($this->ubah) {
            $this->bukaUbah($this->ubah);
        }
    }

    public function keDaftar(): void
    {
        auth()->user()->aturPreferensi('mode_jadwal', 'daftar');
        $this->redirectRoute('kelola.ujian', ['status' => StatusUjian::PengujiDitetapkan->value, 'periode' => $this->periode], navigate: true);
    }

    public function updatedPeriode(LayananJadwal $l): void
    {
        $p = Periode::query()->find($this->periode);
        $this->mulai = $p ? $l->hari($p)->first()->toDateString() : null;
        $this->reset('pilih', 'terbit');
    }

    public function geser(int $arah, KalenderKerja $k): void
    {
        $this->mulai = $k->tambahHariKerja(KalenderKerja::DOSEN, CarbonImmutable::parse($this->mulai ?? today()), 5 * $arah)->toDateString();
    }

    public function pilihKartu(int $id): void
    {
        $this->pilih = $this->pilih === $id ? null : $id;
        $this->sel = null;
        $this->resetErrorBag();
    }

    public function pilihRuang(string $ruang, LayananJadwal $l): void
    {
        $this->ruangTampil = in_array($ruang, $l->ruang(), true) ? $ruang : '';
        $this->sel = null;
        auth()->user()->aturPreferensi('jadwal_ruang', $this->ruangTampil);
    }

    /** Mode semua ruang: buka pilihan ruang untuk satu sel jam×hari. */
    public function bukaSel(string $tanggal, string $jam): void
    {
        $this->sel = $this->pilih ? CarbonImmutable::parse("$tanggal $jam")->format('Y-m-d H:i') : null;
    }

    public function tempatkan(string $tanggal, string $jam, string $ruang, LayananJadwal $l): void
    {
        if (! $this->pilih) {
            return;
        }
        try {
            $n = $l->tempatkan($this->ujian($this->pilih), CarbonImmutable::parse("$tanggal $jam"), $ruang);
        } catch (ValidationException $e) {
            $this->addError('papan', $e->validator->errors()->first());

            return;
        }
        $this->terbit[] = $this->pilih;
        $this->pilih = null;
        $this->sel = null;
        if ($n['warna'] === 'kuning') {
            session()->flash('status', 'Ditempatkan (kuning): '.implode('; ', $n['alasan']).'.');
        }
    }

    public function lepas(int $id, LayananJadwal $l): void
    {
        $l->lepas($this->ujian($id));
        $this->terbit = array_values(array_diff($this->terbit, [$id]));
    }

    public function susun(LayananJadwal $l): void
    {
        $p = Periode::query()->findOrFail($this->periode);
        $n = $l->susunOtomatis($l->siap($p), $l->hari($p));
        $sisa = $l->siap($p)->whereNull('draf_mulai')->count();
        session()->flash('status', "Susun otomatis menempatkan {$n} seminar".($sisa ? ", {$sisa} belum mendapat slot (tempatkan manual)." : '.').' Periksa lalu terbitkan.');
    }

    public function pilihSemua(LayananJadwal $l): void
    {
        $p = Periode::query()->find($this->periode);
        $semua = $l->siap($p)->whereNotNull('draf_mulai')->pluck('id')->all();
        $this->terbit = count($this->terbit) === count($semua) ? [] : $semua;
    }

    public function terbitkan(LayananJadwal $l): void
    {
        if (! $this->terbit) {
            $this->addError('papan', 'Pilih draf yang akan diterbitkan.');

            return;
        }
        [$n, $galat] = $l->terbitkan(array_map('intval', $this->terbit), auth()->user());
        $this->terbit = [];
        foreach ($galat as $g) {
            $this->addError('papan', $g);
        }
        session()->flash('status', "{$n} jadwal diterbitkan; mahasiswa dan dosen sudah diberi tahu.");
    }

    // ------------------------------------------------ Ubah jadwal

    public function bukaUbah(int $id): void
    {
        $u = $this->ujian($id);
        abort_unless($u->status === StatusUjian::Dijadwalkan, 422);
        $this->ubah = $u->id;
        $this->tindakan = 'pindah';
        $this->jadwalBaru = $u->jadwal_mulai->format('Y-m-d\TH:i');
        $this->ruangBaru = (string) $u->ruang;
        $this->tautan = (string) $u->tautan_daring;
        $this->modeDaring = $u->mode ?: 'hibrid';
        $this->reset('berhalangan', 'alasan', 'paksa');
        $this->resetErrorBag();
    }

    public function tutupUbah(): void
    {
        $this->reset('ubah', 'alasan', 'berhalangan', 'paksa');
    }

    public function pakaiAlternatif(string $mulai, string $ruang): void
    {
        $this->tindakan = 'pindah';
        $this->jadwalBaru = CarbonImmutable::parse($mulai)->format('Y-m-d\TH:i');
        $this->ruangBaru = $ruang;
    }

    public function simpanUbah(LayananJadwal $l): void
    {
        $this->validate([
            'alasan' => ['required', 'string', 'min:5', 'max:500'],
            'tindakan' => ['required', 'in:pindah,daring,tetap,tunda'],
            'jadwalBaru' => ['required_if:tindakan,pindah', 'nullable', 'date'],
            'ruangBaru' => ['required_if:tindakan,pindah', 'nullable', 'string'],
        ], [], ['alasan' => 'alasan', 'jadwalBaru' => 'jadwal baru', 'ruangBaru' => 'ruang']);
        $u = $this->ujian($this->ubah);
        try {
            $r = $l->ubah($u, $this->tindakan, [
                'mulai' => $this->jadwalBaru, 'ruang' => $this->ruangBaru, 'tautan' => $this->tautan, 'mode' => $this->modeDaring,
                'berhalangan' => $this->berhalangan, 'paksa' => $this->paksa,
            ], $this->alasan, auth()->user());
        } catch (ValidationException $e) {
            foreach ($e->errors() as $k => $pesan) {
                $this->addError(in_array($k, ['jadwal', 'peringatan'], true) ? 'jadwalBaru' : $k, implode(' ', $pesan));
            }

            return;
        }
        $this->tutupUbah();
        session()->flash('status', 'Jadwal diubah ('.$r->label().'). Mahasiswa dan dosen sudah diberi tahu.');
    }

    protected function ujian(int $id): Ujian
    {
        return Ujian::query()->with(['skripsi.mahasiswa', 'dosen.dosen'])->findOrFail($id);
    }

    /** @return Collection<int, CarbonImmutable> */
    protected function hariTampil(KalenderKerja $k): Collection
    {
        $h = CarbonImmutable::parse($this->mulai ?? today());
        if (! $k->isHariKerja(KalenderKerja::DOSEN, $h)) {
            $h = $k->tambahHariKerja(KalenderKerja::DOSEN, $h, 1);
        }
        $hari = collect([$h]);
        while ($hari->count() < 5) {
            $hari->push($k->tambahHariKerja(KalenderKerja::DOSEN, $hari->last(), 1));
        }

        return $hari;
    }

    public function render(LayananJadwal $l, KalenderKerja $k)
    {
        $p = $this->periode ? Periode::query()->find($this->periode) : null;
        $siap = $l->siap($p);
        $hari = $this->hariTampil($k);
        $slot = $l->slot();
        $ruang = $l->ruang();

        // Isi sel: ujian terjadwal & draf pada rentang yang ditampilkan.
        $isi = [];
        $terjadwal = Ujian::query()->whereIn('status', [StatusUjian::Dijadwalkan, StatusUjian::Berlangsung])
            ->whereBetween('jadwal_mulai', [$hari->first()->startOfDay(), $hari->last()->endOfDay()])->with('skripsi.mahasiswa')->get();
        foreach ($terjadwal as $u) {
            $isi[$u->jadwal_mulai->toDateString()][$u->jadwal_mulai->format('H:i')][$u->ruang] = ['u' => $u, 'draf' => false];
        }
        foreach ($siap->whereNotNull('draf_mulai') as $u) {
            $isi[$u->draf_mulai->toDateString()][$u->draf_mulai->format('H:i')][$u->draf_ruang] = ['u' => $u, 'draf' => true];
        }

        // Jumlah terpakai per ruang pada rentang yang ditampilkan (untuk tab ruang).
        $pakai = array_fill_keys($ruang, 0);
        foreach ($isi as $perJam) {
            foreach ($perJam as $perRuang) {
                foreach (array_keys($perRuang) as $r) {
                    $pakai[$r] = ($pakai[$r] ?? 0) + 1;
                }
            }
        }

        // Warna sel untuk kartu terpilih + ringkasan per jam×hari (mode semua ruang: warna terbaik di antara ruang kosong).
        $warna = [];
        $ringkas = [];
        $urut = ['hijau' => 0, 'kuning' => 1, 'merah' => 2, 'abu' => 3];
        $terpilih = $this->pilih ? $siap->firstWhere('id', $this->pilih) : null;
        if ($terpilih) {
            foreach ($hari as $h) {
                $tg = $h->toDateString();
                foreach ($slot as $j) {
                    $terbaik = null;
                    $bisa = 0;
                    foreach ($ruang as $r) {
                        $w = $warna[$tg][$j][$r] = $l->nilaiSel($terpilih, $h->setTimeFromTimeString($j), $r);
                        if (isset($isi[$tg][$j][$r])) {
                            continue;
                        }
                        $bisa += in_array($w['warna'], ['hijau', 'kuning'], true) ? 1 : 0;
                        if (! $terbaik || $urut[$w['warna']] < $urut[$terbaik['warna']]) {
                            $terbaik = $w;
                        }
                    }
                    $ringkas[$tg][$j] = ['warna' => $terbaik['warna'] ?? 'merah', 'alasan' => $terbaik['alasan'] ?? ['Semua ruang terpakai'], 'bisa' => $bisa];
                }
            }
        }
        $ruangTampil = in_array($this->ruangTampil, $ruang, true) ? $this->ruangTampil : '';
        $selWaktu = $terpilih && $this->sel ? CarbonImmutable::parse($this->sel) : null;

        $diubah = $this->ubah ? $this->ujian($this->ubah)->load('riwayatJadwal.pengubah') : null;

        return view('livewire.staf.penjadwalan', [
            'daftarPeriode' => Periode::query()->where('jenis', 'ujian')->orderByDesc('tahun')->orderByDesc('bulan')->limit(12)->get(),
            'p' => $p,
            'masa' => $p ? $l->rentangMasa($p) : null,
            'siap' => $siap,
            'hari' => $hari,
            'jamSlot' => $slot,
            'ruang' => $ruang,
            'isi' => $isi,
            'warna' => $warna,
            'ringkas' => $ringkas,
            'pakai' => $pakai,
            'ruangTampil' => $ruangTampil,
            'selWaktu' => $selWaktu,
            'terpilih' => $terpilih,
            'jumlahDraf' => $siap->whereNotNull('draf_mulai')->count(),
            'diubah' => $diubah,
            'alternatif' => $diubah && $this->tindakan === 'pindah' ? $l->alternatif($diubah) : [],
            'lewatNaskah' => $diubah && $this->tindakan === 'pindah' && $this->jadwalBaru ? $l->lewatNaskah(CarbonImmutable::parse($this->jadwalBaru)) : false,
            'durasi' => $l->durasi(),
        ]);
    }
}
