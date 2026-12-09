@props(['besar' => false])
<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-2.5']) }}>
    <span @class(['relative rounded-lg bg-gradient-to-br from-gold to-gold-600 text-navy inline-flex items-center justify-center font-extrabold shadow-[0_2px_8px_-2px_rgba(255,209,0,.6)]', 'w-8 h-8 text-[11px]' => ! $besar, 'w-11 h-11 text-sm' => $besar])>
        ST
    </span>
    <span class="leading-none">
        <span @class(['block font-extrabold text-white tracking-tight', 'text-[17px]' => ! $besar, 'text-2xl' => $besar])>SIMTAMA</span>
        <span @class(['block text-navy-100/70 font-medium mt-0.5', 'text-[10.5px]' => ! $besar, 'text-xs' => $besar])>Informatika UNIB</span>
    </span>
</span>
