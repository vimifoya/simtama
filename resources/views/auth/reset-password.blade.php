<x-guest-layout>
    <h2 class="text-2xl font-extrabold text-navy tracking-tight">Buat kata sandi baru</h2>
    <p class="muted mt-1 mb-5">Minimal 8 karakter.</p>
    <form method="POST" action="{{ route('password.store') }}" class="space-y-4">
        @csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">
        @if ($request->boolean('undangan'))<input type="hidden" name="undangan" value="1">@endif
        <div>
            <label class="label" for="email">Email</label>
            <input id="email" name="email" type="email" class="field !h-10" value="{{ old('email', $request->email) }}" required autocomplete="username">
            @error('email')<p class="err">{{ $message }}</p>@enderror
        </div>
        <div>
            <label class="label" for="password">Kata sandi baru</label>
            <x-input-sandi id="password" class="!h-10" required autocomplete="new-password" />
            @error('password')<p class="err">{{ $message }}</p>@enderror
        </div>
        <div>
            <label class="label" for="password_confirmation">Ulangi kata sandi</label>
            <x-input-sandi id="password_confirmation" class="!h-10" required autocomplete="new-password" />
        </div>
        <button class="btn btn-gold w-full !h-10">Simpan kata sandi</button>
    </form>
</x-guest-layout>
