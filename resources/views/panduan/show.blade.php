<x-app-layout>
    <x-slot name="title">{{ $p->judul }}</x-slot>
    <div class="grid gap-4 xl:grid-cols-[minmax(0,1fr)_300px] items-start">
        <article class="card">
            <div class="flex flex-wrap items-center gap-2 mb-2">
                <a href="{{ route('panduan.index') }}" wire:navigate class="text-[12.5px] font-semibold text-navy-500 hover:underline inline-flex items-center gap-1"><x-ikon n="arrow-left" size="14" />Pusat panduan</a>
                <span class="chip chip-neutral ml-auto">{{ $p->labelPeran() }}</span>
            </div>
            @if ($p->ringkasan)<p class="text-[14.5px] text-slate-600 font-medium mb-2">{{ \App\Models\Faq::isiAngka($p->ringkasan) }}</p>@endif
            <div class="isi-panduan">{{ $p->isiHtml() }}</div>
            <div class="flex flex-wrap gap-2 mt-4 pt-3 border-t border-slate-100">
                @if ($p->urlTunjukkan())<a href="{{ $p->urlTunjukkan() }}" class="btn btn-gold"><x-ikon n="pointer" size="16" />Tunjukkan di layar</a>@endif
                @if ($p->urlHalaman())<a href="{{ $p->urlHalaman() }}" wire:navigate class="btn">Buka halaman <x-ikon n="arrow-right" size="15" /></a>@endif
                <a href="{{ route('panduan.pdf', $p) }}" target="_blank" class="btn btn-ghost"><x-ikon n="download" size="15" />PDF</a>
                @can('kelola-pengumuman')<a href="{{ route('kelola.panduan', ['ubah' => $p->id]) }}" wire:navigate class="btn btn-ghost ml-auto"><x-ikon n="pencil" size="15" />Ubah</a>@endcan
            </div>
        </article>
        @if ($lain->isNotEmpty())
            <aside class="card !py-3">
                <div class="card-title mb-1.5">Panduan lain</div>
                <div class="divide-y divide-slate-100">
                    @foreach ($lain as $x)
                        <a href="{{ route('panduan.show', $x) }}" wire:navigate class="block py-2 text-[13px] font-semibold text-slate-700 hover:text-navy">{{ $x->judul }}</a>
                    @endforeach
                </div>
            </aside>
        @endif
    </div>
</x-app-layout>
