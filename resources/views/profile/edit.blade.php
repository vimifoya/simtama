<x-app-layout>
    <x-slot name="title">Profil & kata sandi</x-slot>
    <div class="grid gap-3 lg:grid-cols-2 max-w-5xl">
        <section class="card">
            <h2 class="h2 !text-base mb-2">Data akun</h2>
            <dl class="grid grid-cols-[120px_1fr] gap-y-1 text-sm mb-3">
                <dt class="muted">Nama</dt><dd class="font-semibold">{{ $user->name }}</dd>
                <dt class="muted">NIM / NIP</dt><dd class="font-semibold">{{ $user->username }}</dd>
                <dt class="muted">Peran</dt><dd>{{ $user->getRoleNames()->map(fn ($r) => \App\Enums\Peran::from($r)->label())->join(', ') }}</dd>
            </dl>
            <p class="muted mb-3">Nama dan NIM/NIP diubah oleh Staf Prodi.</p>
            <form method="post" action="{{ route('profile.update') }}" class="space-y-3">
                @csrf @method('patch')
                <div>
                    <label class="label" for="email">Email</label>
                    <input id="email" name="email" type="email" class="field" value="{{ old('email', $user->email) }}" required>
                    @error('email')<p class="err">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="label" for="phone">Nomor HP / WhatsApp</label>
                    <input id="phone" name="phone" type="text" class="field" value="{{ old('phone', $user->phone) }}">
                    @error('phone')<p class="err">{{ $message }}</p>@enderror
                </div>
                <button class="btn">Simpan</button>
            </form>
        </section>
        <section class="card">
            <h2 class="h2 !text-base mb-2">Ganti kata sandi</h2>
            @if ($user->must_change_password)
                <p class="chip chip-warn mb-2">Wajib diganti sebelum memakai SIMTAMA</p>
            @endif
            <form method="post" action="{{ route('password.update') }}" class="space-y-3">
                @csrf @method('put')
                <div>
                    <label class="label" for="current_password">Kata sandi saat ini</label>
                    <input id="current_password" name="current_password" type="password" class="field" autocomplete="current-password">
                    @error('current_password', 'updatePassword')<p class="err">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="label" for="password">Kata sandi baru (min. 8 karakter)</label>
                    <input id="password" name="password" type="password" class="field" autocomplete="new-password">
                    @error('password', 'updatePassword')<p class="err">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="label" for="password_confirmation">Ulangi kata sandi baru</label>
                    <input id="password_confirmation" name="password_confirmation" type="password" class="field" autocomplete="new-password">
                </div>
                <button class="btn">Ganti kata sandi</button>
            </form>
        </section>
    </div>
</x-app-layout>
