<div class="flex flex-col gap-4">
    <div class="grid gap-3 sm:grid-cols-3">
        @if ($turAwal)
            <button type="button" x-on:click="$dispatch('tur-mulai', { kunci: @js($turAwal) })" class="card !py-3 flex items-center gap-3 text-left hover:ring-navy-200">
                <span class="w-10 h-10 rounded-xl bg-navy text-gold flex items-center justify-center shrink-0"><x-ikon n="play" size="18" /></span>
                <span><span class="block font-bold text-navy text-[14px]">Ulangi tur pengenalan</span><span class="block text-[12px] text-slate-500">Tur singkat bagian penting sistem</span></span>
            </button>
        @endif
        <a href="{{ route('panduan.alur') }}" wire:navigate class="card !py-3 flex items-center gap-3 hover:ring-navy-200">
            <span class="w-10 h-10 rounded-xl bg-gold text-navy flex items-center justify-center shrink-0"><x-ikon n="map" size="18" /></span>
            <span><span class="block font-bold text-navy text-[14px]">Peta alur skripsi</span><span class="block text-[12px] text-slate-500">Dari Kompre sampai lulus, beserta syaratnya</span></span>
        </a>
        @if ($daftar->isNotEmpty() && $peran)
            <a href="{{ route('panduan.pdf-peran', ['peran' => $peran]) }}" target="_blank" class="card !py-3 flex items-center gap-3 hover:ring-navy-200">
                <span class="w-10 h-10 rounded-xl bg-navy-50 text-navy flex items-center justify-center shrink-0"><x-ikon n="download" size="18" /></span>
                <span><span class="block font-bold text-navy text-[14px]">Unduh PDF</span><span class="block text-[12px] text-slate-500">Semua panduan {{ $pilihan[$peran] ?? '' }}</span></span>
            </a>
        @endif
    </div>

    <div class="flex flex-wrap items-center gap-2">
        <div class="field-cari flex-1 min-w-[200px] sm:max-w-sm"><x-ikon n="search" size="15" /><input type="search" wire:model.live.debounce.300ms="cari" placeholder="Cari panduan, mis. daftar sempro" class="field"></div>
        @if ($pilihan->count() > 1)
            <div class="flex flex-wrap gap-1.5">
                @foreach ($pilihan as $k => $l)
                    <button wire:click="$set('peran', '{{ $k }}')" @class(['tab', 'tab-on' => $peran === $k])>{{ $l }}</button>
                @endforeach
            </div>
        @endif
    </div>

    <div class="grid gap-3 md:grid-cols-2">
        @forelse ($daftar as $p)
            <a href="{{ route('panduan.show', $p) }}" wire:navigate wire:key="p{{ $p->id }}" class="card !py-3 group hover:ring-navy-200 flex gap-3">
                <span class="w-8 h-8 rounded-lg bg-navy-50 text-navy flex items-center justify-center shrink-0 font-extrabold text-[13px] tabular-nums">{{ $loop->iteration }}</span>
                <span class="flex-1 min-w-0">
                    <span class="block font-bold text-navy text-[14px] leading-snug group-hover:underline">{{ $p->judul }}</span>
                    @if ($p->ringkasan)<span class="block text-[12.5px] text-slate-500 mt-0.5 line-clamp-2">{{ \App\Models\Faq::isiAngka($p->ringkasan) }}</span>@endif
                    <span class="flex flex-wrap gap-1 mt-1.5">
                        <span class="chip chip-neutral">{{ count($p->langkah()) }} langkah</span>
                        @if ($p->tur)<span class="chip chip-info"><x-ikon n="pointer" size="12" />Bisa ditunjukkan</span>@endif
                        @if ($p->gambar)<span class="chip chip-neutral">{{ count($p->gambar) }} gambar</span>@endif
                    </span>
                </span>
                <x-ikon n="chevron-right" size="16" class="text-slate-300 group-hover:text-navy-600 mt-1" />
            </a>
        @empty
            <div class="md:col-span-2"><x-kosong ikon="book" judul="Panduan tidak ditemukan" pesan="Coba kata lain, atau tanya Asisten SIMTAMA." /></div>
        @endforelse
    </div>
</div>
