<div class="flex items-center gap-3.5 rounded-2xl px-4 py-4 border border-dashed border-white/[.12] bg-white/[.015]">
    <span class="w-11 h-11 rounded-xl bg-white/[.04] text-navy-300 flex items-center justify-center shrink-0 ring-1 ring-inset ring-white/10"><x-ikon :n="$ikon" size="20" /></span>
    <div class="min-w-0">
        <p class="font-semibold text-slate-200 text-[14px]">{{ $judul }}</p>
        <p class="text-[12.5px] text-navy-300 mt-0.5">{{ $pesan }}</p>
    </div>
</div>
