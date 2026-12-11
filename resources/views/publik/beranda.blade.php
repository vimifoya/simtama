<x-layout-publik gelap>
    @php
        $alur = config('alur-skripsi');
        $fmt = fn ($p) => $p ? $p['mulai']->translatedFormat('j M').' – '.$p['selesai']->translatedFormat('j M Y') : '-';
        $chipGelap = ['chip-ok' => 'bd-chip-ok', 'chip-warn' => 'bd-chip-warn', 'chip-neutral' => 'bd-chip-neutral'];
        // Persentase waktu periode yang sudah berjalan (0–100) untuk bilah kemajuan.
        $jalan = function ($p) use ($periode) {
            if (! $p) return 0;
            $total = max(1, $p['mulai']->diffInSeconds($p['selesai']));
            return (int) round(min(1, max(0, $p['mulai']->diffInSeconds($periode['hari_ini'], false) / $total)) * 100);
        };
    @endphp

    {{-- ================= HERO ================= --}}
    <section class="relative overflow-hidden">
        <div class="absolute inset-0 bd-kisi pointer-events-none"></div>
        <div class="bd-cahaya w-[520px] h-[520px] -top-40 -left-40 bg-navy-600/50"></div>
        <div class="bd-cahaya w-[420px] h-[420px] top-10 -right-32 bg-gold/[.14]"></div>

        {{-- Orbit dekoratif: motif matahari Rafflesia/UNIB dalam gaya garis. --}}
        <svg aria-hidden="true" viewBox="-200 -200 400 400" class="absolute -right-40 -top-28 w-[560px] h-[560px] opacity-[.22] pointer-events-none hidden sm:block">
            <g class="bd-putar">
                <circle r="190" fill="none" stroke="#7C86C9" stroke-width=".8" stroke-dasharray="2 9"/>
                <circle r="150" fill="none" stroke="#FFD100" stroke-width=".8" stroke-dasharray="60 14 4 14"/>
                <circle cx="150" cy="0" r="4" fill="#FFD100"/>
            </g>
            <g class="bd-putar-balik">
                <circle r="112" fill="none" stroke="#C5CAE9" stroke-width=".6" stroke-dasharray="1 5"/>
                @for ($i = 0; $i < 17; $i++)
                    @php($a = $i / 17 * M_PI * 2)
                    <line x1="{{ round(cos($a) * 58) }}" y1="{{ round(sin($a) * 58) }}" x2="{{ round(cos($a) * 96) }}" y2="{{ round(sin($a) * 96) }}" stroke="#FFD100" stroke-width="3" stroke-linecap="round" opacity=".7"/>
                @endfor
            </g>
            <circle r="40" fill="url(#bdInti)"/>
            <defs><radialGradient id="bdInti"><stop offset="0" stop-color="#FFE680"/><stop offset="1" stop-color="#FFD100" stop-opacity=".2"/></radialGradient></defs>
        </svg>

        <div class="relative max-w-6xl mx-auto px-4 md:px-6 pt-10 pb-10 md:pt-16 md:pb-14 grid grid-cols-1 gap-8 lg:grid-cols-[minmax(0,1.25fr)_minmax(0,1fr)] items-center">
            <div class="bd-muncul">
                <p class="inline-flex items-center gap-2 text-[11px] font-bold text-gold tracking-[.14em] uppercase bg-gold/[.07] ring-1 ring-inset ring-gold/25 rounded-full pl-2 pr-3 py-1">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 text-emerald-400 bd-denyut"></span>
                    Prodi {{ pengaturan('prodi.nama') }} · {{ pengaturan('prodi.universitas') }}
                </p>
                <h1 class="mt-5 text-[34px] sm:text-[44px] md:text-[56px] leading-[1.02] font-extrabold text-white tracking-[-.03em]">
                    Sistem Informasi <span class="bd-teks-emas">Tugas Akhir</span> Mahasiswa
                </h1>
                <p class="mt-4 text-[15px] md:text-[16.5px] leading-relaxed text-navy-100/80 max-w-xl">
                    Dari pengajuan judul sampai lulus: Kompre, Seminar Proposal, Seminar Hasil, Sidang, log bimbingan, dan persetujuan dosen terpantau dalam satu sistem.
                </p>
                <div class="mt-6 flex gap-2.5 flex-wrap">
                    @if ($utama)
                        <a class="btn btn-gold !h-11 !px-5 !rounded-xl shadow-[0_8px_30px_-8px_rgba(255,209,0,.6)]" href="{{ route('unduh.panduan') }}"><x-ikon n="download" size="17" />Unduh {{ $utama->judul }}</a>
                    @endif
                    @auth
                        <a class="btn btn-line !h-11 !px-5 !rounded-xl" href="{{ route('dashboard') }}"><x-ikon n="gauge" size="17" />Buka dasbor</a>
                    @else
                        <a class="btn btn-line !h-11 !px-5 !rounded-xl" href="{{ route('login') }}"><x-ikon n="user" size="17" />Masuk ke SIMTAMA</a>
                    @endauth
                    <a class="btn btn-line !h-11 !px-4 !rounded-xl !ring-0 !bg-transparent text-navy-100/80 hover:!text-white" href="#alur"><x-ikon n="route" size="17" />Alur skripsi</a>
                </div>
            </div>

            {{-- Panel periode --}}
            <div class="bd-kaca p-1.5 bd-muncul" style="transition-delay:.1s">
                <div class="rounded-[14px] bg-[#0A0F33]/80 ring-1 ring-inset ring-white/[.06] overflow-hidden">
                    <div class="flex items-center justify-between gap-3 px-4 py-3 border-b border-white/[.06]">
                        <div class="flex items-center gap-2.5">
                            <span class="bd-ikon"><x-ikon n="calendar" size="17" /></span>
                            <div>
                                <div class="text-[14.5px] font-bold text-white leading-tight">Periode {{ $periode['hari_ini']->translatedFormat('F Y') }}</div>
                                <div class="text-[11.5px] text-navy-300">{{ $periode['hari_ini']->translatedFormat('l, j F Y') }}</div>
                            </div>
                        </div>
                        <span class="flex gap-1" aria-hidden="true"><i class="w-2 h-2 rounded-full bg-rose-400/70"></i><i class="w-2 h-2 rounded-full bg-amber-300/70"></i><i class="w-2 h-2 rounded-full bg-emerald-400/70"></i></span>
                    </div>
                    <div class="p-4 space-y-4">
                        @foreach ([['Sempro, Semhas, Sidang', 'ujian', 'awal bulan', 'layers'], ['Ujian Komprehensif', 'kompre', 'akhir bulan', 'clipboard']] as [$judul, $k, $ket, $ik])
                            @php($p = $periode[$k])
                            <div>
                                <div class="flex items-start justify-between gap-3">
                                    <div class="flex items-center gap-2.5 min-w-0">
                                        <x-ikon :n="$ik" size="16" class="text-navy-300 shrink-0" />
                                        <div class="min-w-0">
                                            <div class="font-semibold text-[13.5px] text-white">{{ $judul }}</div>
                                            <div class="text-[12px] text-navy-300">{{ $fmt($p) }} · {{ $ket }}</div>
                                        </div>
                                    </div>
                                    @if ($p)<span class="bd-chip {{ $chipGelap[$p['kelas']] ?? 'bd-chip-neutral' }} shrink-0"><span class="dot"></span>{{ $p['status'] }}</span>@endif
                                </div>
                                @if ($p)
                                    @php($pct = $jalan($p))
                                    <div class="mt-2.5 h-1.5 rounded-full bg-white/[.06] overflow-hidden" role="progressbar" aria-label="Waktu periode {{ $judul }} berjalan" aria-valuenow="{{ $pct }}" aria-valuemin="0" aria-valuemax="100">
                                        <div @class(['h-full rounded-full', 'bg-gradient-to-r from-emerald-500 to-emerald-300 bd-pindai' => $p['kelas'] === 'chip-ok', 'bg-white/20' => $p['kelas'] !== 'chip-ok']) style="width: {{ max($pct, 2) }}%"></div>
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                    <p class="px-4 py-2.5 border-t border-white/[.06] bg-white/[.02] text-[11.5px] text-navy-300 flex items-center gap-1.5">
                        <x-ikon n="clock" size="13" />Berikutnya: Sempro, Semhas, Sidang {{ $fmt($periode['ujian_berikutnya']) }}
                    </p>
                </div>
            </div>
        </div>

        {{-- Pita angka --}}
        <div class="relative max-w-6xl mx-auto px-4 md:px-6 pb-8">
            <dl class="grid grid-cols-2 md:grid-cols-4 gap-px rounded-2xl overflow-hidden bg-white/[.07] ring-1 ring-inset ring-white/[.07] bd-muncul">
                @foreach ([
                    ['Skripsi berjalan', $angka['berjalan'], 'book'],
                    ['Ujian terjadwal', $angka['terjadwal'], 'calendar'],
                    ['Lulus tahun '.now()->year, $angka['lulus'], 'graduation'],
                    ['Dosen aktif', $angka['dosen'], 'users'],
                ] as [$label, $nilai, $ik])
                    <div class="bg-[#080C28]/90 px-4 py-3.5 flex items-center gap-3">
                        <x-ikon :n="$ik" size="18" class="text-gold/80 shrink-0" />
                        <div class="min-w-0">
                            <dd class="text-xl md:text-2xl font-extrabold text-white tabular-nums leading-none">{{ number_format($nilai, 0, ',', '.') }}</dd>
                            <dt class="text-[11.5px] text-navy-300 mt-1 truncate">{{ $label }}</dt>
                        </div>
                    </div>
                @endforeach
            </dl>
        </div>
    </section>

    <main class="relative max-w-6xl mx-auto w-full px-4 md:px-6 pb-14">
        {{-- Pengumuman, jadwal, dan unduhan dibuat bagian terpisah selebar halaman (bukan berdampingan). --}}
        <div class="flex flex-col gap-5">

            {{-- ================= PENGUMUMAN ================= --}}
            <section id="pengumuman" class="min-w-0 bd-kaca p-4 md:p-5 scroll-mt-28 bd-muncul" aria-labelledby="hPeng">
                <div class="flex justify-between items-center gap-3 flex-wrap mb-3">
                    <div class="flex items-center gap-2.5">
                        <span class="bd-ikon"><x-ikon n="megaphone" size="17" /></span>
                        <div>
                            <h2 id="hPeng" class="bd-judul">Pengumuman</h2>
                            <p class="text-[12px] text-navy-300">Info terbaru dari prodi</p>
                        </div>
                    </div>
                    <div class="flex gap-1 overflow-x-auto p-1 rounded-xl bg-black/20 ring-1 ring-inset ring-white/[.06] max-w-full bd-tanpa-scrollbar">
                        <a href="{{ route('beranda') }}#pengumuman" @class(['bd-tab', 'bd-tab-on' => ! $kategori])>Semua</a>
                        @foreach (\App\Models\Pengumuman::KATEGORI as $k => $label)
                            <a href="{{ route('beranda', ['kategori' => $k]) }}#pengumuman" @class(['bd-tab', 'bd-tab-on' => $kategori === $k])>{{ $label }}</a>
                        @endforeach
                    </div>
                </div>
                <div class="grid gap-x-4 gap-y-0.5 md:grid-cols-2">
                    @forelse ($pengumuman as $p)
                        <a href="{{ route('pengumuman.show', $p) }}" class="group bd-baris">
                            <span class="flex gap-1.5 items-center flex-wrap mb-1.5">
                                @if ($p->disematkan)<span class="bd-chip bd-chip-emas"><x-ikon n="pin" size="11" />Disematkan</span>@endif
                                <span class="bd-chip {{ ['periode' => 'bd-chip-warn', 'jadwal' => 'bd-chip-info'][$p->kategori] ?? 'bd-chip-neutral' }}">{{ \App\Models\Pengumuman::KATEGORI[$p->kategori] ?? $p->kategori }}</span>
                                <span class="text-[11.5px] text-navy-300 tabular-nums">{{ ($p->terbit_pada ?? $p->created_at)->translatedFormat('j M Y') }}</span>
                            </span>
                            <span class="flex items-start gap-2">
                                <span class="flex-1 text-[15px] font-bold leading-snug text-slate-100 group-hover:text-gold">{{ $p->judul }}</span>
                                <x-ikon n="arrow-right" size="16" class="mt-0.5 text-navy-300 group-hover:text-gold group-hover:translate-x-0.5 transition-transform" />
                            </span>
                            <span class="block text-[13px] text-slate-400 mt-1 line-clamp-2 leading-relaxed">{{ \Illuminate\Support\Str::limit(strip_tags($p->isi), 180) }}</span>
                        </a>
                    @empty
                        <div class="md:col-span-2">@include('publik.partials.kosong-gelap', ['ikon' => 'megaphone', 'judul' => 'Belum ada pengumuman', 'pesan' => 'Pengumuman di kategori ini akan muncul di sini.'])</div>
                    @endforelse
                </div>
                <p class="text-[12px] text-navy-300 mt-3 pt-3 border-t border-white/[.06] flex items-center gap-1.5"><x-ikon n="bell" size="13" />Mahasiswa yang sudah masuk juga menerima pengumuman lewat email dan notifikasi.</p>
            </section>

                {{-- ================= JADWAL ================= --}}
                <section id="jadwal" class="bd-kaca p-4 md:p-5 scroll-mt-28 bd-muncul" aria-labelledby="hJadwal">
                    <div class="flex items-center gap-2.5 mb-3">
                        <span class="bd-ikon"><x-ikon n="clock" size="17" /></span>
                        <div>
                            <h2 id="hJadwal" class="bd-judul">Jadwal ujian terdekat</h2>
                            <p class="text-[12px] text-navy-300">Seminar terbuka untuk audiens, sah bila dihadiri minimal 15 mahasiswa.</p>
                        </div>
                    </div>
                    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                    @forelse ($jadwal as $u)
                        <div class="flex gap-3 rounded-xl p-3 bg-white/[.03] ring-1 ring-inset ring-white/[.07]">
                            <div class="w-12 shrink-0 rounded-xl bg-white/[.04] ring-1 ring-inset ring-white/[.08] text-center py-1.5 self-start">
                                <div class="text-[10px] font-bold uppercase text-gold/90 leading-none">{{ $u->jadwal_mulai->translatedFormat('M') }}</div>
                                <div class="text-lg font-extrabold text-white leading-tight tabular-nums">{{ $u->jadwal_mulai->format('j') }}</div>
                            </div>
                            <div class="min-w-0 flex-1">
                                <div class="flex items-center gap-1.5 flex-wrap">
                                    <span class="bd-chip {{ $u->jenis->value === 'sidang' ? 'bd-chip-emas' : 'bd-chip-info' }}">{{ $u->judulLengkap() }}</span>
                                    @if ($u->status === \App\Enums\StatusUjian::Berlangsung)<span class="bd-chip bd-chip-ok"><span class="dot"></span>Berlangsung</span>@endif
                                </div>
                                <div class="text-[13.5px] font-semibold text-white mt-1 leading-snug line-clamp-2">{{ $u->skripsi?->judul }}</div>
                                <div class="text-[12px] text-navy-300 mt-0.5 flex flex-wrap gap-x-3 gap-y-0.5">
                                    <span>{{ $u->skripsi?->mahasiswa?->nama }}</span>
                                    <span class="inline-flex items-center gap-1"><x-ikon n="clock" size="12" />{{ $u->jadwal_mulai->translatedFormat('D, H.i') }}</span>
                                    @if ($u->ruang)<span class="inline-flex items-center gap-1"><x-ikon n="map-pin" size="12" />{{ $u->ruang }}</span>@endif
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="sm:col-span-2 lg:col-span-3">@include('publik.partials.kosong-gelap', ['ikon' => 'calendar', 'judul' => 'Belum ada jadwal', 'pesan' => 'Jadwal diterbitkan Staf Prodi setelah periode pendaftaran ditutup.'])</div>
                    @endforelse
                    </div>
                </section>

                {{-- ================= UNDUHAN ================= --}}
                <section id="unduhan" class="bd-kaca p-4 md:p-5 scroll-mt-28 bd-muncul" aria-labelledby="hUnduh">
                    <div class="flex items-center gap-2.5 mb-3">
                        <span class="bd-ikon"><x-ikon n="download" size="17" /></span>
                        <div>
                            <h2 id="hUnduh" class="bd-judul">Unduhan</h2>
                            <p class="text-[12px] text-navy-300">Panduan dan template resmi</p>
                        </div>
                    </div>
                    @if ($utama)
                        <a href="{{ route('unduh.panduan') }}" class="group relative overflow-hidden flex gap-3 items-center rounded-xl p-3.5 bg-gradient-to-br from-gold/[.16] via-gold/[.06] to-transparent ring-1 ring-inset ring-gold/30 hover:ring-gold/60">
                            <span class="w-10 h-10 rounded-lg bg-gold text-navy flex items-center justify-center shrink-0 shadow-[0_0_24px_-4px_rgba(255,209,0,.6)]"><x-ikon n="book" size="19" /></span>
                            <span class="flex-1 min-w-0">
                                <span class="block font-bold text-[14px] text-white leading-snug">{{ $utama->judul }}</span>
                                <span class="block text-[11.5px] text-navy-100/70 tabular-nums">{{ strtoupper(pathinfo($utama->berkas->nama_asli, PATHINFO_EXTENSION)) }} · {{ $utama->berkas->ukuranTerbaca() }} · diperbarui {{ $utama->updated_at->translatedFormat('j M Y') }}</span>
                            </span>
                            <span class="w-8 h-8 rounded-full bg-white/10 text-white flex items-center justify-center group-hover:bg-gold group-hover:text-navy"><x-ikon n="download" size="16" /></span>
                        </a>
                    @endif
                    <div class="mt-3 grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
                        @foreach ($unduhan as $u)
                            <a href="{{ route('unduh.show', $u) }}" class="group flex items-center gap-3 p-2.5 rounded-xl bg-white/[.02] ring-1 ring-inset ring-white/[.06] hover:bg-white/[.05] hover:ring-white/[.12]" aria-label="Buka {{ $u->judul }}">
                                <span class="w-9 h-9 rounded-lg bg-white/[.05] text-navy-100 flex items-center justify-center shrink-0 ring-1 ring-inset ring-white/[.08] group-hover:text-gold"><x-ikon n="file" size="16" /></span>
                                <span class="flex-1 min-w-0">
                                    <span class="block font-semibold text-[13.5px] text-slate-100 leading-snug">{{ $u->judul }}</span>
                                    <span class="block text-[11.5px] text-navy-300 tabular-nums">{{ strtoupper(pathinfo($u->berkas->nama_asli, PATHINFO_EXTENSION)) }} · {{ $u->berkas->ukuranTerbaca() }}</span>
                                </span>
                                <x-ikon n="download" size="16" class="text-navy-300 group-hover:text-gold" />
                            </a>
                        @endforeach
                    </div>
                    @if (! $utama && $unduhan->isEmpty())
                        @include('publik.partials.kosong-gelap', ['ikon' => 'file', 'judul' => 'Belum ada berkas', 'pesan' => 'Panduan dan template akan tersedia di sini.'])
                    @endif
                </section>
        </div>

        {{-- ================= ALUR ================= --}}
        <section id="alur" class="min-w-0 bd-kaca p-4 md:p-6 mt-5 scroll-mt-28 bd-muncul" aria-labelledby="hAlur">
            <div class="flex justify-between items-start gap-3 flex-wrap mb-5">
                <div class="flex items-center gap-2.5">
                    <span class="bd-ikon"><x-ikon n="route" size="17" /></span>
                    <div>
                        <h2 id="hAlur" class="bd-judul">Alur skripsi</h2>
                        <p class="text-[12px] text-navy-300 max-w-xl">{{ $alur['jalur'][$jalur]['catatan'] }}</p>
                    </div>
                </div>
                <div class="flex gap-1 p-1 rounded-xl bg-black/20 ring-1 ring-inset ring-white/[.06] overflow-x-auto max-w-full bd-tanpa-scrollbar">
                    @foreach ($alur['jalur'] as $k => $j)
                        <a href="{{ route('beranda', ['jalur' => $k]) }}#alur" @class(['bd-tab', 'bd-tab-on' => $jalur === $k])>{{ $j['label'] }}</a>
                    @endforeach
                </div>
            </div>
            <ol class="bd-alur">
                @foreach (array_merge(array_map(fn ($s) => [$s, false], $alur['bersama']), array_map(fn ($s) => [$s, true], $alur['jalur'][$jalur]['tahap'])) as $n => [$s, $khusus])
                    <li class="bd-langkah">
                        <span @class([
                            'relative z-10 flex-none w-9 h-9 rounded-xl font-extrabold text-[13px] flex items-center justify-center tabular-nums ring-1 ring-inset',
                            'bg-[#0C1240] text-navy-100 ring-white/15' => ! $khusus,
                            'bg-gold text-navy ring-gold shadow-[0_0_22px_-4px_rgba(255,209,0,.7)]' => $khusus,
                        ])>{{ str_pad($n + 1, 2, '0', STR_PAD_LEFT) }}</span>
                        <div class="min-w-0 lg:mt-3">
                            <div @class(['font-bold text-[14px] leading-snug', 'text-white' => ! $khusus, 'text-gold' => $khusus])>{{ $s[0] }}</div>
                            <div class="text-[12.5px] text-slate-400 leading-relaxed mt-1">{{ $s[1] }}</div>
                        </div>
                    </li>
                @endforeach
            </ol>
            <div class="flex gap-x-5 gap-y-2 flex-wrap items-center mt-5 pt-4 border-t border-white/[.06] text-[12px] text-navy-100/70">
                <span class="inline-flex items-center gap-1.5"><span class="w-3 h-3 rounded bg-[#0C1240] ring-1 ring-white/25"></span>tahap bersama</span>
                <span class="inline-flex items-center gap-1.5"><span class="w-3 h-3 rounded bg-gold"></span>tahap khusus jalur</span>
                <span class="inline-flex items-start gap-1.5 basis-full md:basis-auto md:flex-1"><x-ikon n="info" size="14" class="mt-0.5 text-gold/80 shrink-0" />Hasil seminar dan sidang: Revisi Minor, Revisi Mayor, atau Ulang. Naskah fisik ke 2 pembimbing dan 2 penguji paling lambat H-3.</span>
            </div>
        </section>

        {{-- ================= AJAKAN ================= --}}
        @guest
            <section class="relative overflow-hidden mt-4 rounded-2xl p-5 md:p-7 bg-gradient-to-r from-navy-600/60 via-navy/70 to-[#0A0F33] ring-1 ring-inset ring-white/10 flex flex-wrap gap-4 items-center justify-between bd-muncul">
                <div class="absolute inset-0 bd-kisi opacity-60 pointer-events-none"></div>
                <div class="relative">
                    <p class="bd-label">Sudah punya akun?</p>
                    <p class="text-lg md:text-xl font-extrabold text-white mt-1">Pantau bimbingan dan pendaftaran ujianmu.</p>
                    <p class="text-[13px] text-navy-100/70 mt-0.5">Akun dibuat oleh Staf Prodi. Belum punya akun? Hubungi Staf Prodi.</p>
                </div>
                <a class="relative btn btn-gold !h-11 !px-5 !rounded-xl" href="{{ route('login') }}">Masuk sekarang <x-ikon n="arrow-right" size="16" /></a>
            </section>
        @endguest
    </main>

    <script>
        // Animasi muncul saat bagian terlihat; tanpa JS atau dengan reduced-motion semuanya langsung tampil.
        (function () {
            if (!('IntersectionObserver' in window)) return;
            document.documentElement.classList.add('bd-js');
            var io = new IntersectionObserver(function (es) {
                es.forEach(function (e) { if (e.isIntersecting) { e.target.classList.add('bd-tampak'); io.unobserve(e.target); } });
            }, { rootMargin: '0px 0px -8% 0px' });
            document.querySelectorAll('.bd-muncul').forEach(function (el) { io.observe(el); });
        })();
    </script>
</x-layout-publik>
