<x-app-layout>
    <x-slot name="title">Profil & kata sandi</x-slot>
    @if ($user->must_change_password)
        <div class="card !py-3 mb-4 flex items-start gap-3 bg-amber-50 !ring-amber-200 max-w-5xl">
            <x-ikon n="alert" class="text-amber-600 mt-0.5" />
            <div class="text-[13.5px] text-amber-900"><strong>Ganti kata sandi sementara dulu.</strong> Setelah itu semua menu SIMTAMA bisa dipakai.</div>
        </div>
    @endif
    <div class="grid gap-4 lg:grid-cols-2 max-w-5xl items-start">
        <section class="card">
            <div class="flex items-center gap-3 pb-3 mb-3 border-b border-slate-100">
                <span class="w-12 h-12 rounded-full bg-gradient-to-br from-navy to-navy-600 text-gold font-extrabold flex items-center justify-center">{{ collect(explode(' ', $user->name))->filter()->take(2)->map(fn ($k) => strtoupper($k[0]))->join('') }}</span>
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
        <section class="card">
            <div class="card-head">
                <span class="card-ikon"><x-ikon n="lock" size="16" /></span>
                <div><div class="card-title">Ganti kata sandi</div><div class="card-sub">Minimal 8 karakter</div></div>
            </div>
            <form method="post" action="{{ route('password.update') }}" class="space-y-3">
                @csrf @method('put')
                <div>
                    <label class="label" for="current_password">Kata sandi saat ini</label>
                    <input id="current_password" name="current_password" type="password" class="field" autocomplete="current-password">
                    @error('current_password', 'updatePassword')<p class="err">{{ $message }}</p>@enderror
                </div>
                <div class="grid gap-3 sm:grid-cols-2">
                    <div>
                        <label class="label" for="password">Kata sandi baru</label>
                        <input id="password" name="password" type="password" class="field" autocomplete="new-password">
                        @error('password', 'updatePassword')<p class="err">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="label" for="password_confirmation">Ulangi</label>
                        <input id="password_confirmation" name="password_confirmation" type="password" class="field" autocomplete="new-password">
                    </div>
                </div>
                <div class="flex justify-end pt-1"><button class="btn">Ganti kata sandi</button></div>
            </form>
        </section>
    </div>
</x-app-layout>
