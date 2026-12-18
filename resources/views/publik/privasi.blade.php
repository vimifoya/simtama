<x-layout-publik :title="pengaturan('privasi.judul')">
    <main class="max-w-3xl mx-auto w-full px-4 md:px-6 py-6">
        <article class="card !p-5 md:!p-7 border-t-[3px] border-gold">
            <h1 class="text-2xl md:text-[28px] font-extrabold text-navy leading-tight tracking-tight mb-1">{{ pengaturan('privasi.judul') }}</h1>
            <p class="text-[12.5px] text-slate-400 mb-4">Versi {{ \App\Support\Privasi::versi() }}</p>
            <div class="teks-privasi text-[14.5px] leading-[1.75] text-slate-700 [&_p]:mb-3 [&_ul]:list-disc [&_ul]:pl-5 [&_ul]:mb-3 [&_strong]:text-navy">{{ $html }}</div>
        </article>
    </main>
</x-layout-publik>
