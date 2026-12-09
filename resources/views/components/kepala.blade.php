{{-- Baris judul + aksi di atas daftar --}}
@props(['judul' => null, 'sub' => null])
<div {{ $attributes->merge(['class' => 'flex flex-wrap items-end gap-x-3 gap-y-2']) }}>
    @if ($judul || $sub)
        <div class="min-w-0 mr-auto">
            @if ($judul)<h2 class="text-[15px] font-bold text-navy">{{ $judul }}</h2>@endif
            @if ($sub)<p class="muted">{{ $sub }}</p>@endif
        </div>
    @endif
    {{ $slot }}
</div>
