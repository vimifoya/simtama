@props(['user', 'size' => 9, 'warna' => 'bg-gradient-to-br from-gold to-gold-600 text-navy'])
@php
    $url = $user?->fotoUrl();
    $uk = [7 => 'w-7 h-7 text-[10px]', 8 => 'w-8 h-8 text-xs', 9 => 'w-9 h-9 text-xs', 10 => 'w-10 h-10 text-xs', 12 => 'w-12 h-12 text-sm', 16 => 'w-16 h-16 text-lg', 24 => 'w-24 h-24 text-2xl'][$size] ?? 'w-9 h-9 text-xs';
@endphp
@if ($url)
    <img src="{{ $url }}" alt="Foto {{ $user->name }}" loading="lazy" {{ $attributes->class([$uk, 'rounded-full object-cover shrink-0 bg-slate-100']) }}>
@else
    <span {{ $attributes->class([$uk, $warna, 'rounded-full font-extrabold flex items-center justify-center shrink-0']) }}>{{ $user?->inisial() ?? 'U' }}</span>
@endif
