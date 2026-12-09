{{-- Stepper ringkas. $langkah = list of [label, keadaan: selesai|aktif|gagal|nanti, keterangan?] --}}
@props(['langkah'])
<ol {{ $attributes->merge(['class' => 'flex']) }}>
    @foreach ($langkah as $i => [$label, $keadaan, $ket])
        <li class="flex-1 min-w-0 flex flex-col items-center text-center relative">
            @if (! $loop->first)
                <span @class(['absolute top-[13px] right-1/2 w-full h-0.5 -z-0', 'bg-emerald-400' => in_array($keadaan, ['selesai', 'aktif', 'gagal']), 'bg-slate-200' => $keadaan === 'nanti'])></span>
            @endif
            <span @class([
                'relative z-10 w-7 h-7 rounded-full flex items-center justify-center text-[12px] font-bold ring-4 ring-white',
                'bg-emerald-500 text-white' => $keadaan === 'selesai',
                'bg-gold text-navy shadow-[0_0_0_4px_rgba(255,209,0,.25)]' => $keadaan === 'aktif',
                'bg-rose-500 text-white' => $keadaan === 'gagal',
                'bg-slate-100 text-slate-400' => $keadaan === 'nanti',
            ])>
                @if ($keadaan === 'selesai')<x-ikon n="check" size="14" stroke="3" />@elseif ($keadaan === 'gagal')<x-ikon n="x" size="14" stroke="3" />@else{{ $i + 1 }}@endif
            </span>
            <span @class(['mt-1.5 text-[10.5px] sm:text-[11.5px] leading-tight font-semibold px-0.5', 'text-navy' => $keadaan !== 'nanti', 'text-slate-400' => $keadaan === 'nanti'])>{{ $label }}</span>
            @if ($ket)<span class="text-[10px] sm:text-[10.5px] text-slate-400 leading-tight">{{ $ket }}</span>@endif
        </li>
    @endforeach
</ol>
