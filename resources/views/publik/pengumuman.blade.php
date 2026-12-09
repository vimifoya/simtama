<x-layout-publik :title="$p->judul">
    <main class="max-w-3xl mx-auto w-full px-4 md:px-6 py-6">
        <a href="{{ route('beranda') }}#pengumuman" class="inline-flex items-center gap-1.5 text-[13px] font-semibold text-navy-600 hover:underline"><x-ikon n="arrow-left" size="15" />Semua pengumuman</a>
        <article class="card !p-5 md:!p-7 mt-3 border-t-[3px] border-gold">
            <div class="flex gap-1.5 items-center flex-wrap mb-3">
                <span class="chip chip-neutral">{{ \App\Models\Pengumuman::KATEGORI[$p->kategori] ?? $p->kategori }}</span>
                <span class="text-[12.5px] text-slate-400 inline-flex items-center gap-1"><x-ikon n="calendar" size="13" />{{ ($p->terbit_pada ?? $p->created_at)->translatedFormat('l, j F Y') }}</span>
            </div>
            <h1 class="text-2xl md:text-[28px] font-extrabold text-navy leading-tight tracking-tight mb-4">{{ $p->judul }}</h1>
            <div class="text-[15px] leading-[1.75] text-slate-700 whitespace-pre-line">{{ $p->isi }}</div>
        </article>
    </main>
</x-layout-publik>
