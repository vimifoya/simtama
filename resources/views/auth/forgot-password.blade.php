<x-guest-layout>
    <h2 class="text-2xl font-extrabold text-navy tracking-tight">Lupa kata sandi</h2>
    <p class="muted mt-1 mb-5">Masukkan email akunmu. Kami kirim tautan untuk membuat kata sandi baru. Jika akunmu belum punya email, minta Staf Prodi mereset sandi.</p>
    <x-auth-session-status class="mb-3" :status="session('status')" />
    <form method="POST" action="{{ route('password.email') }}" class="space-y-4">
        @csrf
        <div>
            <label class="label" for="email">Email</label>
            <div class="field-cari"><x-ikon n="mail" size="16" /><input id="email" name="email" type="email" class="field !h-10" value="{{ old('email') }}" required autofocus></div>
            @error('email')<p class="err">{{ $message }}</p>@enderror
        </div>
        <button class="btn btn-gold w-full !h-10">Kirim tautan reset</button>
    </form>
    <a href="{{ route('login') }}" class="mt-5 flex items-center justify-center gap-1.5 text-[13px] text-slate-500 hover:text-navy"><x-ikon n="arrow-left" size="14" />Kembali ke halaman masuk</a>
</x-guest-layout>
