<?php

namespace App\Http\Controllers;

use App\Enums\Peran;
use App\Models\Dosen;
use App\Models\Mahasiswa;
use App\Models\Pengumuman;
use App\Models\User;
use App\Support\PeriodePendaftaran;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request, PeriodePendaftaran $periode): View
    {
        $user = $request->user();
        $peran = $user->peranAktif();

        $ringkasan = in_array($peran, [Peran::Admin, Peran::Staf, Peran::KoordinatorProdi, Peran::KoordinatorSkripsi], true)
            ? [
                ['Mahasiswa aktif', Mahasiswa::query()->aktif()->count(), 'graduation', 'bg-navy-50 text-navy'],
                ['Dosen homebase', Dosen::query()->aktif()->homebase()->count(), 'briefcase', 'bg-gold-50 text-gold-700'],
                ['Dosen luar homebase', Dosen::query()->aktif()->where('homebase', false)->count(), 'globe', 'bg-sky-50 text-sky-700'],
                ['Akun aktif', User::query()->where('is_active', true)->count(), 'key', 'bg-emerald-50 text-emerald-700'],
            ]
            : [];

        return view('dashboard', [
            'peran' => $peran,
            'ringkasan' => $ringkasan,
            'periode' => $periode->ringkasan(),
            'pengumuman' => Pengumuman::query()->tampil()->orderByDesc('disematkan')->orderByDesc('terbit_pada')->limit(5)->get(),
            'mahasiswa' => $user->mahasiswa()->with('dosenPa')->first(),
        ]);
    }

    public function gantiPeran(Request $request): RedirectResponse
    {
        $request->validate(['peran' => ['required', Rule::in($request->user()->getRoleNames()->all())]]);
        $request->session()->put('peran_aktif', $request->input('peran'));

        return redirect()->route('dashboard');
    }
}
