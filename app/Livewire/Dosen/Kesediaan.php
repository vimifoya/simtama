<?php

namespace App\Livewire\Dosen;

use App\Enums\Izin;
use App\Models\Dosen;
use App\Models\KesediaanDosen;
use App\Services\LayananJadwal;
use App\Support\KalenderKerja;
use Carbon\CarbonImmutable;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/** Kesediaan menguji per slot: ketuk = tidak bisa, sehari penuh, pola rutin, konfirmasi per periode. Staf/admin bisa mengisi atas nama dosen. */
#[Title('Kesediaan menguji')]
class Kesediaan extends Component
{
    public ?int $dosenId = null;

    #[Url]
    public ?string $mulai = null; // Senin minggu yang ditampilkan

    public string $catatan = '';

    public bool $formRutin = false;

    public int $hariRutin = 1;

    public string $jamRutin = '';

    public string $sampaiRutin = '';

    public function mount(?Dosen $dosen = null): void
    {
        if ($dosen?->exists) {
            abort_unless(auth()->user()->can(Izin::KelolaUjian->value), 403);
            $this->dosenId = $dosen->id;
        } else {
            $this->dosenId = auth()->user()->dosen()->firstOr(fn () => abort(403, 'Akun ini tidak terhubung ke data dosen.'))->id;
        }
        if (! $this->mulai) {
            $p = app(LayananJadwal::class)->periodeAktif();
            $awal = $p ? app(LayananJadwal::class)->hari($p)->first() : today();
            $this->mulai = CarbonImmutable::parse($awal)->startOfWeek()->toDateString();
        }
    }

    protected function dosen(): Dosen
    {
        return Dosen::query()->findOrFail($this->dosenId);
    }

    public function geser(int $minggu): void
    {
        $this->mulai = CarbonImmutable::parse($this->mulai)->addWeeks($minggu)->startOfWeek()->toDateString();
    }

    public function alihkan(string $tanggal, ?string $jam, LayananJadwal $l): void
    {
        $t = CarbonImmutable::parse($tanggal);
        abort_if($t->lt(today()), 422);
        abort_unless($jam === null || in_array($jam, $l->slot(), true), 422);
        $d = $this->dosen();
        $l->alihkan($d, $t, $jam, auth()->user(), $this->catatan);
        $p = $l->periodeAktif();
        if ($p && $l->sudahKonfirmasi($d, $p) && $l->dosenPeriode($p)->contains('id', $d->id)) {
            $l->kabariStaf('Kesediaan dosen berubah', "{$d->nama} mengubah kesediaan {$t->translatedFormat('j M')}".($jam ? " pukul $jam" : '').'.');
        }
    }

    public function simpanRutin(LayananJadwal $l): void
    {
        $this->validate([
            'hariRutin' => ['required', 'integer', 'between:1,7'],
            'jamRutin' => ['nullable', Rule::in($l->slot())],
            'sampaiRutin' => ['nullable', 'date', 'after_or_equal:today'],
        ], [], ['hariRutin' => 'hari', 'jamRutin' => 'jam', 'sampaiRutin' => 'berlaku sampai']);
        $l->tambahRutin($this->dosen(), $this->hariRutin, $this->jamRutin ?: null, $this->sampaiRutin ?: null, auth()->user(), $this->catatan);
        $this->reset('formRutin', 'jamRutin', 'sampaiRutin');
    }

    public function hapusRutin(int $id): void
    {
        KesediaanDosen::query()->where('dosen_id', $this->dosenId)->whereNull('tanggal')->whereKey($id)->delete();
    }

    public function konfirmasi(LayananJadwal $l): void
    {
        $semua = $l->semuaPeriodeAktif();
        abort_if($semua->isEmpty(), 422);
        $semua->each(fn ($p) => $l->konfirmasi($this->dosen(), $p, auth()->user()));
        session()->flash('status', 'Terima kasih, kesediaan Anda untuk periode ini sudah dikonfirmasi.');
    }

    public function render(LayananJadwal $l, KalenderKerja $k)
    {
        $d = $this->dosen();
        $senin = CarbonImmutable::parse($this->mulai)->startOfWeek();
        $hari = collect(range(0, 6))->map(fn ($i) => $senin->addDays($i))
            ->filter(fn ($h) => in_array($h->dayOfWeekIso, $k->hariKerja(KalenderKerja::DOSEN), true))->values();
        $tanda = KesediaanDosen::query()->where('dosen_id', $d->id)->get();
        $sel = [];
        foreach ($hari as $h) {
            $kena = $tanda->filter(fn ($t) => $t->kena($h));
            $sel[$h->toDateString()] = [
                'libur' => $k->isLibur($h),
                'lewat' => $h->lt(today()),
                'sehari' => $kena->first(fn ($t) => $t->jam === null && ! $t->rutin()),
                'rutinSehari' => $kena->first(fn ($t) => $t->jam === null && $t->rutin()),
                'jam' => $kena->whereNotNull('jam')->groupBy('jam')->map(fn ($g) => $g->first()),
            ];
        }
        // Beberapa periode bisa berjalan bersamaan; yang menunggu konfirmasi dosen ini didahulukan.
        $aktif = $l->semuaPeriodeAktif();
        $p = $aktif->first(fn ($x) => ! $l->sudahKonfirmasi($d, $x) && $l->dosenPeriode($x)->contains('id', $d->id)) ?? $aktif->first();

        return view('livewire.dosen.kesediaan', [
            'd' => $d,
            'atasNama' => $d->user_id !== auth()->id(),
            'hari' => $hari,
            'jamSlot' => $l->slot(),
            'sel' => $sel,
            'rutin' => $tanda->filter->rutin()->values(),
            'p' => $p,
            'masa' => $p ? $l->rentangMasa($p) : null,
            'hariMasa' => $aktif->flatMap(fn ($x) => $l->hari($x)->map->toDateString())->unique()->values()->all(),
            'sudah' => $p ? $l->sudahKonfirmasi($d, $p) : false,
            'terlibat' => $p ? $l->dosenPeriode($p)->contains('id', $d->id) : false,
        ]);
    }
}
