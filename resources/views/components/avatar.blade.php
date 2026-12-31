@props(['user', 'size' => 9, 'warna' => 'bg-gradient-to-br from-gold to-gold-600 text-navy', 'nama' => null, 'ubah' => false, 'perbesar' => false])
@php
    $url = $user?->fotoUrl();
    $uk = [7 => 'w-7 h-7 text-[10px]', 8 => 'w-8 h-8 text-xs', 9 => 'w-9 h-9 text-xs', 10 => 'w-10 h-10 text-xs', 12 => 'w-12 h-12 text-sm', 16 => 'w-16 h-16 text-lg', 20 => 'w-20 h-20 text-xl', 24 => 'w-24 h-24 text-2xl'][$size] ?? 'w-9 h-9 text-xs';
    $inisial = $user?->inisial() ?? (collect(explode(' ', preg_replace('/[^A-Za-z ]/', '', (string) $nama)))->filter()->take(2)->map(fn ($k) => strtoupper($k[0]))->join('') ?: '?');
    // ubah=true: avatar jadi tautan ke halaman ganti foto akun (staf/admin).
    $tautan = $ubah && $user && auth()->user()?->canAny(['kelola-akun', 'kelola-master']) ? route('akun.foto', $user) : null;
@endphp
@if ($tautan)<a href="{{ $tautan }}" title="Ganti foto {{ $user->name }}" class="relative group shrink-0 rounded-full focus-visible:ring-2 focus-visible:ring-gold">@endif
@if ($url && $perbesar && ! $tautan)
    <button type="button" title="Perbesar foto" class="shrink-0 rounded-full cursor-zoom-in focus-visible:ring-2 focus-visible:ring-gold" x-data @click.prevent.stop="$dispatch('lihat-foto', { src: @js($url), nama: @js($user->name) })">
        <img src="{{ $url }}" alt="Foto {{ $user->name }}" loading="lazy" {{ $attributes->class([$uk, 'rounded-full object-cover shrink-0 bg-slate-100']) }}>
    </button>
@elseif ($url)
    <img src="{{ $url }}" alt="Foto {{ $user->name }}" loading="lazy" {{ $attributes->class([$uk, 'rounded-full object-cover shrink-0 bg-slate-100']) }}>
@else
    <span {{ $attributes->class([$uk, $warna, 'rounded-full font-extrabold flex items-center justify-center shrink-0']) }}>{{ $inisial }}</span>
@endif
@if ($tautan)<span class="absolute inset-0 rounded-full bg-navy/55 text-white opacity-0 group-hover:opacity-100 transition flex items-center justify-center"><x-ikon n="camera" size="14" /></span></a>@endif
