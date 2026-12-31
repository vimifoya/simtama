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

        {{-- Orbit dekoratif dengan ornamen </> di tengah. --}}
        <svg aria-hidden="true" viewBox="-200 -200 400 400" class="absolute -right-40 -top-28 w-[560px] h-[560px] opacity-[.22] pointer-events-none hidden sm:block">
            <g class="bd-putar">
                <circle r="190" fill="none" stroke="#7C86C9" stroke-width=".8" stroke-dasharray="2 9"/>
                <circle r="150" fill="none" stroke="#FFD100" stroke-width=".8" stroke-dasharray="60 14 4 14"/>
                <circle cx="150" cy="0" r="4" fill="#FFD100"/>
            </g>
            <g class="bd-putar-balik">
                <circle r="112" fill="none" stroke="#C5CAE9" stroke-width=".6" stroke-dasharray="1 5"/>
            </g>
            <circle r="70" fill="url(#bdInti)" opacity=".35"/>
            <x-ornamen-kode :skala="0.9" tebal="7" />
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

    <main class="relative max-w-6xl mx-auto w-full px-4 md:px-6 pb-16">
        {{-- Pengumuman, jadwal, dan unduhan dibuat bagian terpisah selebar halaman (bukan berdampingan). --}}

        {{-- ================= PENGUMUMAN ================= --}}
        <section id="pengumuman" class="scroll-mt-28 pt-6 md:pt-10 bd-muncul" aria-labelledby="hPeng">
            @include('publik.partials.kepala-bagian', ['no' => '01', 'eyebrow' => 'Info prodi', 'id' => 'hPeng', 'judul' => 'Pengumuman', 'sub' => 'Kabar terbaru tentang periode pendaftaran, jadwal, dan panduan.'])
            <div class="flex gap-1 overflow-x-auto p-1 rounded-xl bg-white/[.03] ring-1 ring-inset ring-white/[.07] w-fit max-w-full bd-tanpa-scrollbar mb-4">
                <a href="{{ route('beranda') }}#pengumuman" @class(['bd-tab', 'bd-tab-on' => ! $kategori])>Semua</a>
                @foreach (\App\Models\Pengumuman::KATEGORI as $k => $label)
                    <a href="{{ route('beranda', ['kategori' => $k]) }}#pengumuman" @class(['bd-tab', 'bd-tab-on' => $kategori === $k])>{{ $label }}</a>
                @endforeach
            </div>
            @php($sorot = $pengumuman->first())
            @php($chipKat = fn ($p) => ['periode' => 'bd-chip-warn', 'jadwal' => 'bd-chip-info', 'panduan' => 'bd-chip-ok'][$p->kategori] ?? 'bd-chip-neutral')
            @if ($sorot)
                <div class="grid gap-4 lg:grid-cols-5">
                    {{-- Pengumuman sorotan (disematkan / terbaru) --}}
                    <a href="{{ route('pengumuman.show', $sorot) }}" @class(['group relative overflow-hidden rounded-2xl p-5 md:p-6 flex flex-col ring-1 ring-inset transition', 'lg:col-span-3' => $pengumuman->count() > 1, 'lg:col-span-5' => $pengumuman->count() === 1,
                        'bg-gradient-to-br from-gold/[.13] via-[#0E1440] to-[#0A0F33] ring-gold/25 hover:ring-gold/50'])>
                        <div class="absolute -right-16 -top-16 w-56 h-56 rounded-full bg-gold/10 blur-3xl pointer-events-none"></div>
                        <span class="relative flex gap-1.5 items-center flex-wrap">
                            @if ($sorot->disematkan)<span class="bd-chip bd-chip-emas"><x-ikon n="pin" size="11" />Disematkan</span>@else<span class="bd-chip bd-chip-emas"><x-ikon n="sparkles" size="11" />Terbaru</span>@endif
                            <span class="bd-chip {{ $chipKat($sorot) }}">{{ \App\Models\Pengumuman::KATEGORI[$sorot->kategori] ?? $sorot->kategori }}</span>
                            <span class="text-[12px] text-navy-100/70 tabular-nums">{{ ($sorot->terbit_pada ?? $sorot->created_at)->translatedFormat('l, j F Y') }}</span>
                        </span>
                        <span class="relative block mt-4 text-xl md:text-[26px] font-extrabold leading-tight text-white tracking-tight group-hover:text-gold transition-colors">{{ $sorot->judul }}</span>
                        <span class="relative block mt-2.5 text-[14px] text-slate-300/90 leading-relaxed line-clamp-4 max-w-2xl">{{ \Illuminate\Support\Str::limit(strip_tags($sorot->isi), 320) }}</span>
                        <span class="relative mt-auto pt-5 inline-flex items-center gap-1.5 text-[13px] font-bold text-gold">Baca selengkapnya <x-ikon n="arrow-right" size="15" class="group-hover:translate-x-1 transition-transform" /></span>
                    </a>
                    @if ($pengumuman->count() > 1)
                        <div class="lg:col-span-2 bd-kaca p-2 flex flex-col self-start w-full">
                            @foreach ($pengumuman->skip(1)->take(5) as $p)
                                <a href="{{ route('pengumuman.show', $p) }}" class="group flex gap-3 rounded-xl p-3 hover:bg-white/[.04] {{ ! $loop->last ? 'border-b border-white/[.05]' : '' }}">
                                    <span class="w-11 shrink-0 text-center pt-0.5">
                                        <span class="block text-[10px] font-bold uppercase text-gold/80 leading-none">{{ ($p->terbit_pada ?? $p->created_at)->translatedFormat('M') }}</span>
                                        <span class="block text-xl font-extrabold text-white leading-tight tabular-nums">{{ ($p->terbit_pada ?? $p->created_at)->format('j') }}</span>
                                    </span>
                                    <span class="min-w-0 flex-1">
                                        <span class="flex items-center gap-1.5 flex-wrap">
                                            @if ($p->disematkan)<x-ikon n="pin" size="12" class="text-gold" />@endif
                                            <span class="bd-chip {{ $chipKat($p) }}">{{ \App\Models\Pengumuman::KATEGORI[$p->kategori] ?? $p->kategori }}</span>
                                        </span>
                                        <span class="block mt-1 text-[14px] font-bold leading-snug text-slate-100 group-hover:text-gold line-clamp-2">{{ $p->judul }}</span>
                                        <span class="block text-[12.5px] text-slate-400 mt-0.5 line-clamp-1">{{ \Illuminate\Support\Str::limit(strip_tags($p->isi), 110) }}</span>
                                    </span>
                                    <x-ikon n="arrow-right" size="15" class="mt-5 text-navy-300 group-hover:text-gold shrink-0" />
                                </a>
                            @endforeach
                        </div>
                    @endif
                </div>
            @else
                @include('publik.partials.kosong-gelap', ['ikon' => 'megaphone', 'judul' => 'Belum ada pengumuman', 'pesan' => 'Pengumuman di kategori ini akan muncul di sini.'])
            @endif
            <p class="text-[12px] text-navy-300 mt-3 flex items-center gap-1.5"><x-ikon n="bell" size="13" />Mahasiswa yang sudah masuk juga menerima pengumuman lewat email dan notifikasi.</p>
        </section>

        {{-- ================= JADWAL ================= --}}
        <section id="jadwal" class="scroll-mt-28 pt-12 md:pt-16 bd-muncul" aria-labelledby="hJadwal">
            @include('publik.partials.kepala-bagian', ['no' => '02', 'eyebrow' => 'Terbuka untuk audiens', 'id' => 'hJadwal', 'judul' => 'Jadwal ujian terdekat', 'sub' => 'Seminar sah bila dihadiri minimal 15 mahasiswa. Datang dan catat kehadiranmu ke staf prodi.'])
            @if ($jadwal->isNotEmpty())
                <div class="grid gap-3 md:grid-cols-2 lg:grid-cols-3">
                    @foreach ($jadwal as $u)
                        @php($sidang = $u->jenis->value === 'sidang')
                        <article class="group relative overflow-hidden rounded-2xl bg-white/[.03] ring-1 ring-inset ring-white/[.08] hover:ring-white/[.16] hover:bg-white/[.045] transition flex flex-col">
                            <div @class(['h-1 w-full', 'bg-gradient-to-r from-gold to-gold/20' => $sidang, 'bg-gradient-to-r from-sky-400 to-sky-400/10' => ! $sidang])></div>
                            <div class="p-4 flex gap-3.5 flex-1">
                                <div class="w-14 shrink-0 rounded-xl bg-[#0C1240] ring-1 ring-inset ring-white/10 text-center py-2 self-start">
                                    <div class="text-[10px] font-bold uppercase text-gold leading-none">{{ $u->jadwal_mulai->translatedFormat('M') }}</div>
                                    <div class="text-2xl font-extrabold text-white leading-tight tabular-nums">{{ $u->jadwal_mulai->format('j') }}</div>
                                    <div class="text-[10px] font-semibold text-navy-300 leading-none">{{ $u->jadwal_mulai->translatedFormat('D') }}</div>
                                </div>
                                <div class="min-w-0 flex-1">
                                    <div class="flex items-center gap-1.5 flex-wrap">
                                        <span class="bd-chip {{ $sidang ? 'bd-chip-emas' : 'bd-chip-info' }}">{{ $u->judulLengkap() }}</span>
                                        @if ($u->status === \App\Enums\StatusUjian::Berlangsung)<span class="bd-chip bd-chip-ok"><span class="w-1.5 h-1.5 rounded-full bg-emerald-400 text-emerald-400 bd-denyut"></span>Berlangsung</span>@endif
                                        @if ($u->diubah_at)<span class="bd-chip bd-chip-emas">Jadwal diubah</span>@endif
                                    </div>
                                    <h3 class="text-[14px] font-bold text-white mt-1.5 leading-snug line-clamp-2">{{ $u->skripsi?->judul }}</h3>
                                    <p class="text-[12.5px] text-slate-400 mt-1 truncate">{{ $u->skripsi?->mahasiswa?->nama }}</p>
                                </div>
                            </div>
                            <div class="px-4 py-2.5 border-t border-white/[.06] bg-black/10 flex items-center gap-x-4 gap-y-1 flex-wrap text-[12px] text-navy-100/80">
                                <span class="inline-flex items-center gap-1.5 font-semibold tabular-nums"><x-ikon n="clock" size="13" class="text-gold/80" />{{ $u->jadwal_mulai->format('H.i') }} WIB</span>
                                @if ($u->ruang || $u->mode)<span class="inline-flex items-center gap-1.5 min-w-0"><x-ikon n="map-pin" size="13" class="text-gold/80 shrink-0" /><span class="truncate">{{ $u->mode === 'daring' ? 'Daring' : $u->ruang.($u->mode === 'hibrid' ? ' + daring' : '') }}</span></span>@endif
                            </div>
                        </article>
                    @endforeach
                </div>
            @else
                @include('publik.partials.kosong-gelap', ['ikon' => 'calendar', 'judul' => 'Belum ada jadwal', 'pesan' => 'Jadwal diterbitkan Staf Prodi setelah periode pendaftaran ditutup.'])
            @endif
        </section>

        {{-- ================= TAWARAN JUDUL ================= --}}
        <section id="tawaran" class="scroll-mt-28 pt-12 md:pt-16 bd-muncul" aria-labelledby="hTawaran">
            @include('publik.partials.kepala-bagian', ['no' => '03', 'eyebrow' => 'Dari dosen', 'id' => 'hTawaran', 'judul' => 'Judul tawaran dosen', 'sub' => 'Masuk ke SIMTAMA untuk menyatakan minat. Kompre tidak menjadi syarat untuk mengajukan judul.'])
            @if ($tawaran->isNotEmpty())
                <div class="grid gap-3 md:grid-cols-2 lg:grid-cols-3">
                    @foreach ($tawaran as $t)
                        <article class="rounded-2xl bg-white/[.03] ring-1 ring-inset ring-white/[.08] p-4 flex flex-col">
                            <div class="flex flex-wrap gap-1.5">
                                <span class="bd-chip bd-chip-info">{{ $t->kbk }}</span>
                                @if ($t->penuh())<span class="bd-chip bd-chip-warn">Penuh</span>@else<span class="bd-chip bd-chip-ok">{{ $t->terisi() }}/{{ $t->kuota }} terisi</span>@endif
                            </div>
                            <h3 class="text-[14px] font-bold text-white mt-2 leading-snug line-clamp-3">{{ $t->judul }}</h3>
                            <p class="text-[12.5px] text-slate-400 mt-1">{{ $t->dosen->nama_lengkap }} · {{ $t->jalur->label() }}</p>
                        </article>
                    @endforeach
                </div>
            @else
                @include('publik.partials.kosong-gelap', ['ikon' => 'send', 'judul' => 'Belum ada judul tawaran', 'pesan' => 'Judul yang ditawarkan dosen akan tampil di sini.'])
            @endif
        </section>

        {{-- ================= ARSIP ================= --}}
        <section id="arsip" class="scroll-mt-28 pt-12 md:pt-16 bd-muncul" aria-labelledby="hArsip">
            @include('publik.partials.kepala-bagian', ['no' => '04', 'eyebrow' => 'Sudah lulus', 'id' => 'hArsip', 'judul' => 'Arsip skripsi', 'sub' => 'Judul, abstrak, dan pembimbing skripsi kakak tingkat. Cari inspirasi atau cek agar judulmu tidak sama.'])
            @if ($arsip->isNotEmpty())
                <div class="grid gap-3 md:grid-cols-2 lg:grid-cols-3">
                    @foreach ($arsip as $s)
                        @include('publik.partials.kartu-arsip', ['s' => $s, 'gelap' => true])
                    @endforeach
                </div>
                <div class="mt-4"><a href="{{ route('arsip') }}" class="btn btn-line">Lihat semua arsip <x-ikon n="arrow-right" size="15" /></a></div>
            @else
                @include('publik.partials.kosong-gelap', ['ikon' => 'award', 'judul' => 'Belum ada arsip', 'pesan' => 'Skripsi yang sudah lulus akan tampil di sini.'])
            @endif
        </section>

        {{-- ================= UNDUHAN ================= --}}
        <section id="unduhan" class="scroll-mt-28 pt-12 md:pt-16 bd-muncul" aria-labelledby="hUnduh">
            @include('publik.partials.kepala-bagian', ['no' => '05', 'eyebrow' => 'Berkas resmi', 'id' => 'hUnduh', 'judul' => 'Unduhan', 'sub' => 'Panduan skripsi dan template lampiran yang dipakai di setiap tahap.'])
            @php($warnaEkst = fn ($e) => ['PDF' => 'bg-rose-500/15 text-rose-300 ring-rose-400/25', 'DOC' => 'bg-sky-500/15 text-sky-300 ring-sky-400/25', 'DOCX' => 'bg-sky-500/15 text-sky-300 ring-sky-400/25', 'XLS' => 'bg-emerald-500/15 text-emerald-300 ring-emerald-400/25', 'XLSX' => 'bg-emerald-500/15 text-emerald-300 ring-emerald-400/25', 'PPT' => 'bg-orange-500/15 text-orange-300 ring-orange-400/25', 'PPTX' => 'bg-orange-500/15 text-orange-300 ring-orange-400/25'][$e] ?? 'bg-white/[.06] text-navy-100 ring-white/10')
            @if ($utama)
                <a href="{{ route('unduh.panduan') }}" class="group relative overflow-hidden flex flex-wrap sm:flex-nowrap gap-4 items-center rounded-2xl p-4 md:p-5 bg-gradient-to-r from-gold/[.15] via-gold/[.05] to-transparent ring-1 ring-inset ring-gold/30 hover:ring-gold/60 transition">
                    <div class="absolute inset-0 bd-kisi opacity-40 pointer-events-none"></div>
                    <span class="relative w-12 h-12 rounded-xl bg-gold text-navy flex items-center justify-center shrink-0 shadow-[0_0_30px_-4px_rgba(255,209,0,.6)]"><x-ikon n="book" size="22" /></span>
                    <span class="relative flex-1 min-w-0">
                        <span class="bd-label !text-gold/80">Wajib dibaca</span>
                        <span class="block font-extrabold text-[16px] md:text-[17px] text-white leading-snug mt-0.5">{{ $utama->judul }}</span>
                        <span class="block text-[12px] text-navy-100/70 tabular-nums mt-0.5">{{ strtoupper(pathinfo($utama->berkas->nama_asli, PATHINFO_EXTENSION)) }} · {{ $utama->berkas->ukuranTerbaca() }} · diperbarui {{ $utama->updated_at->translatedFormat('j M Y') }}</span>
                    </span>
                    <span class="relative btn btn-gold !h-10 !px-4 !rounded-xl w-full sm:w-auto justify-center"><x-ikon n="download" size="16" />Unduh</span>
                </a>
            @endif
            @if ($unduhan->isNotEmpty())
                <div class="mt-3 grid gap-2.5 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($unduhan as $u)
                        @php($ekst = strtoupper(pathinfo($u->berkas->nama_asli, PATHINFO_EXTENSION)))
                        <a href="{{ route('unduh.show', $u) }}" class="group flex items-center gap-3 p-3 rounded-xl bg-white/[.025] ring-1 ring-inset ring-white/[.07] hover:bg-white/[.05] hover:ring-white/[.14] transition" aria-label="Buka {{ $u->judul }}">
                            <span class="w-11 h-11 rounded-lg flex items-center justify-center shrink-0 ring-1 ring-inset text-[10.5px] font-extrabold tracking-wide {{ $warnaEkst($ekst) }}">{{ $ekst ?: 'FILE' }}</span>
                            <span class="flex-1 min-w-0">
                                <span class="block font-semibold text-[13.5px] text-slate-100 leading-snug line-clamp-2 group-hover:text-white">{{ $u->judul }}</span>
                                <span class="block text-[11.5px] text-navy-300 tabular-nums mt-0.5">{{ $u->berkas->ukuranTerbaca() }}</span>
                            </span>
                            <span class="w-8 h-8 rounded-full bg-white/[.05] text-navy-100 flex items-center justify-center shrink-0 group-hover:bg-gold group-hover:text-navy transition"><x-ikon n="download" size="15" /></span>
                        </a>
                    @endforeach
                </div>
            @endif
            @if (! $utama && $unduhan->isEmpty())
                @include('publik.partials.kosong-gelap', ['ikon' => 'file', 'judul' => 'Belum ada berkas', 'pesan' => 'Panduan dan template akan tersedia di sini.'])
            @endif
        </section>

        {{-- ================= ALUR ================= --}}
        <section id="alur" class="min-w-0 scroll-mt-28 pt-12 md:pt-16 bd-muncul" aria-labelledby="hAlur">
            @include('publik.partials.kepala-bagian', ['no' => '06', 'eyebrow' => 'Dari judul sampai lulus', 'id' => 'hAlur', 'judul' => 'Alur skripsi', 'sub' => $alur['jalur'][$jalur]['catatan']])
            <div class="bd-kaca p-4 md:p-6">
            <div class="flex justify-end mb-5 -mt-1">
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
            </div>
        </section>

        {{-- ================= AJAKAN ================= --}}
        @guest
            <section class="relative overflow-hidden mt-12 md:mt-16 rounded-2xl p-5 md:p-7 bg-gradient-to-r from-navy-600/60 via-navy/70 to-[#0A0F33] ring-1 ring-inset ring-white/10 flex flex-wrap gap-4 items-center justify-between bd-muncul">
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
