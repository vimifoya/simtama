@props(['ikon' => 'inbox', 'judul' => 'Belum ada data', 'pesan' => null])
<div {{ $attributes->merge(['class' => 'flex flex-col items-center text-center py-8 px-4']) }}>
    <span class="w-12 h-12 rounded-2xl bg-navy-50 text-navy-300 flex items-center justify-center mb-3 ring-1 ring-inset ring-navy-100/60"><x-ikon :n="$ikon" size="22" /></span>
    <p class="font-semibold text-slate-700 text-sm">{{ $judul }}</p>
    @if ($pesan)<p class="muted mt-0.5 max-w-xs">{{ $pesan }}</p>@endif
    {{ $slot }}
</div>
