<x-guest-layout>
    <h2 class="text-2xl font-extrabold text-navy tracking-tight">Konfirmasi kata sandi</h2>
    <p class="muted mt-1 mb-5">Ini area aman. Masukkan kata sandimu untuk melanjutkan.</p>
    <form method="POST" action="{{ route('password.confirm') }}" class="space-y-4">
        @csrf
        <div>
            <label class="label" for="password">Kata sandi</label>
            <input id="password" name="password" type="password" class="field !h-10" required autocomplete="current-password">
            @error('password')<p class="err">{{ $message }}</p>@enderror
        </div>
        <button class="btn w-full !h-10">Konfirmasi</button>
    </form>
</x-guest-layout>
