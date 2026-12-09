<x-app-layout>
    <x-slot name="title">Halo, {{ \Illuminate\Support\Str::of(auth()->user()->name)->explode(' ')->first() }}</x-slot>
        @if ($ringkasan)
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 mb-4">
                @foreach ($ringkasan as [$label, $nilai, $ikon, $warna])
                    <div class="stat">
                        <span class="stat-ikon {{ $warna }}"><x-ikon :n="$ikon" size="19" /></span>
                        <div class="min-w-0">
                            <div class="text-[22px] font-extrabold text-navy leading-none tabular-nums">{{ number_format($nilai, 0, ',', '.') }}</div>
                            <div class="text-[12px] text-slate-500 mt-1 leading-tight">{{ $label }}</div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    <div class="grid gap-4 xl:grid-cols-[minmax(0,1.6fr)_minmax(0,1fr)] items-start">
        <div class="flex flex-col gap-4 min-w-0">
            @if ($tugas)
                <section class="card">
                    <div class="card-head !mb-1.5">
                        <span class="card-ikon !bg-gold-50 !text-gold-700 !ring-gold/30"><x-ikon n="inbox" size="16" /></span>
                        <div><div class="card-title">Perlu tindakan</div><div class="card-sub">Yang sedang menunggu Anda</div></div>
                    </div>
                    <div class="grid sm:grid-cols-2 gap-1.5">
                        @foreach ($tugas as [$ikon, $label, $n, $url])
                            <a href="{{ $url }}" wire:navigate @class(['group flex items-center gap-2.5 rounded-lg px-2.5 py-2 ring-1 ring-inset transition', 'ring-gold/40 bg-gold-50/50 hover:bg-gold-50' => $n, 'ring-slate-100 hover:bg-slate-50' => ! $n])>
                                <span @class(['w-8 h-8 rounded-lg flex items-center justify-center text-[14px] font-extrabold tabular-nums shrink-0', 'bg-navy text-gold' => $n, 'bg-slate-100 text-slate-400' => ! $n])>{{ $n }}</span>
                                <span @class(['flex-1 min-w-0 text-[12.5px] leading-snug', 'font-semibold text-slate-800' => $n, 'text-slate-500' => ! $n])>{{ $label }}</span>
                                <x-ikon n="chevron-right" size="15" class="text-slate-300 group-hover:text-navy-600" />
                            </a>
                        @endforeach
                    </div>
                </section>
            @endif

            @if ($mahasiswa)
                @php
                    $sk = $mahasiswa->skripsiAktif;
                    $langkahSaya = [
                        ['clipboard', 'Ujian Komprehensif', $kompreSaya ? $kompreSaya->status->label().' · '.$kompreSaya->periode->label() : 'Belum mendaftar', $kompreSaya?->status->chip() ?? 'chip-neutral', route('mahasiswa.kompre')],
                        ['send', 'Judul skripsi', $sk ? 'Disetujui' : ($judulSaya?->status->label() ?? 'Belum diajukan'), $sk ? 'chip-ok' : ($judulSaya?->status->chip() ?? 'chip-neutral'), route('mahasiswa.skripsi')],
                        ['users', 'Pembimbing', $sk ? $sk->pembimbingAktif->map(fn ($p) => strtoupper($p->peran).' '.$p->dosen->nama)->join(' · ') : 'Ditetapkan setelah judul disetujui', $sk ? 'chip-info' : 'chip-neutral', route('mahasiswa.skripsi')],
                    ];
                @endphp
                <section class="card">
                    <div class="card-head !mb-2">
                        <span class="card-ikon"><x-ikon n="route" size="16" /></span>
                        <div><div class="card-title">Tugas akhir saya</div><div class="card-sub">{{ $sk ? $sk->tahap->label() : 'Mulai dari Ujian Komprehensif' }}</div></div>
                    </div>
                    <div class="divide-y divide-slate-100">
                        @foreach ($langkahSaya as [$ikon, $judul, $ket, $chip, $url])
                            <a href="{{ $url }}" wire:navigate class="group flex items-center gap-3 py-2.5 -mx-2 px-2 rounded-lg hover:bg-navy-50/50">
                                <span class="w-8 h-8 rounded-lg bg-navy-50 text-navy flex items-center justify-center shrink-0"><x-ikon :n="$ikon" size="15" /></span>
                                <span class="flex-1 min-w-0"><span class="block text-[13px] font-semibold text-slate-800">{{ $judul }}</span><span class="block text-[12px] text-slate-500 truncate">{{ $ket }}</span></span>
                                <span class="chip {{ $chip }} hidden sm:inline-flex"><span class="dot"></span></span>
                                <x-ikon n="chevron-right" size="15" class="text-slate-300 group-hover:text-navy-600" />
                            </a>
                        @endforeach
                    </div>
                </section>
            @endif

            @if ($mahasiswa)
                <section class="card relative overflow-hidden">
                    <div class="card-head">
                        <span class="card-ikon"><x-ikon n="graduation" size="16" /></span>
                        <div><div class="card-title">Data akademik</div><div class="card-sub">Diperbarui Staf Prodi dari transkrip</div></div>
                    </div>
                    <dl class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                        @foreach (['NIM' => $mahasiswa->nim, 'Angkatan' => $mahasiswa->angkatan, 'SKS lulus' => $mahasiswa->sks_lulus, 'IPK' => $mahasiswa->ipk ?? '-'] as $k => $v)
                            <div class="rounded-lg bg-slate-50 ring-1 ring-inset ring-slate-100 px-3 py-2">
                                <dt class="text-[11px] text-slate-500 font-semibold uppercase tracking-wide">{{ $k }}</dt>
                                <dd class="font-bold text-navy text-[15px] tabular-nums">{{ $v }}</dd>
                            </div>
                        @endforeach
                    </dl>
                    <p class="text-[13px] text-slate-600 mt-3 flex items-center gap-1.5"><x-ikon n="user" size="14" class="text-slate-400" />Dosen PA: <strong class="text-slate-800">{{ $mahasiswa->dosenPa?->nama_lengkap ?? 'belum ditetapkan' }}</strong></p>
                </section>
            @endif

            <x-beban-bimbingan :data="$beban" />
        </div>

        <div class="flex flex-col gap-4 min-w-0">
            <x-periode-card :periode="$periode" />
            <section class="card">
                <div class="card-head !mb-1">
                    <span class="card-ikon"><x-ikon n="megaphone" size="16" /></span>
                    <div class="card-title">Pengumuman terbaru</div>
                </div>
                <div class="divide-y divide-slate-100">
                    @forelse ($pengumuman as $p)
                        <a href="{{ route('pengumuman.show', $p) }}" class="group flex items-start gap-2 py-2.5 -mx-2 px-2 rounded-lg hover:bg-navy-50/50">
                            <span class="flex-1 min-w-0">
                                <span class="block text-[11.5px] text-slate-400">{{ ($p->terbit_pada ?? $p->created_at)->translatedFormat('j M Y') }}@if ($p->disematkan) · <span class="text-gold-700 font-semibold">Disematkan</span>@endif</span>
                                <span class="block font-semibold text-[13.5px] text-slate-800 leading-snug group-hover:text-navy-600">{{ $p->judul }}</span>
                            </span>
                            <x-ikon n="chevron-right" size="15" class="mt-3 text-slate-300 group-hover:text-navy-600" />
                        </a>
                    @empty
                        <x-kosong ikon="megaphone" judul="Belum ada pengumuman" class="!py-5" />
                    @endforelse
                </div>
            </section>
        </div>
    </div>
</x-app-layout>
