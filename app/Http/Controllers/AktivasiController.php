<?php

namespace App\Http\Controllers;

use App\Services\AktivasiAkun;
use App\Services\FotoProfil;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

/** Halaman tujuan QR aktivasi akun mahasiswa (tamu, tanpa login). */
class AktivasiController extends Controller
{
    public function show(string $kode, AktivasiAkun $aktivasi): View
    {
        $sah = $aktivasi->sah($kode);
        if ($sah) {
            session(['aktivasi_qr' => now()->getTimestamp()]);
        }

        return view('auth.aktivasi', ['sah' => $sah || $this->sesiBerlaku(), 'verifikasi' => $aktivasi->verifikasi(), 'label' => AktivasiAkun::VERIFIKASI[$aktivasi->verifikasi()]]);
    }

    public function store(Request $request, AktivasiAkun $aktivasi, FotoProfil $foto): RedirectResponse
    {
        if (! $this->sesiBerlaku() || ! $aktivasi->aktif()) {
            return back()->withErrors(['nim' => 'Waktu habis atau sesi aktivasi sudah ditutup. Pindai ulang QR di layar prodi.']);
        }
        $data = $request->validate([
            'nim' => ['required', 'string', 'max:20'],
            'bukti' => ['required', 'string', 'max:20'],
            'password' => ['required', 'confirmed', Password::defaults()],
            'foto' => ['required', 'string'],
        ], ['foto.required' => 'Foto profil wajib diunggah.'], ['nim' => 'NIM', 'bukti' => strtolower(AktivasiAkun::VERIFIKASI[$aktivasi->verifikasi()]), 'password' => 'kata sandi']);

        $jpeg = $foto->olah($data['foto']); // diperiksa dulu agar foto rusak tidak menghabiskan aktivasi
        $user = $aktivasi->aktifkan($data['nim'], $data['bukti'], $data['password']);
        $foto->simpan($user, $jpeg);
        session()->forget('aktivasi_qr');

        return redirect()->route('login')->withInput(['login' => $user->username])
            ->with('status', 'Akun berhasil diaktifkan. Silakan masuk dengan NIM dan kata sandi baru Anda.');
    }

    private function sesiBerlaku(): bool
    {
        $t = (int) session('aktivasi_qr', 0);

        return $t && now()->getTimestamp() - $t <= AktivasiAkun::SESI_DETIK;
    }
}
