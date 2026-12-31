<x-guest-layout>
    <h2 class="text-2xl font-extrabold text-navy tracking-tight">{{ $transisi ? 'Daftar akun mahasiswa transisi' : 'Daftar akun SIMTAMA' }}</h2>
    @if (! $sah)
        <div class="mt-4 rounded-xl bg-rose-500/10 ring-1 ring-inset ring-rose-400/30 p-3 text-[13.5px] text-rose-200 flex gap-2">
            <x-ikon n="alert" size="16" class="mt-0.5 shrink-0" />
            <span>QR sudah kedaluwarsa atau sesi pendaftaran ditutup. Pindai ulang QR yang tampil di layar.</span>
        </div>
        <a href="{{ route('login') }}" class="btn btn-ghost w-full mt-4">Ke halaman masuk</a>
    @else
        <p class="muted mt-1 mb-5">{{ $transisi ? 'Langkah 1 dari 5: data akun. Riwayat skripsi dilengkapi setelah masuk.' : 'Isi data diri Anda dengan benar. Satu NPM hanya bisa mendaftar sekali.' }}</p>
        <form method="POST" action="{{ route($transisi ? 'aktivasi.transisi.store' : 'aktivasi.store') }}" class="space-y-4">
            @csrf
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="label" for="nim">NPM</label>
                    <div class="field-cari"><x-ikon n="user" size="16" /><input id="nim" name="nim" class="field !h-10 uppercase" value="{{ old('nim') }}" required autofocus autocomplete="username" placeholder="mis. {{ config('simtama.npm.contoh') }}" oninput="this.value=this.value.toUpperCase().replace(/[^A-Z0-9]/g,'')"></div>
                    @error('nim')<p class="err">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="label" for="bukti">{{ $label }}</label>
                    @if ($verifikasi === 'tgl_lahir')
                        <input id="bukti" name="bukti" type="date" class="field !h-10" value="{{ old('bukti') }}" required max="{{ now()->subYears(14)->toDateString() }}">
                    @else
                        <input id="bukti" name="bukti" inputmode="numeric" maxlength="4" pattern="\d{4}" class="field !h-10 font-mono tracking-widest" value="{{ old('bukti') }}" required placeholder="1234">
                    @endif
                    @error('bukti')<p class="err">{{ $message }}</p>@enderror
                </div>
            </div>
            <div>
                <label class="label" for="nama">Nama lengkap (tanpa gelar)</label>
                <input id="nama" name="nama" class="field !h-10" value="{{ old('nama') }}" required autocomplete="name" placeholder="mis. Siti Nur Aisyah">
                @error('nama')<p class="err">{{ $message }}</p>@enderror
            </div>
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="label" for="email">Email aktif</label>
                    <div class="field-cari"><x-ikon n="mail" size="16" /><input id="email" name="email" type="email" class="field !h-10" value="{{ old('email') }}" required autocomplete="email"></div>
                    @error('email')<p class="err">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="label" for="phone">Nomor HP / WhatsApp</label>
                    <div class="field-cari"><x-ikon n="phone" size="16" /><input id="phone" name="phone" inputmode="tel" class="field !h-10" value="{{ old('phone') }}" autocomplete="tel" placeholder="08…"></div>
                    @error('phone')<p class="err">{{ $message }}</p>@enderror
                </div>
            </div>
            <div>
                <label class="label" for="dosen_pa_id">Dosen Pembimbing Akademik (PA)</label>
                <select id="dosen_pa_id" name="dosen_pa_id" class="field !h-10" required>
                    <option value="">Pilih dosen PA…</option>
                    @foreach ($dosen as $d)<option value="{{ $d->id }}" @selected(old('dosen_pa_id') == $d->id)>{{ $d->nama_lengkap }}</option>@endforeach
                </select>
                @error('dosen_pa_id')<p class="err">{{ $message }}</p>@enderror
            </div>
            <x-unggah-foto wajib class="rounded-xl ring-1 ring-white/15 p-3" />
            <div class="grid gap-4 sm:grid-cols-2">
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
            </div>
            @if (\App\Support\Privasi::wajib())
                <div>
                    <label class="flex items-start gap-2 text-[13px]"><input type="checkbox" name="setuju_privasi" value="1" class="cek mt-0.5" @checked(old('setuju_privasi')) required>
                        <span>Saya menyetujui pengolahan data pribadi sesuai <a href="{{ route('privasi.kebijakan') }}" target="_blank" class="link">Kebijakan Privasi</a>.</span></label>
                    @error('setuju_privasi')<p class="err">{{ $message }}</p>@enderror
                </div>
            @endif
            <button class="btn btn-gold w-full !h-10 text-[14px]">Daftar <x-ikon n="arrow-right" size="16" /></button>
        </form>
    @endif
</x-guest-layout>
