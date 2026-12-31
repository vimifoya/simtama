<?php

namespace App\Http\Controllers;

use App\Enums\Peran;
use App\Models\LogAdmin;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Admin masuk sebagai pengguna lain untuk membantu/bertindak atas namanya. Sesi admin asli disimpan
 * di `penyamar_id`; semua awal & akhir penyamaran dicatat di log admin.
 */
class MasukSebagaiController extends Controller
{
    public function mulai(Request $request, User $user): RedirectResponse
    {
        $admin = $request->user();
        abort_unless($admin->hasRole(Peran::Admin->value) && ! session('penyamar_id'), 403);
        abort_if($user->id === $admin->id, 422);
        abort_if($user->hasRole(Peran::Admin->value), 403, 'Tidak bisa masuk sebagai admin lain.');
        abort_unless($user->is_active, 422, 'Akun ini nonaktif.');

        LogAdmin::catat('masuk_sebagai', "Masuk sebagai {$user->name} ({$user->username}).", $user, userId: $admin->id);

        Auth::guard('web')->login($user);
        $request->session()->put('penyamar_id', $admin->id);
        $request->session()->forget('peran_aktif');

        return redirect()->route('dashboard')->with('status', "Anda sekarang masuk sebagai {$user->name}.");
    }

    public function kembali(Request $request): RedirectResponse
    {
        $adminId = $request->session()->pull('penyamar_id');
        abort_unless($adminId, 403);
        $admin = User::query()->findOrFail($adminId);
        abort_unless($admin->hasRole(Peran::Admin->value) && $admin->is_active, 403);
        $sebagai = $request->user();

        Auth::guard('web')->login($admin);
        $request->session()->forget('peran_aktif');
        LogAdmin::catat('kembali', "Selesai masuk sebagai {$sebagai?->name} ({$sebagai?->username}).", $sebagai, userId: $admin->id);

        return redirect()->route('akun.index')->with('status', 'Kembali ke akun admin.');
    }
}
