{{-- Kepala bagian beranda publik: nomor + eyebrow, judul besar, keterangan, garis tipis. --}}
<div class="mb-4 md:mb-5">
    <p class="flex items-center gap-2 text-[11px] font-bold uppercase tracking-[.16em] text-gold/90">
        <span class="tabular-nums text-gold">{{ $no }}</span><span class="w-6 h-px bg-gold/50"></span>{{ $eyebrow }}
    </p>
    <h2 id="{{ $id }}" class="mt-2 text-[24px] md:text-[30px] font-extrabold text-white tracking-[-.02em] leading-tight">{{ $judul }}</h2>
    @if (! empty($sub))<p class="mt-1 text-[13.5px] text-navy-100/70 max-w-2xl leading-relaxed">{{ $sub }}</p>@endif
</div>
