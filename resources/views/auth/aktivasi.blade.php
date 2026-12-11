<x-guest-layout>
    <h2 class="text-2xl font-extrabold text-navy tracking-tight">Aktivasi akun</h2>
    @if (! $sah)
        <div class="mt-4 rounded-xl bg-rose-50 ring-1 ring-inset ring-rose-200 p-3 text-[13.5px] text-rose-800 flex gap-2">
            <x-ikon n="alert" size="16" class="mt-0.5 shrink-0" />
            <span>QR sudah kedaluwarsa atau sesi aktivasi ditutup. Pindai ulang QR yang tampil di layar prodi.</span>
        </div>
        <a href="{{ route('login') }}" class="btn btn-ghost w-full mt-4">Ke halaman masuk</a>
    @else
        <p class="muted mt-1 mb-5">Isi NIM dan {{ strtolower($label) }} sesuai data prodi, unggah foto profil, lalu buat kata sandi Anda sendiri. Satu NIM hanya bisa diaktifkan sekali.</p>
        <form method="POST" action="{{ route('aktivasi.store') }}" class="space-y-4">
            @csrf
            <div>
                <label class="label" for="nim">NIM</label>
                <div class="field-cari"><x-ikon n="user" size="16" /><input id="nim" name="nim" class="field !h-10 [&:not(:placeholder-shown)]:uppercase" value="{{ old('nim') }}" required autofocus autocomplete="username" placeholder="mis. G1A022001"></div>
                @error('nim')<p class="err">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="label" for="bukti">{{ $label }}</label>
                @if ($verifikasi === 'tgl_lahir')
                    <input id="bukti" name="bukti" type="date" class="field !h-10" value="{{ old('bukti') }}" required>
                @else
                    <input id="bukti" name="bukti" inputmode="numeric" maxlength="4" pattern="\d{4}" class="field !h-10 font-mono tracking-widest" value="{{ old('bukti') }}" required placeholder="1234">
                @endif
                @error('bukti')<p class="err">{{ $message }}</p>@enderror
            </div>
            <x-unggah-foto wajib class="rounded-xl ring-1 ring-slate-200 p-3" />
            <div>
                <label class="label" for="password">Kata sandi baru</label>
                <x-input-sandi id="password" class="!h-10" required autocomplete="new-password" />
                @error('password')<p class="err">{{ $message }}</p>@enderror
                <p class="text-[12px] text-navy-300 mt-1">Minimal 8 karakter.</p>
            </div>
            <div>
                <label class="label" for="password_confirmation">Ulangi kata sandi</label>
                <x-input-sandi id="password_confirmation" class="!h-10" required autocomplete="new-password" />
            </div>
            <button class="btn btn-gold w-full !h-10 text-[14px]">Aktifkan akun <x-ikon n="arrow-right" size="16" /></button>
        </form>
    @endif
</x-guest-layout>
