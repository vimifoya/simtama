<?php

namespace App\Livewire;

use App\Services\AsistenSimtama;
use Livewire\Attributes\Locked;
use Livewire\Component;

/** Tombol mengambang "Tanya SIMTAMA". Untuk tamu (beranda publik) hanya FAQ publik. */
class Asisten extends Component
{
    public bool $buka = false;

    public string $tanya = '';

    /** @var list<array{dari: string, teks: string, tautan?: list<array{0: string, 1: string}>, saran?: list<string>}> */
    #[Locked]
    public array $pesan = [];

    public function mount(): void
    {
        $this->pesan = [[
            'dari' => 'bot',
            'teks' => auth()->check() ? 'Halo! Saya Asisten SIMTAMA. Tanyakan syarat, jadwal, atau status skripsi Anda.' : 'Halo! Saya Asisten SIMTAMA. Tanyakan seputar alur dan syarat skripsi.',
            'saran' => app(AsistenSimtama::class)->saranAwal(auth()->user()),
        ]];
    }

    public function kirim(?string $teks = null, ?AsistenSimtama $asisten = null): void
    {
        $asisten ??= app(AsistenSimtama::class);
        $teks = trim($teks ?? $this->tanya);
        if ($teks === '') {
            return;
        }
        $this->tanya = '';
        $this->pesan[] = ['dari' => 'saya', 'teks' => mb_substr($teks, 0, 300)];
        $j = $asisten->jawab($teks, auth()->user());
        $this->pesan[] = ['dari' => 'bot', 'teks' => $j['teks'], 'tautan' => $j['tautan'], 'saran' => $j['saran']];
        $this->pesan = array_slice($this->pesan, -30);
        $this->dispatch('asisten-gulir');
    }

    public function render()
    {
        return view('livewire.asisten', [
            'kontak' => pengaturan('prodi.email') ? 'mailto:'.pengaturan('prodi.email') : null,
        ]);
    }
}
