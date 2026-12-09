<x-guest-layout>
    <h2 class="text-2xl font-extrabold text-navy tracking-tight">Selamat datang</h2>
    <p class="muted mt-1 mb-5">Masuk dengan NIM, NIP, atau email.</p>
    <x-auth-session-status class="mb-3" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}" class="space-y-4">
        @csrf
        <div>
            <label class="label" for="login">NIM / NIP / email</label>
            <div class="field-cari"><x-ikon n="user" size="16" /><input id="login" name="login" type="text" class="field !h-10" value="{{ old('login') }}" required autofocus autocomplete="username" placeholder="mis. G1A021001"></div>
            @error('login')<p class="err">{{ $message }}</p>@enderror
        </div>
        <div>
            <div class="flex items-center justify-between">
                <label class="label" for="password">Kata sandi</label>
                <a class="text-[12px] font-semibold text-navy-600 hover:underline mb-1" href="{{ route('password.request') }}">Lupa kata sandi?</a>
            </div>
            <div class="field-cari"><x-ikon n="lock" size="16" /><input id="password" name="password" type="password" class="field !h-10" required autocomplete="current-password"></div>
            @error('password')<p class="err">{{ $message }}</p>@enderror
        </div>
        <label class="flex items-center gap-2 text-[13px] text-slate-600">
            <input type="checkbox" name="remember" class="cek"> Ingat saya di perangkat ini
        </label>
        <button class="btn w-full !h-10 text-[14px]">Masuk <x-ikon n="arrow-right" size="16" /></button>
    </form>
    <a href="{{ route('beranda') }}" class="mt-5 flex items-center justify-center gap-1.5 text-[13px] text-slate-500 hover:text-navy"><x-ikon n="arrow-left" size="14" />Kembali ke beranda</a>
</x-guest-layout>
