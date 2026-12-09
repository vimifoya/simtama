<x-layout-publik :title="$p->judul">
    <main class="max-w-3xl mx-auto w-full px-3 md:px-5 py-5">
        <a href="{{ route('beranda') }}#pengumuman" class="text-sm text-navy-600 underline">&larr; Semua pengumuman</a>
        <article class="card mt-3">
            <div class="flex gap-1.5 items-center flex-wrap mb-2">
                <span class="chip chip-neutral">{{ \App\Models\Pengumuman::KATEGORI[$p->kategori] ?? $p->kategori }}</span>
                <span class="muted !text-xs">{{ ($p->terbit_pada ?? $p->created_at)->translatedFormat('l, j F Y') }}</span>
            </div>
            <h1 class="text-xl md:text-2xl font-extrabold text-navy leading-snug mb-3">{{ $p->judul }}</h1>
            <div class="text-[15px] leading-relaxed text-gray-800 whitespace-pre-line">{{ $p->isi }}</div>
        </article>
    </main>
</x-layout-publik>
