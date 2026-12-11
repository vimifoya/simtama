@props(['kolom', 'catatan', 'hasil' => null])
<details class="card !py-0 group" @if ($hasil) open @endif>
    <summary class="flex items-center gap-2.5 py-2.5 cursor-pointer list-none [&::-webkit-details-marker]:hidden">
        <span class="card-ikon !w-7 !h-7"><x-ikon n="upload" size="14" /></span>
        <span class="font-semibold text-[13.5px] text-navy flex-1">Impor dari CSV / Excel</span>
        <x-ikon n="chevron-down" size="16" class="text-slate-400 group-open:rotate-180 transition-transform" />
    </summary>
    <form wire:submit="impor" class="pb-3 pt-1 border-t border-slate-100">
        <div class="flex flex-wrap gap-2 items-center mt-2">
            <label class="flex-1 min-w-[220px] flex items-center gap-2 h-9 px-3 rounded-lg ring-1 ring-dashed ring-slate-300 bg-slate-50 text-[13px] text-slate-500 cursor-pointer hover:ring-navy-300">
                <x-ikon n="file" size="15" /><input type="file" wire:model="csv" accept=".csv,text/csv" class="text-[12.5px] file:hidden w-full">
            </label>
            <button class="btn btn-sm !h-9" wire:loading.attr="disabled" wire:target="csv,impor"><x-ikon n="upload" size="14" />Impor</button>
        </div>
        @if (isset($slot) && trim($slot) !== '')<div class="mt-2">{{ $slot }}</div>@endif
        @error('csv')<p class="err">{{ $message }}</p>@enderror
        <p class="muted mt-2">Kolom baris pertama: <code class="text-[12px] bg-slate-100 px-1.5 py-0.5 rounded">{{ $kolom }}</code>. {{ $catatan }}</p>
        @if ($hasil)
            <div class="mt-2 rounded-lg bg-slate-50 ring-1 ring-inset ring-slate-100 p-2.5 text-[13px]">
                <div class="flex flex-wrap gap-1.5">
                    <span class="chip chip-ok">Dibuat {{ $hasil['dibuat'] }}</span>
                    <span class="chip chip-info">Diperbarui {{ $hasil['diperbarui'] }}</span>
                    <span class="chip {{ $hasil['galat'] ? 'chip-bad' : 'chip-neutral' }}">Galat {{ count($hasil['galat']) }}</span>
                </div>
                @foreach ($hasil['galat'] as $g)<div class="err">{{ $g }}</div>@endforeach
            </div>
        @endif
    </form>
</details>
