@props(['sisa', 'detik', 'slot' => 0])
{{-- Hitung mundur sampai QR berganti; di angka 0 komponen Livewire induk dimuat ulang (QR baru). --}}
<div wire:key="hitung-{{ $slot }}" x-data="{ sisa: {{ $sisa }}, total: {{ $detik }}, t: null }"
     x-init="t = setInterval(() => { if (--sisa <= 0) { clearInterval(t); $wire.$refresh(); } }, 1000)"
     {{ $attributes->class('w-full') }}>
    <div class="flex items-center justify-center gap-2 font-bold tabular-nums text-navy">
        <x-ikon n="clock" size="18" />
        <span x-text="Math.floor(Math.max(sisa,0) / 60) + ':' + String(Math.max(sisa,0) % 60).padStart(2, '0')">{{ intdiv($sisa, 60) }}:{{ str_pad($sisa % 60, 2, '0', STR_PAD_LEFT) }}</span>
    </div>
    <div class="mt-1.5 h-1.5 rounded-full bg-slate-100 overflow-hidden">
        <div class="h-full rounded-full transition-[width] duration-1000 ease-linear" :class="sisa <= 10 ? 'bg-rose-500' : 'bg-gold'" :style="`width: ${Math.max(sisa,0) / total * 100}%`" style="width: {{ $sisa / $detik * 100 }}%"></div>
    </div>
</div>
