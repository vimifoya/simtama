<div class="h-full flex flex-col items-center justify-center text-center px-6 text-slate-300">
    <span class="w-14 h-14 rounded-2xl bg-white/5 ring-1 ring-white/10 flex items-center justify-center mb-3 text-gold"><x-ikon n="file" size="24" /></span>
    <p class="font-semibold text-white">Pratinjau PDF tidak didukung di browser ini</p>
    <p class="text-[13px] text-slate-400 mt-1 max-w-xs">Buka di tab baru untuk memakai penampil bawaan perangkat, atau unduh berkasnya.</p>
    <div class="mt-4 flex gap-2 flex-wrap justify-center">
        <a href="{{ $urlTampil }}" target="_blank" rel="noopener" class="btn btn-line !h-10"><x-ikon n="globe" size="16" />Buka di tab baru</a>
        <a href="{{ $urlUnduh }}" class="btn btn-gold !h-10"><x-ikon n="download" size="16" />Unduh</a>
    </div>
</div>
