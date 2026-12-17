<x-layout-publik title="Arsip skripsi">
    <main class="max-w-5xl mx-auto w-full px-4 md:px-6 py-6">
        <a href="{{ route('beranda') }}#arsip" class="inline-flex items-center gap-1.5 text-[13px] font-semibold text-navy-600 hover:underline"><x-ikon n="arrow-left" size="15" />Beranda</a>
        <h1 class="text-2xl md:text-[28px] font-extrabold text-navy leading-tight tracking-tight mt-2">Arsip skripsi</h1>
        <p class="text-[13.5px] text-slate-500 mt-1">Skripsi mahasiswa {{ pengaturan('prodi.nama') }} yang sudah lulus.</p>

        <form method="GET" class="flex flex-wrap gap-2 mt-4">
            <div class="field-cari flex-1 min-w-[200px]"><x-ikon n="search" size="15" /><input type="search" name="q" value="{{ $q }}" placeholder="Cari judul, abstrak, nama, pembimbing" class="field"></div>
            <select name="kbk" class="field !w-auto" onchange="this.form.submit()"><option value="">Semua KBK</option>@foreach (pengaturan('kbk.daftar') as $k)<option @selected($kbk === $k)>{{ $k }}</option>@endforeach</select>
            <select name="tahun" class="field !w-auto" onchange="this.form.submit()"><option value="">Semua tahun</option>@foreach ($tahunList as $t)<option value="{{ $t }}" @selected($tahun === $t)>{{ $t }}</option>@endforeach</select>
            <button class="btn"><x-ikon n="search" size="15" />Cari</button>
        </form>

        <p class="text-[12.5px] text-slate-500 mt-3">{{ $rows->total() }} skripsi</p>
        @if ($rows->isNotEmpty())
            <div class="grid gap-3 md:grid-cols-2 mt-2">
                @foreach ($rows as $s)
                    @include('publik.partials.kartu-arsip', ['s' => $s])
                @endforeach
            </div>
            <div class="mt-4">{{ $rows->links() }}</div>
        @else
            <div class="card mt-2"><x-kosong ikon="search" judul="Tidak ditemukan" pesan="Coba kata kunci, KBK, atau tahun lain." /></div>
        @endif
    </main>
</x-layout-publik>
