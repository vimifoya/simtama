<x-layout-publik>
    <section class="relative overflow-hidden bg-gradient-to-br from-navy via-navy to-navy-900 text-navy-100">
        <svg aria-hidden="true" viewBox="-160 -160 320 320" class="absolute -right-28 -top-24 w-[420px] h-[420px] opacity-[.13] pointer-events-none">
            @for ($i = 0; $i < 17; $i++)
                @php($a = $i / 17 * M_PI * 2)
                <line x1="{{ round(cos($a) * 64) }}" y1="{{ round(sin($a) * 64) }}" x2="{{ round(cos($a) * 150) }}" y2="{{ round(sin($a) * 150) }}" stroke="#FFD100" stroke-width="6" stroke-linecap="round"/>
            @endfor
            <circle r="46" fill="#FFD100"/>
        </svg>
        <div class="absolute inset-x-0 bottom-0 h-24 bg-gradient-to-t from-navy-900/60 to-transparent pointer-events-none"></div>
        <div class="relative max-w-6xl mx-auto px-4 md:px-6 pt-8 pb-16 md:pt-12 md:pb-20 flex gap-6 flex-wrap items-center">
            <div class="flex-[1_1_440px]">
                <p class="inline-flex items-center gap-2 text-[11.5px] font-bold text-gold tracking-[.1em] uppercase bg-gold/10 ring-1 ring-gold/25 rounded-full px-3 py-1">
                    <x-ikon n="graduation" size="14" />Prodi {{ pengaturan('prodi.nama') }} · {{ pengaturan('prodi.universitas') }}
                </p>
                <h1 class="mt-4 text-[28px] md:text-[42px] leading-[1.1] font-extrabold text-white tracking-tight">Sistem Informasi<br class="hidden md:block"> Tugas Akhir Mahasiswa</h1>
                <p class="mt-3 text-[15px] md:text-base leading-relaxed text-navy-100/90 max-w-xl">Pendaftaran Kompre, Seminar Proposal, Seminar Hasil, dan Sidang Skripsi, beserta log bimbingan dan persetujuan dosen, dalam satu tempat.</p>
                <div class="mt-5 flex gap-2.5 flex-wrap">
                    @if ($utama)
                        <a class="btn btn-gold !h-10 !px-4" href="{{ route('unduh.panduan') }}"><x-ikon n="download" size="17" />Unduh {{ $utama->judul }}</a>
                    @endif
                    <a class="btn btn-line !h-10 !px-4" href="#alur"><x-ikon n="route" size="17" />Lihat alur skripsi</a>
                </div>
            </div>
            <x-periode-card :periode="$periode" class="flex-[1_1_320px] max-w-md shadow-2xl shadow-navy-950/40 !ring-0" />
        </div>
    </section>

    <main class="relative max-w-6xl mx-auto w-full px-4 md:px-6 pb-10 -mt-8">
        <div class="grid gap-4 lg:grid-cols-[minmax(0,1.6fr)_minmax(0,1fr)] items-start">
            <section id="pengumuman" class="card scroll-mt-20" aria-labelledby="hPeng">
                <div class="flex justify-between items-center gap-3 flex-wrap mb-2">
                    <div class="flex items-center gap-2.5">
                        <span class="card-ikon"><x-ikon n="megaphone" size="16" /></span>
                        <h2 id="hPeng" class="h2">Pengumuman</h2>
                    </div>
                    <div class="flex gap-1.5 overflow-x-auto -mx-1 px-1 pb-0.5">
                        <a href="{{ route('beranda') }}#pengumuman" @class(['tab', 'tab-on' => ! $kategori])>Semua</a>
                        @foreach (\App\Models\Pengumuman::KATEGORI as $k => $label)
                            <a href="{{ route('beranda', ['kategori' => $k]) }}#pengumuman" @class(['tab', 'tab-on' => $kategori === $k])>{{ $label }}</a>
                        @endforeach
                    </div>
                </div>
                <div class="divide-y divide-slate-100">
                    @forelse ($pengumuman as $p)
                        <a href="{{ route('pengumuman.show', $p) }}" class="group block -mx-2 px-2 py-3 rounded-lg hover:bg-navy-50/50">
                            <span class="flex gap-1.5 items-center flex-wrap mb-1">
                                @if ($p->disematkan)<span class="chip chip-navy"><x-ikon n="pin" size="11" />Disematkan</span>@endif
                                <span class="chip {{ ['periode' => 'chip-warn', 'jadwal' => 'chip-info'][$p->kategori] ?? 'chip-neutral' }}">{{ \App\Models\Pengumuman::KATEGORI[$p->kategori] ?? $p->kategori }}</span>
                                <span class="text-[12px] text-slate-400">{{ ($p->terbit_pada ?? $p->created_at)->translatedFormat('j M Y') }}</span>
                            </span>
                            <span class="flex items-start gap-2">
                                <span class="flex-1 text-[15px] font-bold leading-snug text-slate-800 group-hover:text-navy-600">{{ $p->judul }}</span>
                                <x-ikon n="chevron-right" size="16" class="mt-0.5 text-slate-300 group-hover:text-navy-600 group-hover:translate-x-0.5 transition-transform" />
                            </span>
                            <span class="block text-[13px] text-slate-500 mt-0.5 line-clamp-2">{{ \Illuminate\Support\Str::limit(strip_tags($p->isi), 180) }}</span>
                        </a>
                    @empty
                        <x-kosong ikon="megaphone" judul="Belum ada pengumuman" pesan="Pengumuman di kategori ini akan muncul di sini." />
                    @endforelse
                </div>
                <p class="text-[12px] text-slate-400 mt-2 pt-2 border-t border-slate-100 flex items-center gap-1.5"><x-ikon n="mail" size="13" />Mahasiswa yang sudah masuk juga menerima pengumuman lewat email dan notifikasi.</p>
            </section>

            <div class="flex flex-col gap-4">
                <section id="unduhan" class="card scroll-mt-20" aria-labelledby="hUnduh">
                    <div class="flex items-center gap-2.5 mb-3">
                        <span class="card-ikon"><x-ikon n="download" size="16" /></span>
                        <h2 id="hUnduh" class="h2">Unduhan</h2>
                    </div>
                    @if ($utama)
                        <a href="{{ route('unduh.panduan') }}" class="group relative overflow-hidden flex gap-3 items-center rounded-xl p-3.5 bg-gradient-to-br from-navy to-navy-600 text-white shadow-lg shadow-navy/20 hover:shadow-navy/30">
                            <span class="w-10 h-10 rounded-lg bg-gold text-navy flex items-center justify-center shrink-0"><x-ikon n="book" size="19" /></span>
                            <span class="flex-1 min-w-0">
                                <span class="block font-bold text-[14.5px] leading-snug">{{ $utama->judul }}</span>
                                <span class="block text-[12px] text-navy-100/80">{{ strtoupper(pathinfo($utama->berkas->nama_asli, PATHINFO_EXTENSION)) }} · {{ $utama->berkas->ukuranTerbaca() }} · diperbarui {{ $utama->updated_at->translatedFormat('j M Y') }}</span>
                            </span>
                            <span class="w-8 h-8 rounded-full bg-white/10 flex items-center justify-center group-hover:bg-gold group-hover:text-navy"><x-ikon n="download" size="16" /></span>
                        </a>
                    @endif
                    <div class="mt-1 divide-y divide-slate-100">
                        @foreach ($unduhan as $u)
                            <a href="{{ route('unduh.show', $u) }}" class="group flex items-center gap-3 py-2.5 -mx-2 px-2 rounded-lg hover:bg-navy-50/50" aria-label="Unduh {{ $u->judul }}">
                                <span class="w-9 h-9 rounded-lg bg-navy-50 text-navy flex items-center justify-center shrink-0 ring-1 ring-inset ring-navy-100/60"><x-ikon n="file" size="16" /></span>
                                <span class="flex-1 min-w-0">
                                    <span class="block font-semibold text-[13.5px] text-slate-800 leading-snug">{{ $u->judul }}</span>
                                    <span class="block text-[12px] text-slate-400">{{ strtoupper(pathinfo($u->berkas->nama_asli, PATHINFO_EXTENSION)) }} · {{ $u->berkas->ukuranTerbaca() }}</span>
                                </span>
                                <x-ikon n="download" size="16" class="text-slate-300 group-hover:text-navy-600" />
                            </a>
                        @endforeach
                    </div>
                    @if (! $utama && $unduhan->isEmpty())
                        <x-kosong ikon="file" judul="Belum ada berkas" pesan="Panduan dan template akan tersedia di sini." />
                    @endif
                </section>

                <section id="jadwal" class="card scroll-mt-20" aria-labelledby="hJadwal">
                    <div class="flex items-center gap-2.5 mb-1">
                        <span class="card-ikon"><x-ikon n="clock" size="16" /></span>
                        <h2 id="hJadwal" class="h2">Jadwal ujian terdekat</h2>
                    </div>
                    <p class="muted">Terbuka untuk audiens. Seminar sah jika dihadiri minimal 15 mahasiswa.</p>
                    {{-- Diisi pada fase penjadwalan ujian. --}}
                    <x-kosong ikon="calendar" judul="Belum ada jadwal" pesan="Jadwal diterbitkan Staf Prodi setelah periode pendaftaran ditutup." class="!py-6" />
                </section>
            </div>
        </div>

        @php($alur = config('alur-skripsi'))
        <section id="alur" class="card mt-4 scroll-mt-20" aria-labelledby="hAlur">
            <div class="flex justify-between items-center gap-3 flex-wrap mb-1">
                <div class="flex items-center gap-2.5">
                    <span class="card-ikon"><x-ikon n="route" size="16" /></span>
                    <h2 id="hAlur" class="h2">Alur skripsi</h2>
                </div>
                <div class="flex gap-1.5 flex-wrap">
                    @foreach ($alur['jalur'] as $k => $j)
                        <a href="{{ route('beranda', ['jalur' => $k]) }}#alur" @class(['tab', 'tab-on' => $jalur === $k])>{{ $j['label'] }}</a>
                    @endforeach
                </div>
            </div>
            <p class="muted mb-2">{{ $alur['jalur'][$jalur]['catatan'] }}</p>
            <ol class="grid md:grid-cols-2 gap-x-8">
                @foreach (array_merge(array_map(fn ($s) => [$s, false], $alur['bersama']), array_map(fn ($s) => [$s, true], $alur['jalur'][$jalur]['tahap'])) as $n => [$s, $khusus])
                    <li class="relative flex gap-3 py-3 border-b border-dashed border-slate-200">
                        <span @class(['relative z-10 flex-none w-8 h-8 rounded-full font-extrabold text-[13px] flex items-center justify-center ring-4 ring-white', 'bg-navy text-gold' => ! $khusus, 'bg-gold text-navy' => $khusus])>{{ $n + 1 }}</span>
                        <div class="min-w-0"><div class="font-bold text-[14.5px] text-slate-800">{{ $s[0] }}</div><div class="text-[13px] text-slate-500 leading-relaxed mt-0.5">{{ $s[1] }}</div></div>
                    </li>
                @endforeach
            </ol>
            <div class="flex gap-x-4 gap-y-2 flex-wrap items-center mt-3 text-[12.5px] text-slate-600">
                <span class="inline-flex items-center gap-1.5"><span class="w-3 h-3 rounded-full bg-navy"></span>tahap bersama</span>
                <span class="inline-flex items-center gap-1.5"><span class="w-3 h-3 rounded-full bg-gold"></span>tahap khusus jalur</span>
                <span class="inline-flex items-start gap-1.5 basis-full md:basis-auto"><x-ikon n="info" size="14" class="mt-0.5 text-navy-300" />Hasil seminar dan sidang: Revisi Minor, Revisi Mayor, atau Ulang. Naskah fisik ke 2 pembimbing dan 2 penguji paling lambat H-3.</span>
            </div>
        </section>
    </main>
</x-layout-publik>
