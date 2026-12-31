@props(['periode'])
@php($fmt = fn ($p) => $p ? $p['mulai']->translatedFormat('j M').' – '.$p['selesai']->translatedFormat('j M Y') : 'Belum dijadwalkan')
<div {{ $attributes->merge(['class' => 'card !p-0 overflow-hidden']) }}>
    <div class="flex justify-between items-center gap-2 px-4 py-3 bg-gradient-to-r from-gold-50 to-white border-b border-gold/30">
        <div class="flex items-center gap-2.5">
            <span class="w-8 h-8 rounded-lg bg-gold text-navy flex items-center justify-center"><x-ikon n="calendar" size="16" /></span>
            <div>
                <div class="text-[14.5px] font-bold text-navy leading-tight">Periode {{ $periode['hari_ini']->translatedFormat('F Y') }}</div>
                <div class="text-[11.5px] text-slate-500">Hari ini {{ $periode['hari_ini']->translatedFormat('l, j M') }}</div>
            </div>
        </div>
    </div>
    <div class="px-4 divide-y divide-slate-100">
        @foreach ($periode['baris'] as [$judul, , $p])
            <div class="flex justify-between items-center gap-3 py-2.5">
                <div class="min-w-0">
                    <div class="font-semibold text-[13.5px] text-slate-800">{{ $judul }}</div>
                    <div class="text-[12px] text-slate-500">{{ $fmt($p) }}</div>
                </div>
                @if ($p)<span class="chip {{ $p['kelas'] }}"><span class="dot"></span>{{ $p['status'] }}</span>@endif
            </div>
        @endforeach
    </div>
    @if ($periode['berikutnya'])<p class="px-4 py-2.5 bg-slate-50/80 border-t border-slate-100 text-[11.5px] text-slate-500 flex items-center gap-1.5">
        <x-ikon n="clock" size="13" />Berikutnya: {{ $periode['berikutnya'] }}
    </p>@endif
</div>
