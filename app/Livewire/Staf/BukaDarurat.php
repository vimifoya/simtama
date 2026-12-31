<?php

namespace App\Livewire\Staf;

use App\Enums\Izin;
use App\Models\Periode;
use Carbon\Carbon;
use Livewire\Component;

/**
 * Buka darurat periode pendaftaran bulan ini (hal mendesak di luar jadwal normal).
 * Wajib alasan dan batas tanggal; bisa ditutup kembali kapan saja.
 */
class BukaDarurat extends Component
{
    public string $jenis = 'ujian'; // ujian | kompre | judul

    public bool $form = false;

    public string $sampai = '';

    public string $alasan = '';

    public function mount(string $jenis = 'ujian'): void
    {
        abort_unless(in_array($jenis, ['ujian', 'kompre', 'judul'], true), 404);
        $this->jenis = $jenis;
        $this->izinkan();
    }

    protected function izinkan(): void
    {
        $izin = match ($this->jenis) {
            'kompre' => [Izin::KelolaKompre],
            'judul' => [Izin::KelolaUjian, Izin::PutuskanJudul],
            default => [Izin::KelolaUjian],
        };
        abort_unless(collect($izin)->contains(fn ($i) => auth()->user()->can($i->value)), 403);
    }

    /** Periode yang sedang dibuka, atau yang bulan ini, atau yang terakhir ditutup. Null bila kalender masih kosong. */
    protected function cari(): ?Periode
    {
        $t = today();

        return Periode::dibukaUntuk($this->jenis) ?? Periode::untuk($this->jenis, $t->year, $t->month)
            ?? Periode::query()->terjadwal()->where('jenis', $this->jenis)->whereDate('buka', '<=', $t->toDateString())->orderByDesc('buka')->first();
    }

    protected function periode(): Periode
    {
        return $this->cari() ?? abort(404);
    }

    public function bukaForm(): void
    {
        $this->izinkan();
        $p = $this->periode();
        $this->sampai = ($p->daruratAktif() ? $p->darurat_sampai : today()->addDays(2))->format('Y-m-d');
        $this->alasan = (string) ($p->daruratAktif() ? $p->darurat_alasan : '');
        $this->resetValidation();
        $this->form = true;
    }

    public function simpan(): void
    {
        $this->izinkan();
        $this->validate([
            'sampai' => ['required', 'date', 'after_or_equal:today', 'before_or_equal:'.today()->addDays(30)->toDateString()],
            'alasan' => ['required', 'string', 'min:10', 'max:255'],
        ], [
            'sampai.before_or_equal' => 'Buka darurat paling lama 30 hari.',
        ], ['sampai' => 'dibuka sampai', 'alasan' => 'alasan']);

        $this->periode()->update([
            'darurat_sampai' => $this->sampai,
            'darurat_alasan' => $this->alasan,
            'darurat_oleh' => auth()->id(),
        ]);
        $this->form = false;
        session()->flash('status', 'Pendaftaran dibuka darurat sampai '.Carbon::parse($this->sampai)->translatedFormat('j F Y').'.');
    }

    public function tutupDarurat(): void
    {
        $this->izinkan();
        $this->periode()->update(['darurat_sampai' => null, 'darurat_alasan' => null, 'darurat_oleh' => null]);
        $this->form = false;
        session()->flash('status', 'Buka darurat dihentikan. Pendaftaran kembali mengikuti kalender.');
    }

    public function render()
    {
        $p = $this->cari()?->load('daruratOleh:id,name');

        return view('livewire.staf.buka-darurat', ['p' => $p, 'aktif' => (bool) $p?->daruratAktif(), 'normal' => $p && today()->betweenIncluded($p->buka, $p->tutup)]);
    }
}
