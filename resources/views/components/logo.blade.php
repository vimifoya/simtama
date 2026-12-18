@props(['besar' => false])
{{-- Logo UNIB tampil di samping SIMTAMA bila berkas public/img/logo-unib.png tersedia; tanpa itu memakai lencana "ST". --}}
@php($unib = file_exists(public_path('img/logo-unib.png')))
<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-2.5']) }}>
    @if ($unib)
        <img src="{{ asset('img/logo-unib.png') }}" alt="Logo Universitas Bengkulu" @class(['object-contain shrink-0 drop-shadow-[0_2px_6px_rgba(0,0,0,.35)]', 'w-9 h-9' => ! $besar, 'w-14 h-14' => $besar])>
        <span aria-hidden="true" @class(['w-px bg-white/20 shrink-0', 'h-7' => ! $besar, 'h-10' => $besar])></span>
    @else
        <span @class(['relative rounded-lg bg-gradient-to-br from-gold to-gold-600 text-navy inline-flex items-center justify-center font-extrabold shadow-[0_2px_8px_-2px_rgba(255,209,0,.6)] shrink-0', 'w-8 h-8 text-[11px]' => ! $besar, 'w-11 h-11 text-sm' => $besar])>ST</span>
    @endif
    <span class="leading-none">
        <span @class(['block font-extrabold text-white tracking-tight', 'text-[17px]' => ! $besar, 'text-2xl' => $besar])>SIMTAMA</span>
        <span @class(['block text-navy-100/70 font-medium mt-0.5', 'text-[10.5px]' => ! $besar, 'text-xs' => $besar])>Informatika UNIB</span>
    </span>
</span>
