{{-- Petunjuk pasang untuk browser tanpa pasang 1 klik (iPhone/iPad Safari, Safari Mac). Dibuka event pasang-petunjuk dari resources/js/pasang.js. --}}
<div x-data="{ buka: false, mode: 'ios' }" @pasang-petunjuk.window="mode = $event.detail.mode; buka = true" @keydown.escape.window="buka = false"
     x-show="buka" x-cloak class="fixed inset-0 z-[80] flex items-end sm:items-center justify-center p-3 print:hidden" role="dialog" aria-modal="true" aria-label="Pasang SIMTAMA">
    <div x-show="buka" x-transition.opacity @click="buka = false" class="absolute inset-0 bg-navy-950/50 backdrop-blur-[1px]"></div>
    <div x-show="buka" x-transition class="relative w-full max-w-sm rounded-2xl bg-white shadow-2xl border-t-[3px] border-gold overflow-hidden">
        <div class="flex items-center gap-3 px-4 pt-4">
            <img src="/img/ikon-192.png" alt="" class="w-11 h-11 rounded-xl">
            <div class="flex-1 min-w-0">
                <div class="font-extrabold text-navy text-[15px]">Pasang SIMTAMA</div>
                <div class="text-[12.5px] text-slate-500" x-text="mode === 'ios' ? 'iPhone / iPad (Safari)' : 'Safari di Mac'"></div>
            </div>
            <button type="button" @click="buka = false" class="btn btn-ghost btn-icon" aria-label="Tutup"><x-ikon n="x" size="16" /></button>
        </div>
        <ol class="px-4 py-4 space-y-2.5 text-[13.5px] text-slate-700">
            <template x-if="mode === 'ios'">
                <div class="space-y-2.5">
                    <li class="flex items-center gap-3"><span class="w-7 h-7 rounded-full bg-navy text-white text-[12px] font-bold flex items-center justify-center shrink-0">1</span>
                        <span class="flex-1">Ketuk tombol <b>Bagikan</b></span><span class="w-9 h-9 rounded-lg bg-slate-100 text-sky-600 flex items-center justify-center"><x-ikon n="share" size="18" /></span></li>
                    <li class="flex items-center gap-3"><span class="w-7 h-7 rounded-full bg-navy text-white text-[12px] font-bold flex items-center justify-center shrink-0">2</span>
                        <span class="flex-1">Pilih <b>Tambahkan ke Layar Utama</b></span><span class="w-9 h-9 rounded-lg bg-slate-100 text-slate-700 flex items-center justify-center"><x-ikon n="kotak-plus" size="18" /></span></li>
                    <li class="flex items-center gap-3"><span class="w-7 h-7 rounded-full bg-navy text-white text-[12px] font-bold flex items-center justify-center shrink-0">3</span>
                        <span class="flex-1">Ketuk <b>Tambah</b>. Ikon SIMTAMA muncul di layar utama.</span></li>
                </div>
            </template>
            <template x-if="mode === 'mac'">
                <div class="space-y-2.5">
                    <li class="flex items-center gap-3"><span class="w-7 h-7 rounded-full bg-navy text-white text-[12px] font-bold flex items-center justify-center shrink-0">1</span>
                        <span class="flex-1">Klik menu <b>File</b> di bilah menu atas (atau tombol <b>Bagikan</b>)</span><span class="w-9 h-9 rounded-lg bg-slate-100 text-sky-600 flex items-center justify-center"><x-ikon n="share" size="18" /></span></li>
                    <li class="flex items-center gap-3"><span class="w-7 h-7 rounded-full bg-navy text-white text-[12px] font-bold flex items-center justify-center shrink-0">2</span>
                        <span class="flex-1">Pilih <b>Tambahkan ke Dock</b></span><span class="w-9 h-9 rounded-lg bg-slate-100 text-slate-700 flex items-center justify-center"><x-ikon n="kotak-plus" size="18" /></span></li>
                    <li class="flex items-center gap-3"><span class="w-7 h-7 rounded-full bg-navy text-white text-[12px] font-bold flex items-center justify-center shrink-0">3</span>
                        <span class="flex-1">Klik <b>Tambah</b>. SIMTAMA terbuka dari Dock seperti aplikasi.</span></li>
                </div>
            </template>
        </ol>
        <div class="px-4 pb-4"><button type="button" @click="buka = false" class="btn btn-gold w-full">Mengerti</button></div>
    </div>
</div>
