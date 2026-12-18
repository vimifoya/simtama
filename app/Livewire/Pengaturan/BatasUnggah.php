<?php

namespace App\Livewire\Pengaturan;

use App\Enums\Izin;
use App\Support\BatasUnggah as Batas;
use App\Support\Pengaturan;
use Livewire\Component;

/** Batas ukuran per jenis unggahan; kosong = ikut batas umum (Pengaturan → Penyimpanan). */
class BatasUnggah extends Component
{
    /** @var array<string, string|int|null> */
    public array $mb = [];

    public bool $tersimpan = false;

    public function mount(): void
    {
        $khusus = Batas::khusus();
        foreach (array_keys(Batas::JENIS) as $j) {
            $this->mb[$j] = $khusus[$j] ?? '';
        }
    }

    public function simpan(Pengaturan $p): void
    {
        abort_unless(auth()->user()->can(Izin::KelolaUjian->value), 403);
        $this->tersimpan = false;
        $aturan = [];
        foreach (array_keys(Batas::JENIS) as $j) {
            $aturan["mb.$j"] = ['nullable', 'integer', 'between:1,500'];
        }
        $this->validate($aturan, [], collect(Batas::JENIS)->mapWithKeys(fn ($v, $j) => ["mb.$j" => strtolower($v[0])])->all());

        $nilai = collect($this->mb)->only(array_keys(Batas::JENIS))
            ->filter(fn ($v) => $v !== '' && $v !== null)->map(fn ($v) => (int) $v)->all();
        $p->set([Batas::KUNCI => $nilai]);
        $this->tersimpan = true;
        session()->flash('status', 'Batas ukuran unggahan disimpan.');
    }

    public function render()
    {
        return view('livewire.pengaturan.batas-unggah', ['jenis' => Batas::JENIS, 'umum' => Batas::umum()]);
    }
}
