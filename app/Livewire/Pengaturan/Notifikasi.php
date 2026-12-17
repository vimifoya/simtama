<?php

namespace App\Livewire\Pengaturan;

use App\Support\Pengaturan;
use App\Support\TemplatPesan;
use Livewire\Attributes\Title;
use Livewire\Component;

/** Templat notifikasi & email yang bisa diubah admin (App\Support\TemplatPesan). */
#[Title('Notifikasi')]
class Notifikasi extends Component
{
    public ?string $pilih = null;

    public string $judul = '';

    public string $isi = '';

    /** @var array<string, string> */
    public array $email = [];

    public function mount(): void
    {
        foreach (array_keys(TemplatPesan::EMAIL) as $k) {
            $this->email[str_replace('templat.email.', '', $k)] = TemplatPesan::email($k);
        }
    }

    public function buka(string $kode): void
    {
        abort_unless(isset(TemplatPesan::DAFTAR[$kode]), 404);
        $t = TemplatPesan::teks($kode);
        [$this->pilih, $this->judul, $this->isi] = [$kode, $t['judul'], $t['isi']];
        $this->resetErrorBag();
    }

    public function simpan(Pengaturan $p): void
    {
        abort_unless($this->pilih && isset(TemplatPesan::DAFTAR[$this->pilih]), 404);
        $this->validate(['judul' => ['required', 'string', 'max:150'], 'isi' => ['required', 'string', 'max:2000']]);
        $bawaan = TemplatPesan::DAFTAR[$this->pilih];
        if (trim($this->judul) === $bawaan['judul'] && trim($this->isi) === $bawaan['isi']) {
            $p->kembalikan(["templat.{$this->pilih}"]);
        } else {
            $p->set(["templat.{$this->pilih}" => ['judul' => trim($this->judul), 'isi' => trim($this->isi)]]);
        }
        $this->dispatch('toast', pesan: 'Templat disimpan.');
        $this->pilih = null;
    }

    public function kembalikan(Pengaturan $p): void
    {
        abort_unless($this->pilih && isset(TemplatPesan::DAFTAR[$this->pilih]), 404);
        $p->kembalikan(["templat.{$this->pilih}"]);
        $this->buka($this->pilih);
        $this->dispatch('toast', pesan: 'Templat dikembalikan ke bawaan.');
    }

    public function simpanEmail(Pengaturan $p): void
    {
        $this->validate(['email.salam' => ['required', 'string', 'max:120'], 'email.penutup' => ['required', 'string', 'max:300'], 'email.kaki' => ['nullable', 'string', 'max:300']], [], ['email.salam' => 'salam', 'email.penutup' => 'penutup', 'email.kaki' => 'catatan kaki']);
        $nilai = [];
        foreach (TemplatPesan::EMAIL as $k => $bawaan) {
            $v = trim((string) ($this->email[str_replace('templat.email.', '', $k)] ?? ''));
            $nilai[$k] = $v === $bawaan ? null : $v;
        }
        $hapus = array_keys(array_filter($nilai, fn ($v) => $v === null));
        $p->kembalikan($hapus);
        $p->set(array_filter($nilai, fn ($v) => $v !== null));
        $this->dispatch('toast', pesan: 'Bagian email disimpan.');
    }

    public function render()
    {
        $contoh = $this->pilih ? TemplatPesan::DAFTAR[$this->pilih]['var'] + ['nama' => auth()->user()->name] : [];

        return view('livewire.pengaturan.notifikasi', [
            'daftar' => TemplatPesan::DAFTAR,
            'pratinjau' => $this->pilih ? [TemplatPesan::ganti($this->judul, $contoh), TemplatPesan::ganti($this->isi, $contoh)] : null,
            'pratinjauEmail' => [
                TemplatPesan::ganti($this->email['salam'] ?? '', ['nama' => auth()->user()->name]),
                TemplatPesan::ganti($this->email['penutup'] ?? '', []),
                TemplatPesan::ganti($this->email['kaki'] ?? '', []),
            ],
        ]);
    }
}
