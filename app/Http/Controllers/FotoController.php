<?php

namespace App\Http\Controllers;

use App\Models\Berkas;
use App\Models\User;
use App\Services\FotoProfil;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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

    public function destroy(Request $request, FotoProfil $foto): RedirectResponse
    {
        abort_if(FotoProfil::wajib($request->user()), 403, 'Foto profil wajib untuk mahasiswa.');
        $foto->hapus($request->user());

        return redirect()->route('profile.edit')->with('status', 'Foto profil dihapus.');
    }
}
