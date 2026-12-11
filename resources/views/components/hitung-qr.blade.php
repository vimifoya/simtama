@props(['detik'])
{{-- Hitung mundur sampai QR berganti. Dihitung dari jam server (selisih jam HP/PC dikoreksi) dan tidak disentuh Livewire
     (wire:ignore) agar tetap berjalan; tiap pergantian slot, komponen induk dimuat ulang untuk mengambil QR baru. --}}
<div wire:ignore x-data="{
        total: {{ $detik }}, selisih: {{ now()->getTimestampMs() }} - Date.now(), sisa: {{ $detik }}, slot: null,
        hitung() {
            const kini = (Date.now() + this.selisih) / 1000;
            const slot = Math.floor(kini / this.total);
            this.sisa = Math.ceil(this.total - (kini % this.total));
            if (this.slot !== null && slot !== this.slot) setTimeout(() => this.$wire.$refresh(), 400);
            this.slot = slot;
        },
     }"
     x-init="hitung(); setInterval(() => hitung(), 250)"
     {{ $attributes->class('w-full') }}>
    <div class="flex items-center justify-center gap-2 font-bold tabular-nums text-navy">
        <x-ikon n="clock" size="18" />
        <span x-text="Math.floor(sisa / 60) + ':' + String(sisa % 60).padStart(2, '0')"></span>
    </div>
    <div class="mt-1.5 h-1.5 rounded-full bg-slate-100 overflow-hidden">
        <div class="h-full rounded-full transition-[width] duration-300 ease-linear" :class="sisa <= 10 ? 'bg-rose-500' : 'bg-gold'" :style="`width: ${sisa / total * 100}%`"></div>
    </div>
</div>
