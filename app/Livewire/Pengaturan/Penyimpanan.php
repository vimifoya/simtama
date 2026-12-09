<?php

namespace App\Livewire\Pengaturan;

use App\Models\Berkas;
use App\Services\PenyimpananBerkas;
use App\Support\Pengaturan;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Penyimpanan berkas')]
class Penyimpanan extends Component
{
    public string $diskAktif = '';

    public int $maksMb = 20;

    /** @var array<string, array{ok: bool, pesan: string}> */
    public array $hasilUji = [];

    public function mount(PenyimpananBerkas $s, Pengaturan $p): void
    {
        $this->diskAktif = $s->diskAktif();
        $this->maksMb = (int) $p->get('penyimpanan.maks_mb');
    }

    public function simpan(PenyimpananBerkas $s, Pengaturan $p): void
    {
        $this->validate([
            'diskAktif' => ['required', Rule::in(array_keys(config('simtama.disk_berkas')))],
            'maksMb' => ['required', 'integer', 'between:1,500'],
        ]);

        if (! $s->diskSiap($this->diskAktif)) {
            $this->addError('diskAktif', 'Disk ini belum dikonfigurasi di .env server.');

            return;
        }

        $p->set(['penyimpanan.disk_aktif' => $this->diskAktif, 'penyimpanan.maks_mb' => $this->maksMb]);
        session()->flash('status', 'Pengaturan penyimpanan disimpan. Unggahan baru masuk ke disk yang dipilih; berkas lama tetap di disk asalnya.');
    }

    public function uji(string $disk, PenyimpananBerkas $s): void
    {
        abort_unless(array_key_exists($disk, config('simtama.disk_berkas')), 404);
        $this->hasilUji[$disk] = $s->diskSiap($disk)
            ? $s->uji($disk)
            : ['ok' => false, 'pesan' => 'Belum dikonfigurasi di .env server.'];
    }

    public function render(PenyimpananBerkas $s)
    {
        $statistik = Berkas::query()->selectRaw('disk, count(*) as jumlah, coalesce(sum(ukuran),0) as total')->groupBy('disk')->get()->keyBy('disk');

        return view('livewire.pengaturan.penyimpanan', ['disks' => $s->daftarDisk(), 'statistik' => $statistik]);
    }
}
