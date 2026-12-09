<x-layout-publik>
    <section class="bg-navy text-[#E8EAF6] relative overflow-hidden">
        <svg aria-hidden="true" viewBox="-160 -160 320 320" class="absolute -right-28 -top-24 w-96 h-96 opacity-[.14] pointer-events-none">
            @for ($i = 0; $i < 17; $i++)
                @php($a = $i / 17 * M_PI * 2)
                <line x1="{{ round(cos($a) * 64) }}" y1="{{ round(sin($a) * 64) }}" x2="{{ round(cos($a) * 150) }}" y2="{{ round(sin($a) * 150) }}" stroke="#FFD100" stroke-width="6" stroke-linecap="round"/>
            @endfor
            <circle cx="0" cy="0" r="46" fill="#FFD100"/>
        </svg>
        <div class="max-w-6xl mx-auto px-3 md:px-5 py-6 md:py-7 flex gap-5 flex-wrap items-end relative">
            <div class="flex-[1_1_440px]">
                <p class="mb-1.5 text-[13px] font-bold text-gold tracking-wide uppercase">Program Studi {{ pengaturan('prodi.nama') }}, {{ pengaturan('prodi.fakultas') }}, {{ pengaturan('prodi.universitas') }}</p>
                <h1 class="mb-2.5 text-2xl md:text-[32px] leading-tight font-extrabold text-white">Sistem Informasi Tugas Akhir Mahasiswa</h1>
                <p class="mb-4 text-[15px] leading-relaxed text-navy-100 max-w-xl">Pendaftaran Kompre, Seminar Proposal, Seminar Hasil, dan Sidang Skripsi, beserta log bimbingan dan persetujuan dosen, dalam satu tempat.</p>
                <div class="flex gap-2.5 flex-wrap">
                    @if ($utama)
                        <a class="btn btn-gold" href="{{ route('unduh.panduan') }}">
                            <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3v12"/><path d="M7 10l5 5 5-5"/><path d="M5 21h14"/></svg>
                            Unduh {{ $utama->judul }}
                        </a>
                    @endif
                    <a class="btn btn-line" href="#alur">Lihat alur skripsi</a>
                </div>
            </div>
            <x-periode-card :periode="$periode" class="flex-[1_1_320px] max-w-md" />
        </div>
    </section>

    <main class="max-w-6xl mx-auto w-full px-3 md:px-5 pb-6">
        <div class="grid gap-4 lg:grid-cols-[minmax(0,1.6fr)_minmax(0,1fr)] items-start pt-5">
            <section id="pengumuman" class="card" aria-labelledby="hPeng">
                <div class="flex justify-between items-center gap-2.5 flex-wrap mb-2">
                    <h2 id="hPeng" class="h2">Pengumuman</h2>
                    <div class="flex gap-1.5 flex-wrap">
                        <a href="{{ route('beranda') }}#pengumuman" @class(['tab inline-flex items-center', 'tab-on' => ! $kategori])>Semua</a>
                        @foreach (\App\Models\Pengumuman::KATEGORI as $k => $label)
                            <a href="{{ route('beranda', ['kategori' => $k]) }}#pengumuman" @class(['tab inline-flex items-center', 'tab-on' => $kategori === $k])>{{ $label }}</a>
                        @endforeach
                    </div>
                </div>
                @forelse ($pengumuman as $p)
                    <article class="border-b border-[#F0F1F3] py-2.5">
                        <div class="flex gap-1.5 items-center flex-wrap mb-1">
                            @if ($p->disematkan)<span class="chip chip-navy">Disematkan</span>@endif
                            <span class="chip {{ ['periode' => 'chip-warn', 'jadwal' => 'chip-info'][$p->kategori] ?? 'chip-neutral' }}">{{ \App\Models\Pengumuman::KATEGORI[$p->kategori] ?? $p->kategori }}</span>
                            <span class="muted !text-xs">{{ ($p->terbit_pada ?? $p->created_at)->translatedFormat('j M Y') }}</span>
                        </div>
                        <a href="{{ route('pengumuman.show', $p) }}" class="block text-[15px] font-bold leading-snug text-gray-900 hover:text-navy-600 hover:underline">{{ $p->judul }}</a>
                        <p class="muted mt-0.5">{{ \Illuminate\Support\Str::limit(strip_tags($p->isi), 160) }}</p>
                    </article>
                @empty
                    <p class="muted mt-3">Belum ada pengumuman di kategori ini.</p>
                @endforelse
                <p class="muted !text-xs mt-2.5">Pengumuman ditulis oleh Staf Prodi. Mahasiswa yang sudah masuk juga menerimanya lewat email dan notifikasi.</p>
            </section>

            <div class="flex flex-col gap-4">
                <section id="unduhan" class="card" aria-labelledby="hUnduh">
                    <h2 id="hUnduh" class="h2 mb-1.5">Unduhan</h2>
                    @if ($utama)
                        <div class="bg-navy-50 border border-navy-100 rounded-[10px] p-3 flex gap-3 items-center flex-wrap">
                            <div class="w-9 h-9 rounded-lg bg-navy text-gold flex items-center justify-center flex-none"><svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 4h10l6 6v10H4z"/><path d="M14 4v6h6"/></svg></div>
                            <div class="flex-[1_1_160px]"><div class="font-extrabold text-[14.5px]">{{ $utama->judul }}</div><div class="muted !text-xs">{{ strtoupper(pathinfo($utama->berkas->nama_asli, PATHINFO_EXTENSION)) }}, {{ $utama->berkas->ukuranTerbaca() }}. Diperbarui {{ $utama->updated_at->translatedFormat('j M Y') }}</div></div>
                            <a class="btn" href="{{ route('unduh.panduan') }}">Unduh</a>
                        </div>
                    @endif
                    @foreach ($unduhan as $u)
                        <div class="flex items-center gap-3 py-2 border-b border-[#F0F1F3] flex-wrap">
                            <div class="w-9 h-9 rounded-lg bg-navy-50 text-navy flex items-center justify-center flex-none"><svg aria-hidden="true" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 4h10l6 6v10H4z"/><path d="M14 4v6h6"/></svg></div>
                            <div class="flex-[1_1_150px] min-w-0"><div class="font-semibold text-[13.5px]">{{ $u->judul }}</div><div class="muted !text-xs">{{ strtoupper(pathinfo($u->berkas->nama_asli, PATHINFO_EXTENSION)) }}, {{ $u->berkas->ukuranTerbaca() }}</div></div>
                            <a class="btn btn-ghost btn-sm" href="{{ route('unduh.show', $u) }}" aria-label="Unduh {{ $u->judul }}">Unduh</a>
                        </div>
                    @endforeach
                    @if (! $utama && $unduhan->isEmpty())
                        <p class="muted">Belum ada berkas.</p>
                    @endif
                </section>

                <section id="jadwal" class="card" aria-labelledby="hJadwal">
                    <h2 id="hJadwal" class="h2 mb-1">Jadwal ujian terdekat</h2>
                    <p class="muted mb-2">Terbuka untuk audiens. Seminar sah jika dihadiri minimal 15 mahasiswa.</p>
                    {{-- Diisi pada fase penjadwalan ujian. --}}
                    <p class="muted">Belum ada jadwal yang diterbitkan.</p>
                </section>
            </div>
        </div>

        @php($alur = config('alur-skripsi'))
        <section id="alur" class="card mt-4" aria-labelledby="hAlur">
            <div class="flex justify-between items-center gap-2.5 flex-wrap mb-1">
                <h2 id="hAlur" class="h2">Alur skripsi</h2>
                <div class="flex gap-1.5 flex-wrap">
                    @foreach ($alur['jalur'] as $k => $j)
                        <a href="{{ route('beranda', ['jalur' => $k]) }}#alur" @class(['tab inline-flex items-center', 'tab-on' => $jalur === $k])>{{ $j['label'] }}</a>
                    @endforeach
                </div>
            </div>
            <p class="muted mb-1.5">{{ $alur['jalur'][$jalur]['catatan'] }}</p>
            <ol class="grid md:grid-cols-2 gap-x-7">
                @foreach (array_merge(array_map(fn ($s) => [$s, false], $alur['bersama']), array_map(fn ($s) => [$s, true], $alur['jalur'][$jalur]['tahap'])) as $n => [$s, $khusus])
                    <li class="flex gap-3 py-2.5 border-b border-dashed border-[#E3E5F0]">
                        <span @class(['flex-none w-[30px] h-[30px] rounded-full font-extrabold text-[13px] flex items-center justify-center', 'bg-navy text-gold' => ! $khusus, 'bg-gold text-navy' => $khusus])>{{ $n + 1 }}</span>
                        <div class="min-w-0"><div class="font-bold text-[14.5px]">{{ $s[0] }}</div><div class="muted leading-normal mt-0.5">{{ $s[1] }}</div></div>
                    </li>
                @endforeach
            </ol>
            <p class="text-[13px] text-gray-700 mt-3">Hasil setiap seminar dan sidang: Revisi Minor, Revisi Mayor, atau Ulang. Naskah fisik diserahkan ke 2 pembimbing dan 2 penguji paling lambat H-3.</p>
        </section>
    </main>
</x-layout-publik>
