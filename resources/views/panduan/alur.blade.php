<x-app-layout>
    <x-slot name="title">Peta alur skripsi</x-slot>
    @php
        $urut = array_column($tahap, 'kunci');
        $iPosisi = $posisi ? array_search($posisi, $urut, true) : null;
    @endphp
    <div x-data="{ jalur: @js($jalur), buka: @js($posisi ?? 'judul') }" class="flex flex-col gap-3 max-w-3xl">
        <div class="flex flex-wrap items-center gap-2">
            <div class="flex gap-1.5">
                <button type="button" @click="jalur = 'reguler'" :class="jalur === 'reguler' && 'tab-on'" class="tab">Jalur reguler</button>
                <button type="button" @click="jalur = 'publikasi'" :class="jalur === 'publikasi' && 'tab-on'" class="tab">Jalur publikasi</button>
            </div>
            @if ($jalurSaya)<span class="text-[12px] text-slate-500">Jalurmu: <b class="text-navy">{{ $jalurSaya === 'publikasi' ? 'Publikasi' : 'Reguler' }}</b></span>@endif
        </div>

        <ol class="relative">
            @foreach ($tahap as $t)
                @php
                    $i = array_search($t['kunci'], $urut, true);
                    $sini = $posisi === $t['kunci'];
                    $lewat = $t['kunci'] === 'kompre' ? $lulusKompre : ($i !== false && $iPosisi !== null && $i < $iPosisi);
                @endphp
                <li x-show="@js($t['jalur']) === 'semua' || @js($t['jalur']) === jalur" class="relative pl-12 pb-3 last:pb-0">
                    <span class="absolute left-[19px] top-10 bottom-0 w-0.5 {{ $lewat ? 'bg-navy' : 'bg-slate-200' }}" aria-hidden="true"></span>
                    <span @class(['absolute left-0 top-1 w-10 h-10 rounded-full flex items-center justify-center ring-4 ring-white',
                        'bg-gold text-navy shadow-lg shadow-gold/40' => $sini, 'bg-navy text-gold' => $lewat, 'bg-slate-100 text-slate-500' => ! $sini && ! $lewat])>
                        @if ($lewat)<x-ikon n="check" size="18" />@else<x-ikon :n="$t['ikon']" size="18" />@endif
                    </span>
                    <div @class(['rounded-xl ring-1 bg-white', 'ring-gold shadow-md shadow-gold/20' => $sini, 'ring-slate-200' => ! $sini])>
                        <button type="button" @click="buka = buka === @js($t['kunci']) ? null : @js($t['kunci'])" class="w-full flex items-center gap-2 px-3.5 py-2.5 text-left">
                            <span class="flex-1 min-w-0">
                                <span class="font-bold text-[14px] text-navy">{{ $t['judul'] }}</span>
                                @if ($t['jalur'] !== 'semua')<span class="chip chip-neutral ml-1 !py-0">{{ ucfirst($t['jalur']) }}</span>@endif
                                @if ($sini)<span class="chip ml-1 !py-0 !bg-gold !text-navy !ring-gold font-bold"><x-ikon n="map-pin" size="12" />Kamu di sini</span>@endif
                                <span class="block text-[12px] text-slate-500 truncate">{{ $t['waktu'] }}</span>
                            </span>
                            <span class="text-slate-400 transition-transform" :class="buka === @js($t['kunci']) && 'rotate-180'"><x-ikon n="chevron-down" size="16" /></span>
                        </button>
                        <div x-show="buka === @js($t['kunci'])" x-collapse x-cloak class="px-3.5 pb-3 text-[13px] text-slate-600 space-y-2">
                            <p><span class="font-semibold text-slate-800">Siapa:</span> {{ $t['siapa'] }}</p>
                            <div><span class="font-semibold text-slate-800">Syarat:</span>
                                <ul class="mt-1 space-y-0.5">@foreach ($t['syarat'] as $s)<li class="flex gap-1.5"><x-ikon n="check" size="14" class="text-emerald-600 mt-0.5" />{{ $s }}</li>@endforeach</ul>
                            </div>
                            @if ($t['panduan'] && isset($panduan[$t['panduan']]))
                                <a href="{{ route('panduan.show', $t['panduan']) }}" wire:navigate class="btn btn-soft btn-sm"><x-ikon n="book" size="14" />{{ $panduan[$t['panduan']] }}</a>
                            @endif
                        </div>
                    </div>
                </li>
            @endforeach
        </ol>
    </div>
</x-app-layout>
