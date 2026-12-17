<?php

namespace App\Livewire\Pengaturan;

use App\Models\LogSistem;
use App\Support\KlienGoogle;
use Illuminate\Support\Facades\Route;
use Livewire\Attributes\Title;
use Livewire\Component;

/** Halaman pengaturan "Akun & login" (kartu aturan di App\Support\SkemaPengaturan) + client OAuth Google. */
#[Title('Akun & login')]
class AkunLogin extends Component
{
    public string $clientId = '';

    public string $clientSecret = '';

    public bool $ubahGoogle = false;

    public function mount(): void
    {
        $this->clientId = (string) (KlienGoogle::ambil()['client_id'] ?? '');
    }

    public function simpanGoogle(): void
    {
        $this->validate([
            'clientId' => ['required', 'string', 'max:200', 'regex:/\.apps\.googleusercontent\.com$/'],
            'clientSecret' => [KlienGoogle::tersimpanDiSistem() ? 'nullable' : 'required', 'string', 'max:200'],
        ], ['clientId.regex' => 'Client ID biasanya berakhiran .apps.googleusercontent.com.'], ['clientId' => 'Client ID', 'clientSecret' => 'Client secret']);
        KlienGoogle::simpan($this->clientId, $this->clientSecret ?: null);
        LogSistem::catat('admin', 'ubah', 'Client Google diperbarui');
        $this->reset('clientSecret', 'ubahGoogle');
        $this->dispatch('toast', pesan: 'Client Google tersimpan.');
    }

    public function hapusGoogle(): void
    {
        KlienGoogle::hapus();
        LogSistem::catat('admin', 'hapus', 'Client Google dihapus');
        $this->clientId = (string) (KlienGoogle::ambil()['client_id'] ?? '');
        $this->dispatch('toast', pesan: 'Client Google dihapus.');
    }

    public function render()
    {
        return view('livewire.pengaturan.akun-login', [
            'adaGoogle' => KlienGoogle::ada(),
            'diSistem' => KlienGoogle::tersimpanDiSistem(),
            'urlLogin' => KlienGoogle::urlLogin(),
            'urlDrive' => Route::has('drive.callback') ? route('drive.callback') : null,
        ]);
    }
}
