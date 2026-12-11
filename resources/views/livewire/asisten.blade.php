<div class="fixed z-50 right-3 bottom-3 sm:right-5 sm:bottom-5 print:hidden" x-data="{ gulir() { this.$nextTick(() => { const b = this.$refs.isi; if (b) b.scrollTop = b.scrollHeight }) } }" x-on:asisten-gulir.window="gulir()">
    @if ($buka)
        <section class="w-[min(92vw,380px)] h-[min(70vh,560px)] flex flex-col rounded-2xl bg-white shadow-2xl shadow-navy/30 ring-1 ring-slate-200 overflow-hidden animate-muncul" aria-label="Asisten SIMTAMA" x-init="gulir()">
            <header class="flex items-center gap-2.5 px-3.5 py-2.5 bg-navy text-white border-t-[3px] border-gold">
                <span class="w-8 h-8 rounded-full bg-gold text-navy flex items-center justify-center shrink-0"><x-ikon n="sparkles" size="16" /></span>
                <div class="min-w-0 flex-1 leading-tight"><div class="font-bold text-[14px]">Asisten SIMTAMA</div><div class="text-[11.5px] text-navy-100/80">Jawaban otomatis 24 jam</div></div>
                <button type="button" wire:click="$set('buka', false)" class="w-8 h-8 rounded-lg hover:bg-white/10 flex items-center justify-center" aria-label="Tutup"><x-ikon n="x" size="16" /></button>
            </header>
            <div x-ref="isi" class="flex-1 overflow-y-auto px-3 py-3 space-y-2.5 bg-slate-50">
                @foreach ($pesan as $i => $p)
                    @if ($p['dari'] === 'saya')
                        <div class="flex justify-end" wire:key="p{{ $i }}"><div class="max-w-[85%] rounded-2xl rounded-br-md bg-navy text-white px-3 py-2 text-[13px] leading-snug whitespace-pre-line">{{ $p['teks'] }}</div></div>
                    @else
                        <div class="flex flex-col items-start gap-1.5" wire:key="p{{ $i }}">
                            <div class="max-w-[90%] rounded-2xl rounded-bl-md bg-white ring-1 ring-slate-200 px-3 py-2 text-[13px] leading-relaxed text-slate-700 whitespace-pre-line">{{ $p['teks'] }}</div>
                            @if (! empty($p['tunjuk']))
                                @if ($p['tunjuk']['sini'])
                                    <button type="button" x-on:click="$wire.set('buka', false); $dispatch('tur-mulai', { kunci: @js($p['tunjuk']['kunci']) })" class="btn btn-sm !h-7"><x-ikon n="pointer" size="13" />Tunjukkan di layar</button>
                                @else
                                    <a href="{{ $p['tunjuk']['url'] }}" class="btn btn-sm !h-7"><x-ikon n="pointer" size="13" />Tunjukkan di layar</a>
                                @endif
                            @endif
                            @if (! empty($p['tautan']))
                                <div class="flex flex-wrap gap-1.5">@foreach ($p['tautan'] as [$label, $url])@php($luar = ! str_starts_with($url, url('/')))<a href="{{ $url }}" @if ($luar) target="_blank" rel="noopener" @endif class="btn btn-gold btn-sm !h-7">{{ $label }} <x-ikon n="{{ str_starts_with($url, 'mailto:') ? 'mail' : ($luar ? 'phone' : 'arrow-right') }}" size="13" /></a>@endforeach</div>
                            @endif
                            @if (! empty($p['log']))
                                <div class="flex items-center gap-1 text-[11.5px] text-slate-400">
                                    @if ($p['nilai'] === null)
                                        <span>Membantu?</span>
                                        <button type="button" wire:click="nilai({{ $i }}, 1)" class="w-6 h-6 rounded-md hover:bg-emerald-50 hover:text-emerald-600" aria-label="Membantu">👍</button>
                                        <button type="button" wire:click="nilai({{ $i }}, -1)" class="w-6 h-6 rounded-md hover:bg-rose-50 hover:text-rose-600" aria-label="Kurang tepat">👎</button>
                                    @else
                                        <span>{{ $p['nilai'] > 0 ? 'Terima kasih!' : 'Terima kasih, akan diperbaiki staf.' }}</span>
                                    @endif
                                </div>
                            @endif
                            @if (! empty($p['saran']) && $loop->last)
                                <div class="flex flex-wrap gap-1.5">@foreach ($p['saran'] as $s)<button type="button" wire:click="kirim(@js($s))" class="text-left text-[12px] font-semibold text-navy bg-navy-50 hover:bg-navy-100 ring-1 ring-inset ring-navy-100 rounded-full px-2.5 py-1">{{ $s }}</button>@endforeach</div>
                            @endif
                        </div>
                    @endif
                @endforeach
                <div wire:loading wire:target="kirim" class="text-[12px] text-slate-400 px-1">Mengetik…</div>
            </div>
            <form wire:submit="kirim" class="flex items-center gap-2 p-2.5 border-t border-slate-200 bg-white">
                <input wire:model="tanya" maxlength="300" class="field !h-9 flex-1" placeholder="Tulis pertanyaan…" autocomplete="off" aria-label="Pertanyaan" x-init="$el.focus()">
                <button class="btn btn-icon !h-9 !w-9 shrink-0" aria-label="Kirim"><x-ikon n="send" size="15" /></button>
            </form>
            @if ($kontak)<a href="{{ $kontak }}" class="text-center text-[11.5px] text-slate-500 hover:text-navy py-1.5 border-t border-slate-100 bg-white">Belum terjawab? Hubungi Staf Prodi</a>@endif
        </section>
    @else
        <button type="button" wire:click="$set('buka', true)" data-tur="asisten" class="group flex items-center gap-2 h-12 pl-3 pr-4 rounded-full bg-navy text-white shadow-xl shadow-navy/30 ring-2 ring-gold/80 hover:bg-navy-700" aria-label="Tanya SIMTAMA">
            <span class="w-7 h-7 rounded-full bg-gold text-navy flex items-center justify-center"><x-ikon n="sparkles" size="15" /></span>
            <span class="text-[13.5px] font-bold hidden sm:inline">Tanya SIMTAMA</span>
        </button>
    @endif
</div>
