<?php

namespace App\Livewire\Panduan;

use App\Enums\Izin;
use App\Enums\Peran;
use App\Models\Panduan;
use App\Support\TeksIndonesia;
use App\Support\Tur;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/** Pusat Panduan: artikel per peran, cari, unduh PDF, ulangi tur pengenalan. */
#[Title('Pusat panduan')]
class Pusat extends Component
{
    #[Url(as: 'q')]
    public string $cari = '';

    #[Url]
    public string $peran = '';

    public function mount(): void
    {
        $u = auth()->user();
        if ($this->peran === '' || ! $this->bolehPeran($this->peran)) {
            $this->peran = $u->peranAktif()?->value ?? '';
        }
    }

    protected function bolehPeran(string $p): bool
    {
        $u = auth()->user();

        return Peran::tryFrom($p) && ($u->hasRole($p) || $u->can(Izin::KelolaPengumuman->value));
    }

    public function render()
    {
        $u = auth()->user();
        $peran = $this->bolehPeran($this->peran) ? $this->peran : null;
        $daftar = Panduan::untuk($peran ? null : $u, $peran);
        if (trim($this->cari) !== '') {
            $q = mb_strtolower(trim($this->cari));
            $token = TeksIndonesia::token($q);
            $daftar = $daftar->filter(function (Panduan $p) use ($q, $token) {
                $teks = mb_strtolower($p->judul.' '.$p->ringkasan.' '.$p->isi.' '.$p->variasi);
                if (str_contains($teks, $q)) {
                    return true;
                }
                $milik = TeksIndonesia::token($teks);

                return $token && ! array_diff($token, $milik);
            })->values();
        }
        $pilihan = collect(Peran::cases())->filter(fn (Peran $p) => $u->hasRole($p->value) || $u->can(Izin::KelolaPengumuman->value))
            ->mapWithKeys(fn (Peran $p) => [$p->value => $p->label()]);

        return view('livewire.panduan.pusat', [
            'daftar' => $daftar,
            'pilihan' => $pilihan,
            'turAwal' => $peran && Tur::ada('awal.'.$peran) && $u->hasRole($peran) ? 'awal.'.$peran : Tur::awal($u),
        ]);
    }
}
