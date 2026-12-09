<x-guest-layout>
    <h1 class="h2 mb-1">Masuk</h1>
    <p class="muted mb-3">Gunakan NIM, NIP, atau email.</p>
    <x-auth-session-status class="mb-3" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}" class="space-y-3">
        @csrf
        <div>
            <label class="label" for="login">NIM / NIP / email</label>
            <input id="login" name="login" type="text" class="field" value="{{ old('login') }}" required autofocus autocomplete="username">
            @error('login')<p class="err">{{ $message }}</p>@enderror
        </div>
        <div>
            <label class="label" for="password">Kata sandi</label>
            <input id="password" name="password" type="password" class="field" required autocomplete="current-password">
            @error('password')<p class="err">{{ $message }}</p>@enderror
        </div>
        <label class="flex items-center gap-2 text-sm text-gray-700">
            <input type="checkbox" name="remember" class="rounded border-gray-300 text-navy focus:ring-navy"> Ingat saya
        </label>
        <div class="flex items-center justify-between gap-2">
            <a class="text-sm text-navy-600 underline" href="{{ route('password.request') }}">Lupa kata sandi?</a>
            <button class="btn">Masuk</button>
        </div>
    </form>
</x-guest-layout>
