<?php

namespace App\Http\Controllers;

use App\Enums\Peran;
use App\Models\Berkas;
use App\Models\LogAdmin;
use App\Models\User;
use App\Services\FotoProfil;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class FotoController extends Controller
{
    /** Foto profil bisa dilihat semua pengguna yang masuk (tampil di daftar & kartu). */
    public function show(string $uuid, FotoProfil $foto): Response
    {
        $berkas = Berkas::query()->where('uuid', $uuid)->where('pemilik_type', (new User)->getMorphClass())->firstOrFail();
        abort_unless(User::query()->where('foto_id', $berkas->id)->exists(), 404);

        return $foto->respons($berkas);
    }

    public function update(Request $request, FotoProfil $foto): RedirectResponse
    {
        $request->validate(['foto' => ['required', 'string']], ['foto.required' => 'Pilih foto terlebih dahulu.']);
        $foto->simpan($request->user(), $foto->olah($request->string('foto')));

        return redirect()->route('profile.edit')->with('status', 'Foto profil disimpan.');
    }

    /** Staf/admin mengganti foto akun lain (mis. foto mahasiswa tidak layak). */
    public function editAkun(User $user): View
    {
        $this->bolehKelola($user);

        return view('akun.foto', ['target' => $user->load('roles', 'mahasiswa', 'dosen'), 'wajib' => FotoProfil::wajib($user)]);
    }

    public function updateAkun(Request $request, User $user, FotoProfil $foto): RedirectResponse
    {
        $this->bolehKelola($user);
        $request->validate(['foto' => ['required', 'string']], ['foto.required' => 'Pilih foto terlebih dahulu.']);
        $foto->simpan($user, $foto->olah($request->string('foto')), $request->user()->id);
        LogAdmin::catat('ganti_foto', "Foto {$user->username} ({$user->name}) diganti", $user);

        return redirect()->route('akun.foto', $user)->with('status', "Foto {$user->name} disimpan.");
    }

    public function destroyAkun(User $user, FotoProfil $foto): RedirectResponse
    {
        $this->bolehKelola($user);
        $foto->hapus($user);
        LogAdmin::catat('ganti_foto', "Foto {$user->username} ({$user->name}) dihapus", $user);

        return redirect()->route('akun.foto', $user)->with('status', "Foto {$user->name} dihapus.".(FotoProfil::wajib($user) ? ' Mahasiswa akan diminta mengunggah ulang saat masuk.' : ''));
    }

    private function bolehKelola(User $user): void
    {
        abort_if($user->hasRole(Peran::Admin->value) && ! auth()->user()->hasRole(Peran::Admin->value), 403, 'Foto akun admin hanya bisa diganti admin.');
    }

    public function destroy(Request $request, FotoProfil $foto): RedirectResponse
    {
        abort_if(FotoProfil::wajib($request->user()), 403, 'Foto profil wajib untuk mahasiswa.');
        $foto->hapus($request->user());

        return redirect()->route('profile.edit')->with('status', 'Foto profil dihapus.');
    }
}
