<?php

namespace App\Livewire;

use App\Models\AsistenLog;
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

    /** Pertanyaan sebelumnya untuk pertanyaan lanjutan. */
    #[Locked]
    public array $konteks = [];

    public function mount(): void
    {
        $this->pesan = [[
            'dari' => 'bot',
            'teks' => auth()->check() ? (auth()->user()->mahasiswa ? 'Halo! Aku Asisten SIMTAMA. Tanyakan syarat, jadwal, atau status skripsimu.' : 'Halo! Aku Asisten SIMTAMA. Tanyakan alur, syarat, atau cek mahasiswa.') : 'Halo! Aku Asisten SIMTAMA. Tanyakan seputar alur dan syarat skripsi.',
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
        $j = $asisten->jawab($teks, auth()->user(), true, $this->konteks);
        $this->konteks = $j['konteks'];
        $this->pesan[] = ['dari' => 'bot', 'teks' => $j['teks'], 'tautan' => $j['tautan'], 'saran' => $j['saran'], 'log' => $j['log_id'], 'nilai' => null];
        $this->pesan = array_slice($this->pesan, -30);
        $this->dispatch('asisten-gulir');
    }

    /** Umpan balik 👍 (1) / 👎 (-1) untuk jawaban ke-$i. */
    public function nilai(int $i, int $nilai): void
    {
        $log = $this->pesan[$i]['log'] ?? null;
        if (! $log || ! in_array($nilai, [1, -1], true)) {
            return;
        }
        AsistenLog::query()->whereKey($log)->when(auth()->id(), fn ($q, $id) => $q->where('user_id', $id), fn ($q) => $q->whereNull('user_id'))->update(['nilai' => $nilai]);
        $this->pesan[$i]['nilai'] = $nilai;
    }

    public function render()
    {
        return view('livewire.asisten', [
            'kontak' => pengaturan('prodi.email') ? 'mailto:'.pengaturan('prodi.email') : null,
        ]);
    }
}
