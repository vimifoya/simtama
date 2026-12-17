<x-app-layout>
    <x-slot name="title">Profil & kata sandi</x-slot>
    @if ($user->must_change_password)
        <div class="card !py-3 mb-4 flex items-start gap-3 bg-amber-50 !ring-amber-200 max-w-5xl">
            <x-ikon n="alert" class="text-amber-600 mt-0.5" />
            <div class="text-[13.5px] text-amber-900"><strong>Ganti kata sandi sementara dulu.</strong> Setelah itu semua menu SIMTAMA bisa dipakai.</div>
        </div>
    @elseif (! $user->foto_id && \App\Services\FotoProfil::wajib($user))
        <div class="card !py-3 mb-4 flex items-start gap-3 bg-amber-50 !ring-amber-200 max-w-5xl">
            <x-ikon n="camera" class="text-amber-600 mt-0.5" />
            <div class="text-[13.5px] text-amber-900"><strong>Unggah foto profil dulu.</strong> Foto wajib untuk mahasiswa dan dipakai di daftar seminar & berkas prodi.</div>
        </div>
    @endif
    <div class="grid gap-4 lg:grid-cols-2 max-w-5xl items-start">
        <section class="card">
            <div class="flex items-center gap-3 pb-3 mb-3 border-b border-slate-100">
                <x-avatar :user="$user" :size="12" warna="bg-gradient-to-br from-navy to-navy-600 text-gold" />
                <div class="min-w-0">
                    <div class="font-bold text-slate-800 truncate">{{ $user->name }}</div>
                    <div class="text-[12.5px] text-slate-500">{{ $user->username }}</div>
                    <div class="flex flex-wrap gap-1 mt-1">@foreach ($user->getRoleNames() as $r)<span class="chip chip-info">{{ \App\Enums\Peran::from($r)->label() }}</span>@endforeach</div>
                </div>
            </div>
            <form method="post" action="{{ route('profile.update') }}" class="space-y-3">
                @csrf @method('patch')
                <div>
                    <label class="label" for="email">Email</label>
                    <div class="field-cari"><x-ikon n="mail" size="15" /><input id="email" name="email" type="email" class="field" value="{{ old('email', $user->email) }}" required></div>
                    @error('email')<p class="err">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="label" for="phone">Nomor HP / WhatsApp</label>
                    <div class="field-cari"><x-ikon n="phone" size="15" /><input id="phone" name="phone" type="text" class="field" value="{{ old('phone', $user->phone) }}"></div>
                    @error('phone')<p class="err">{{ $message }}</p>@enderror
                </div>
                <div class="flex items-center justify-between gap-2 pt-1">
                    <p class="text-[12px] text-slate-400">Nama dan NIM/NIP diubah oleh Staf Prodi.</p>
                    <button class="btn">Simpan</button>
                </div>
            </form>
        </section>
        <section class="card lg:row-span-2">
            <div class="card-head">
                <span class="card-ikon"><x-ikon n="camera" size="16" /></span>
                <div><div class="card-title">Foto profil</div><div class="card-sub">{{ \App\Services\FotoProfil::wajib($user) ? 'Wajib untuk mahasiswa' : 'Opsional' }}</div></div>
            </div>
            <form method="post" action="{{ route('profile.foto') }}" class="space-y-3">
                @csrf
                <x-unggah-foto wajib :url="$user->fotoUrl()" />
                <div class="flex items-center justify-end gap-2 pt-1">
                    @if ($user->foto_id && ! \App\Services\FotoProfil::wajib($user))
                        <button type="submit" form="hapus-foto" class="btn btn-ghost text-rose-600">Hapus foto</button>
                    @endif
                    <button class="btn">Simpan foto</button>
                </div>
            </form>
            <form id="hapus-foto" method="post" action="{{ route('profile.foto.hapus') }}" onsubmit="return confirm('Hapus foto profil?')">@csrf @method('delete')</form>
        </section>
        <section class="card">
            <div class="card-head"><span class="card-ikon"><x-ikon n="bell" size="16" /></span><div><div class="card-title">Notifikasi di perangkat</div><div class="card-sub">Pemberitahuan langsung di HP atau laptop ini</div></div></div>
            <x-tombol-push mode="semua" />
        </section>
        @if (pengaturan('login.google') && \App\Support\KlienGoogle::ada())
            <section class="card">
                <div class="card-head"><span class="card-ikon"><x-ikon n="key" size="16" /></span><div><div class="card-title">Masuk dengan Google</div><div class="card-sub">{{ $user->google_id ? 'Terhubung: '.($user->google_email ?: 'akun Google') : 'Belum terhubung' }}</div></div></div>
                @if ($user->google_id)
                    <form method="post" action="{{ route('auth.google.putuskan') }}" onsubmit="return confirm('Putuskan sambungan Google?')" class="flex justify-end">@csrf<button class="btn btn-ghost btn-sm">Putuskan</button></form>
                @else
                    <p class="text-[12.5px] text-slate-500">Hubungkan bila email Google Anda berbeda dengan email akun ini.</p>
                    <div class="flex justify-end mt-2"><a href="{{ route('auth.google', ['hubung' => 1]) }}" class="btn btn-sm">Hubungkan Google</a></div>
                @endif
            </section>
        @endif
        <section class="card">
            <div class="card-head">
                <span class="card-ikon"><x-ikon n="lock" size="16" /></span>
                <div><div class="card-title">Ganti kata sandi</div><div class="card-sub">Minimal 8 karakter</div></div>
            </div>
            <form method="post" action="{{ route('password.update') }}" class="space-y-3">
                @csrf @method('put')
                <div>
                    <label class="label" for="current_password">Kata sandi saat ini</label>
                    <x-input-sandi id="current_password" autocomplete="current-password" />
                    @error('current_password', 'updatePassword')<p class="err">{{ $message }}</p>@enderror
                </div>
                <div class="grid gap-3 sm:grid-cols-2">
                    <div>
                        <label class="label" for="password">Kata sandi baru</label>
                        <x-input-sandi id="password" autocomplete="new-password" />
                        @error('password', 'updatePassword')<p class="err">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="label" for="password_confirmation">Ulangi</label>
                        <x-input-sandi id="password_confirmation" autocomplete="new-password" />
                    </div>
                </div>
                <div class="flex justify-end pt-1"><button class="btn">Ganti kata sandi</button></div>
            </form>
        </section>
    </div>
</x-app-layout>
