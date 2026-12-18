{{-- Tombol "Pasang aplikasi" (PWA). Tampil/sembunyi diatur resources/js/pasang.js. jenis: ikon | ikon-gelap | menu | tombol | banner --}}
@props(['jenis' => 'tombol'])
@if ($jenis === 'banner')
    <div data-pasang-wrap="banner" {{ $attributes->merge(['class' => 'hidden card !p-0 overflow-hidden']) }}>
        <div class="flex items-center gap-3 px-3.5 py-3 bg-gradient-to-r from-navy to-navy-700 text-white">
            <img src="/img/ikon-192.png" alt="" class="w-11 h-11 rounded-xl ring-2 ring-gold/60 shrink-0">
            <div class="flex-1 min-w-0">
                <div class="font-bold text-[14px] leading-snug">Pasang SIMTAMA di perangkat ini</div>
                <div class="hidden sm:block text-[12.5px] text-navy-100/85">Buka langsung dari layar utama atau desktop, seperti aplikasi biasa.</div>
            </div>
            <button type="button" data-pasang class="btn btn-gold btn-sm shrink-0"><x-ikon n="download" size="14" />Pasang</button>
            <button type="button" data-pasang-tutup class="btn btn-icon !h-8 !w-8 text-navy-100/80 hover:text-white shrink-0" aria-label="Tutup"><x-ikon n="x" size="15" /></button>
        </div>
    </div>
@elseif ($jenis === 'menu')
    <button type="button" data-pasang data-pasang-wrap="menu" {{ $attributes->merge(['class' => 'hidden navlink !h-8 w-full']) }}><x-ikon n="pasang" size="16" />Pasang aplikasi</button>
@elseif ($jenis === 'ikon' || $jenis === 'ikon-gelap')
    <button type="button" data-pasang data-pasang-wrap="ikon" title="Pasang aplikasi" aria-label="Pasang aplikasi"
        {{ $attributes->merge(['class' => 'hidden relative btn btn-icon !h-9 !w-9 '.($jenis === 'ikon-gelap' ? 'btn-line' : 'btn-ghost !rounded-full')]) }}><x-ikon n="pasang" size="17" /></button>
@else
    <button type="button" data-pasang data-pasang-wrap="tombol" {{ $attributes->merge(['class' => 'hidden btn btn-gold']) }}><x-ikon n="download" size="15" />{{ $slot->isEmpty() ? 'Pasang aplikasi' : $slot }}</button>
@endif
