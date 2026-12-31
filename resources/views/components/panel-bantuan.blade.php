@props(['judul' => ''])
{{-- Tombol "?" di kepala halaman: panduan singkat halaman ini, tur halaman, dan tautan bantuan lain. --}}
@php
    $u = auth()->user();
    $rute = request()->route()?->getName();
    $artikel = \App\Models\Panduan::untuk($u)->filter(fn ($p) => in_array($rute, $p->halaman ?? [], true))->take(4)->values();
    $turHal = \App\Support\Tur::halaman($rute);
    $turAwal = \App\Support\Tur::awal($u);
@endphp
<div x-data="{ buka: false }" @keydown.escape.window="buka = false" class="mt-1">
    <button type="button" @click="buka = true" data-tur="bantuan" class="relative btn btn-ghost btn-icon !h-9 !w-9 !rounded-full" aria-label="Bantuan halaman ini" title="Bantuan">
        <x-ikon n="help" size="18" />
        @if ($artikel->isNotEmpty() || $turHal)<span class="absolute top-1 right-1 w-2 h-2 rounded-full bg-gold ring-2 ring-white"></span>@endif
    </button>
    <template x-teleport="body">
        <div x-show="buka" x-cloak class="fixed inset-0 z-[70] print:hidden">
            <div x-show="buka" x-transition.opacity @click="buka = false" class="absolute inset-0 bg-navy-950/40 backdrop-blur-[1px]"></div>
            <aside x-show="buka" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="translate-x-full" x-transition:enter-end="translate-x-0"
                   x-transition:leave="transition ease-in duration-150" x-transition:leave-start="translate-x-0" x-transition:leave-end="translate-x-full"
                   class="absolute right-0 top-0 h-full w-[min(94vw,400px)] bg-white shadow-2xl flex flex-col border-t-[3px] border-gold" aria-label="Bantuan">
                <header class="flex items-center gap-2.5 px-4 py-3 border-b border-slate-100">
                    <span class="card-ikon !bg-gold-50 !text-gold-700 !ring-gold/30"><x-ikon n="help" size="16" /></span>
                    <div class="flex-1 min-w-0"><div class="card-title">Bantuan</div><div class="card-sub truncate">{{ $judul ?: 'Halaman ini' }}</div></div>
                    <button type="button" @click="buka = false" class="btn btn-ghost btn-icon" aria-label="Tutup"><x-ikon n="x" size="16" /></button>
                </header>
                <div class="flex-1 overflow-y-auto scroll-halus px-4 py-3 space-y-3">
                    @if ($turHal)
                        <button type="button" @click="buka = false; $dispatch('tur-mulai', { kunci: @js($turHal) })" class="w-full flex items-center gap-3 rounded-xl bg-navy text-white px-3.5 py-3 text-left hover:bg-navy-700">
                            <span class="w-8 h-8 rounded-full bg-gold text-navy flex items-center justify-center shrink-0"><x-ikon n="pointer" size="16" /></span>
                            <span class="flex-1"><span class="block font-bold text-[13.5px]">Tunjukkan di layar</span><span class="block text-[12px] text-navy-100/80">Sorot bagian penting halaman ini satu per satu</span></span>
                        </button>
                    @endif
                    @forelse ($artikel as $p)
                        <details @if ($loop->first) open @endif class="group rounded-xl ring-1 ring-slate-200 bg-white">
                            <summary class="flex items-start gap-2 px-3.5 py-2.5 cursor-pointer list-none">
                                <span class="flex-1 min-w-0"><span class="block font-bold text-[13.5px] text-navy leading-snug">{{ $p->judul }}</span>
                                    @if ($p->ringkasan)<span class="block text-[12px] text-slate-500 mt-0.5">{{ \App\Models\Faq::isiAngka($p->ringkasan) }}</span>@endif</span>
                                <x-ikon n="chevron-down" size="16" class="text-slate-400 mt-0.5 transition-transform group-open:rotate-180" />
                            </summary>
                            <div class="px-3.5 pb-3 isi-panduan !text-[13px]">{{ $p->isiHtml() }}
                                <div class="flex flex-wrap gap-1.5 mt-2">
                                    @if ($p->tur && $p->tur === $turHal)
                                        <button type="button" @click="buka = false; $dispatch('tur-mulai', { kunci: @js($p->tur) })" class="btn btn-gold btn-sm"><x-ikon n="pointer" size="14" />Tunjukkan</button>
                                    @elseif ($p->urlTunjukkan())
                                        <a href="{{ $p->urlTunjukkan() }}" class="btn btn-gold btn-sm"><x-ikon n="pointer" size="14" />Tunjukkan</a>
                                    @endif
                                    <a href="{{ route('panduan.show', $p) }}" wire:navigate class="btn btn-soft btn-sm">Buka artikel</a>
                                </div>
                            </div>
                        </details>
                    @empty
                        @unless ($turHal)
                            <p class="text-[13px] text-slate-500">Belum ada panduan khusus untuk halaman ini. Coba Pusat Panduan atau tanya Asisten.</p>
                        @endunless
                    @endforelse

                    <div class="pt-2 grid gap-1.5">
                        @if ($turAwal)
                            <button type="button" @click="buka = false; $dispatch('tur-mulai', { kunci: @js($turAwal) })" class="navlink-terang"><x-ikon n="play" size="15" />Ulangi tur pengenalan</button>
                        @endif
                        <a href="{{ route('panduan.alur') }}" wire:navigate class="navlink-terang"><x-ikon n="map" size="15" />Peta alur skripsi</a>
                        <a href="{{ route('panduan.index') }}" wire:navigate class="navlink-terang"><x-ikon n="book" size="15" />Pusat Panduan</a>
                        <button type="button" @click="buka = false; Livewire.dispatch('asisten-buka')" class="navlink-terang"><x-ikon n="sparkles" size="15" />Tanya Asisten SIMTAMA</button>
                    </div>
                </div>
            </aside>
        </div>
    </template>
</div>
