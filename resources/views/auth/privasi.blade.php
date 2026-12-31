<x-guest-layout>
    <h2 class="text-2xl font-extrabold text-white tracking-tight">{{ pengaturan('privasi.judul') }}</h2>
    <p class="text-navy-100/70 text-[13px] mt-1 mb-4">{{ $ulang ? 'Kebijakan privasi diperbarui. Baca dan setujui untuk melanjutkan.' : 'Sebelum memakai SIMTAMA, baca dan setujui kebijakan berikut.' }}</p>
    <div class="max-h-[46vh] overflow-y-auto scroll-halus rounded-lg bg-white/[.04] ring-1 ring-inset ring-white/10 px-3.5 py-3 text-[13px] leading-relaxed text-navy-100/85 [&_p]:mb-2.5 [&_ul]:list-disc [&_ul]:pl-5 [&_ul]:mb-2.5 [&_strong]:text-white">{{ $html }}</div>
    <form method="POST" action="{{ route('privasi.simpan') }}" class="mt-4 space-y-3">
        @csrf
        <label class="flex items-start gap-2 text-[13px] text-navy-100/90"><input type="checkbox" name="setuju" value="1" class="cek mt-0.5" required>
            <span>Saya menyetujui pengolahan data pribadi saya sesuai kebijakan ini.</span></label>
        @error('setuju')<p class="err">{{ $message }}</p>@enderror
        <button class="btn btn-gold w-full !h-10 text-[14px]">Setuju &amp; lanjutkan <x-ikon n="arrow-right" size="16" /></button>
    </form>
    <form method="POST" action="{{ route('logout') }}" class="mt-2 text-center">@csrf<button class="text-[12.5px] text-navy-100/60 hover:text-white">Keluar</button></form>
</x-guest-layout>
