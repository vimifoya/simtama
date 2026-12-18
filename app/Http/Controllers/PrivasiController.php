<?php

namespace App\Http\Controllers;

use App\Models\LogSistem;
use App\Support\Privasi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PrivasiController extends Controller
{
    public function kebijakan(): View
    {
        return view('publik.privasi', ['html' => Privasi::html()]);
    }

    public function formulir(Request $r): View|RedirectResponse
    {
        if (Privasi::sudahSetuju($r->user())) {
            return redirect()->route('dashboard');
        }

        return view('auth.privasi', ['html' => Privasi::html(), 'ulang' => $r->user()->privasi_setuju_at !== null]);
    }

    public function setuju(Request $r): RedirectResponse
    {
        $r->validate(['setuju' => ['accepted']], ['setuju.accepted' => 'Centang persetujuan untuk melanjutkan.']);
        Privasi::catat($r->user());
        LogSistem::catat('akun', 'setujui', 'Menyetujui kebijakan privasi versi '.Privasi::versi(), $r->user());

        return redirect()->intended(route('dashboard', absolute: false));
    }
}
