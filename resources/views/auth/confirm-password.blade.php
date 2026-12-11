<x-guest-layout>
    <h2 class="text-2xl font-extrabold text-navy tracking-tight">Konfirmasi kata sandi</h2>
    <p class="muted mt-1 mb-5">Ini area aman. Masukkan kata sandimu untuk melanjutkan.</p>
    <form method="POST" action="{{ route('password.confirm') }}" class="space-y-4">
        @csrf
        <div>
            <label class="label" for="password">Kata sandi</label>
            <x-input-sandi id="password" class="!h-10" required autocomplete="current-password" />
            @error('password')<p class="err">{{ $message }}</p>@enderror
        </div>
        <button class="btn btn-gold w-full !h-10">Konfirmasi</button>
    </form>
</x-guest-layout>
