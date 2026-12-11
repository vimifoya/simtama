<?php

namespace App\Http\Controllers;

use App\Models\Dosen;
use App\Services\AktivasiAkun;
use App\Services\FotoProfil;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

/** Halaman tujuan QR pendaftaran akun mahasiswa (tamu, tanpa login). */
class AktivasiController extends Controller
{
    public function show(string $kode, AktivasiAkun $aktivasi): View
    {
        // QR hanya sah selama tampil (+1 menit toleransi). Setelah dipindai, formulir boleh diisi sampai SESI_DETIK,
        // tetapi hanya lewat kode yang dipindai itu sendiri; kode lama lain di HP yang sama tetap ditolak.
        $sah = $aktivasi->sah($kode);
        if ($sah) {
            session(['aktivasi_qr' => now()->getTimestamp(), 'aktivasi_kode' => $kode]);
        } else {
            $sah = $this->sesiBerlaku() && hash_equals((string) session('aktivasi_kode'), $kode) && $aktivasi->aktif();
        }

        return view('auth.aktivasi', [
            'sah' => $sah,
            'verifikasi' => $aktivasi->verifikasi(),
            'label' => AktivasiAkun::VERIFIKASI[$aktivasi->verifikasi()],
            'dosen' => $this->dosenPa(),
        ]);
    }

    public function store(Request $request, AktivasiAkun $aktivasi, FotoProfil $foto): RedirectResponse
    {
        if (! $this->sesiBerlaku() || ! $aktivasi->aktif()) {
            return back()->withErrors(['nim' => 'Waktu habis atau sesi pendaftaran sudah ditutup. Pindai ulang QR di layar.']);
        }
        $data = $request->validate([
            'nim' => ['required', 'string', 'max:20'],
            'nama' => ['required', 'string', 'min:3', 'max:120', "regex:/^[\\pL\\s.'’-]+$/u"],
            'email' => ['required', 'email', 'max:120'],
            'phone' => ['nullable', 'string', 'max:20', 'regex:/^[\\d+\\s-]{8,20}$/'],
            'dosen_pa_id' => ['required', Rule::in($this->dosenPa()->pluck('id'))],
            'bukti' => ['required', 'string', 'max:20'],
            'password' => ['required', 'confirmed', Password::defaults()],
            'foto' => ['required', 'string'],
        ], [
            'foto.required' => 'Foto profil wajib diunggah.',
            'nama.regex' => 'Nama hanya boleh huruf, spasi, titik, petik, dan tanda hubung.',
        ], [
            'nim' => 'NPM', 'phone' => 'nomor HP', 'dosen_pa_id' => 'dosen PA',
            'bukti' => strtolower(AktivasiAkun::VERIFIKASI[$aktivasi->verifikasi()]), 'password' => 'kata sandi',
        ]);

        $jpeg = $foto->olah($data['foto']); // diperiksa dulu agar foto rusak tidak menghabiskan pendaftaran
        $user = $aktivasi->daftar($data);
        $foto->simpan($user, $jpeg);
        session()->forget(['aktivasi_qr', 'aktivasi_kode']);

        return redirect()->route('login')->withInput(['login' => $user->username])
            ->with('status', 'Pendaftaran berhasil. Silakan masuk dengan NPM dan kata sandi Anda.');
    }

    private function dosenPa()
    {
        return Dosen::query()->aktif()->homebase()->orderBy('nama')->get(['id', 'nama', 'gelar_depan', 'gelar_belakang']);
    }

    private function sesiBerlaku(): bool
    {
        $t = (int) session('aktivasi_qr', 0);

        return $t && now()->getTimestamp() - $t <= AktivasiAkun::SESI_DETIK;
    }
}
