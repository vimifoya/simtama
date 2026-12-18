@props(['langkah'])
@php
    $l = $langkah;
    [$warna, $ikon, $label] = match ($l['status']) {
        'aksi' => ['bg-navy text-white', 'arrow-right', 'Lakukan sekarang'],
        'tunggu' => ['bg-white text-slate-800', 'clock', 'Menunggu'],
        'terkunci' => ['bg-white text-slate-800', 'lock', 'Belum bisa'],
        default => ['bg-white text-slate-800', 'sparkles', 'Selesai'],
    };
    $gelap = $l['status'] === 'aksi';
@endphp
<section data-tur="langkah" @class(['relative overflow-hidden rounded-2xl p-4 ring-1 shadow-sm', $warna, 'ring-navy shadow-navy/20' => $gelap, 'ring-slate-200' => ! $gelap, '!ring-gold/60 bg-gold-50/40' => $l['status'] === 'selesai'])>
    @if ($gelap)
        <svg aria-hidden="true" viewBox="-160 -160 320 320" class="absolute -right-16 -top-16 w-52 h-52 opacity-[.07] pointer-events-none"><x-ornamen-kode :skala="1.4" tebal="12" /></svg>
    @endif
    <div class="relative flex items-start gap-3">
        <span @class(['w-10 h-10 rounded-xl flex items-center justify-center shrink-0', 'bg-gold text-navy' => $gelap, 'bg-navy-50 text-navy' => ! $gelap && $l['status'] !== 'terkunci', 'bg-amber-50 text-amber-700' => $l['status'] === 'terkunci'])>
            <x-ikon :n="$ikon" size="19" />
        </span>
        <div class="flex-1 min-w-0">
            <div @class(['text-[11px] uppercase tracking-[.1em] font-bold', 'text-gold' => $gelap, 'text-slate-400' => ! $gelap])>Langkah berikutnya · {{ $label }}</div>
            <h2 @class(['text-[17px] font-extrabold leading-snug mt-0.5', 'text-white' => $gelap, 'text-navy' => ! $gelap])>{{ $l['judul'] }}</h2>
            <p @class(['text-[13px] mt-1 leading-relaxed', 'text-navy-100/90' => $gelap, 'text-slate-600' => ! $gelap])>{{ $l['teks'] }}</p>
            @if ($l['kendala'])
                <ul class="mt-2 space-y-1">
                    @foreach ($l['kendala'] as $k)
                        <li @class(['flex gap-1.5 text-[12.5px]', 'text-navy-100' => $gelap, 'text-slate-700' => ! $gelap])><x-ikon n="x-circle" size="14" @class(['mt-0.5', 'text-rose-300' => $gelap, 'text-rose-500' => ! $gelap]) />{{ $k }}</li>
                    @endforeach
                </ul>
            @endif
            <div class="flex flex-wrap items-center gap-2 mt-3">
                @if ($l['tombol'])
                    <a href="{{ $l['tombol'][1] }}" wire:navigate @class(['btn btn-sm', 'btn-gold' => $gelap, '' => ! $gelap])>{{ $l['tombol'][0] }} <x-ikon n="arrow-right" size="14" /></a>
                @endif
                @if ($l['panduan'] && \App\Models\Panduan::query()->where('slug', $l['panduan'])->where('aktif', true)->exists())
                    <a href="{{ route('panduan.show', $l['panduan']) }}" wire:navigate @class(['btn btn-sm', 'btn-line' => $gelap, 'btn-ghost' => ! $gelap])><x-ikon n="book" size="14" />Cara melakukannya</a>
                @endif
                <a href="{{ route('panduan.alur') }}" wire:navigate @class(['text-[12.5px] font-semibold hover:underline ml-auto inline-flex items-center gap-1', 'text-navy-100' => $gelap, 'text-navy-500' => ! $gelap])><x-ikon n="map" size="14" />Peta alur</a>
            </div>
        </div>
    </div>
</section>
