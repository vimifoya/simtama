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
        @if ($statistik)
            <a href="{{ route('laporan', ['tab' => 'statistik']) }}" class="card !py-3 mb-4 flex flex-wrap items-center gap-x-6 gap-y-2 hover:ring-navy-200">
                <span class="flex items-center gap-2.5"><span class="card-ikon"><x-ikon n="layers" size="16" /></span><span class="card-title">Statistik skripsi {{ date('Y') }}</span></span>
                @foreach ([
                    ['Lulus', $statistik['lulus']],
                    ['Rata-rata lama', $statistik['rata_bulan'] === null ? '–' : number_format($statistik['rata_bulan'], 1, ',', '.').' bln'],
                    ['Lulus ≤ 12 bln', $statistik['tepat'] === null ? '–' : $statistik['tepat'].'%'],
                    ['Macet > '.pengaturan('laporan.bulan_macet').' bln', $statistik['macet']->count()],
                ] as [$l, $v])
                    <span class="text-[12.5px] text-slate-500"><b class="text-[16px] text-navy tabular-nums mr-1">{{ $v }}</b>{{ $l }}</span>
                @endforeach
                <span class="ml-auto text-[12.5px] font-semibold text-navy-600 inline-flex items-center gap-1">Lihat dasbor <x-ikon n="arrow-right" size="14" /></span>
            </a>
        @endif
    <div class="grid gap-4 xl:grid-cols-[minmax(0,1.6fr)_minmax(0,1fr)] items-start">
        <div class="flex flex-col gap-4 min-w-0">
            <x-tombol-pasang jenis="banner" />
            @if ($belumTerdata)
                <x-belum-terdata />
            @endif
            @if ($langkah)
                <x-langkah-berikutnya :langkah="$langkah" />
            @endif
            @if ($tugas)
                <section class="card" data-tur="tugas">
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

            @if ($jadwalSaya->isNotEmpty())
                <section class="card">
                    <div class="card-head !mb-1.5">
                        <span class="card-ikon !bg-gold-50 !text-gold-700 !ring-gold/30"><x-ikon n="calendar" size="16" /></span>
                        <div><div class="card-title">Jadwal saya</div><div class="card-sub">Seminar & Kompre yang Anda hadiri</div></div>
                    </div>
                    <div class="divide-y divide-slate-100">
                        @foreach ($jadwalSaya as $j)
                            <a href="{{ $j['url'] }}" wire:navigate class="group flex items-center gap-3 py-2.5 -mx-2 px-2 rounded-lg hover:bg-navy-50/50">
                                <span @class(['w-12 shrink-0 rounded-lg text-center py-1 leading-none', 'bg-gold text-navy' => $j['waktu']->isToday(), 'bg-navy-50 text-navy' => ! $j['waktu']->isToday()])>
                                    <span class="block text-[10px] font-bold uppercase">{{ $j['waktu']->isToday() ? 'Hari ini' : $j['waktu']->translatedFormat('D') }}</span>
                                    <span class="block text-[17px] font-extrabold tabular-nums">{{ $j['waktu']->format('d') }}</span>
                                    <span class="block text-[10px] font-semibold">{{ $j['waktu']->translatedFormat('M') }}</span>
                                </span>
                                <x-avatar :user="$j['mhs']?->user" :nama="$j['mhs']?->nama" :size="10" warna="bg-navy-50 text-navy" perbesar />
                                <span class="flex-1 min-w-0">
                                    <span class="block text-[13px] font-semibold text-slate-800 truncate">{{ $j['mhs']?->nama }}</span>
                                    <span class="block text-[12px] text-slate-500 truncate">{{ $j['jenis'] }} · {{ $j['peran'] }}</span>
                                </span>
                                <span class="text-right shrink-0">
                                    <span class="block text-[13px] font-bold text-navy tabular-nums">{{ $j['waktu']->format('H.i') }}</span>
                                    <span class="block text-[11.5px] text-slate-500 max-w-[160px] truncate">{{ $j['ruang'] ?? '-' }}</span>
                                </span>
                            </a>
                        @endforeach
                    </div>
                </section>
            @endif

            @if ($mhsSaya->isNotEmpty())
                @php
                    $kelompok = fn ($r) => $r['urut'] === 99 ? ['lulus'] : array_values(array_filter([
                        array_intersect(['PU', 'PP'], $r['peran']) ? 'bimbingan' : null, in_array('PA', $r['peran']) ? 'pa' : null,
                    ]));
                    $jml = ['bimbingan' => 0, 'pa' => 0, 'lulus' => 0];
                    foreach ($mhsSaya as $r) { foreach ($kelompok($r) as $k) { $jml[$k]++; } }
                    $awal = $jml['bimbingan'] ? 'bimbingan' : ($jml['pa'] ? 'pa' : 'semua');
                @endphp
                <section class="card" x-data="{ f: '{{ $awal }}' }">
                    <div class="card-head !mb-2">
                        <span class="card-ikon"><x-ikon n="users" size="16" /></span>
                        <div class="card-title">Mahasiswa saya</div>
                    </div>
                    <div class="flex flex-wrap gap-1.5 mb-2.5">
                        @foreach (['bimbingan' => 'Bimbingan', 'pa' => 'PA', 'lulus' => 'Lulus', 'semua' => 'Semua'] as $k => $l)
                            <button type="button" @click="f = '{{ $k }}'" class="tab !h-7 !text-[12.5px]" :class="f === '{{ $k }}' && 'tab-on'">{{ $l }} <span class="ml-1 opacity-60 tabular-nums">{{ $k === 'semua' ? $mhsSaya->count() : $jml[$k] }}</span></button>
                        @endforeach
                    </div>
                    <div class="grid sm:grid-cols-2 2xl:grid-cols-3 gap-1.5">
                        @foreach ($mhsSaya as $r)
                            @php $m = $r['mhs']; @endphp
                            <div x-show="f === 'semua' || @js($kelompok($r)).includes(f)" class="flex items-center gap-2.5 rounded-lg ring-1 ring-inset ring-slate-100 px-2.5 py-2">
                                <x-avatar :user="$m->user" :nama="$m->nama" :size="10" warna="bg-navy-50 text-navy" perbesar />
                                <div class="flex-1 min-w-0">
                                    <div class="text-[13px] font-semibold text-slate-800 truncate">{{ $m->nama }}</div>
                                    <div class="text-[11.5px] text-slate-500 truncate"><span class="font-mono">{{ $m->nim }}</span>@if ($r['tahap']) · {{ $r['tahap'] }}@endif</div>
                                </div>
                                <div class="flex gap-1 shrink-0">
                                    @foreach ($r['peran'] as $pr)<span @class(['chip !text-[10.5px] !px-1.5', 'chip-navy' => $pr !== 'PA', 'chip-neutral' => $pr === 'PA'])>{{ $pr }}</span>@endforeach
                                </div>
                            </div>
                        @endforeach
                    </div>
                </section>
            @endif

            <section data-push-wrap="mati" class="hidden card !py-3 flex flex-wrap items-center gap-3">
                <span class="card-ikon !bg-gold-50 !text-gold-700 !ring-gold/30"><x-ikon n="bell" size="16" /></span>
                <span class="flex-1 min-w-0 text-[13px] text-slate-700">Terima notifikasi SIMTAMA langsung di perangkat ini.</span>
                <button type="button" data-push="aktifkan" data-push-tampil="mati" class="btn btn-gold btn-sm">Aktifkan</button>
            </section>
            @if ($dariPembimbing->isNotEmpty())
                <section class="card">
                    <div class="card-head">
                        <span class="card-ikon !bg-gold-50 !text-gold-700 !ring-gold/30"><x-ikon n="megaphone" size="16" /></span>
                        <div class="card-title flex-1">Dari pembimbing</div>
                        <a href="{{ route('mahasiswa.dosen') }}" wire:navigate class="text-[12px] font-semibold text-navy-500 hover:underline">Semua</a>
                    </div>
                    @foreach ($dariPembimbing as $p)
                        <a href="{{ route('mahasiswa.dosen') }}" wire:navigate class="block py-2 -mx-2 px-2 rounded-lg hover:bg-navy-50/50">
                            <span class="block text-[11.5px] text-slate-400">{{ $p->dosen->nama_lengkap }} · {{ $p->created_at->translatedFormat('j M') }}@if ($p->disematkan) · <span class="text-gold-700 font-semibold">Disematkan</span>@endif</span>
                            <span class="block text-[13px] font-semibold text-slate-800">{{ $p->judul }}</span>
                            <span class="block text-[12.5px] text-slate-500 line-clamp-2">{{ $p->isi }}</span>
                        </a>
                    @endforeach
                </section>
            @endif
            @if ($mahasiswa)
                @php
                    $sk = $mahasiswa->skripsiAktif;
                    $langkahSaya = array_filter([
                        $riwayatSaya ? ['switch', 'Riwayat skripsi (transisi)', $riwayatSaya->status === 'dikirim' ? 'Menunggu verifikasi riwayat' : $riwayatSaya->statusLabel().' · lengkapi dan kirim', $riwayatSaya->status === 'ditolak' ? 'chip-bad' : 'chip-warn', route('mahasiswa.transisi')] : null,
                        ['send', 'Pengajuan judul', $sk ? 'Disetujui' : ($judulSaya?->status->label() ?? 'Belum diajukan'), $sk ? 'chip-ok' : ($judulSaya?->status->chip() ?? 'chip-neutral'), route('mahasiswa.skripsi')],
                        ['clipboard', 'Ujian Kompre (syarat Sidang)', $kompreSaya ? $kompreSaya->status->label().' · '.$kompreSaya->periode->label() : 'Belum mendaftar', $kompreSaya?->status->chip() ?? 'chip-neutral', route('mahasiswa.kompre')],
                        ['users', 'Pembimbing', $sk ? $sk->pembimbingAktif->map(fn ($p) => strtoupper($p->peran).' '.$p->dosen->nama)->join(' · ') : 'Ditetapkan setelah judul disetujui', $sk ? 'chip-info' : 'chip-neutral', route('mahasiswa.skripsi')],
                    ]);
                @endphp
                <section class="card">
                    <div class="card-head !mb-2">
                        <span class="card-ikon"><x-ikon n="route" size="16" /></span>
                        <div><div class="card-title">Tugas akhir saya</div><div class="card-sub">{{ $sk ? $sk->tahap->label() : ($riwayatSaya ? ($riwayatSaya->status === 'dikirim' ? 'Menunggu verifikasi riwayat' : 'Mahasiswa transisi: lengkapi riwayat skripsi') : 'Mulai dengan pengajuan judul; Kompre wajib sebelum Sidang') }}</div></div>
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
                    <span class="card-ikon"><x-ikon n="calendar" size="16" /></span>
                    <div><div class="card-title">Jadwal seminar</div><div class="card-sub">Terbuka untuk audiens</div></div>
                </div>
                <div class="divide-y divide-slate-100">
                    @forelse ($jadwal as $u)
                        @php $w = ['sempro' => 'bg-sky-500', 'semhas' => 'bg-violet-500', 'sidang' => 'bg-gold'][$u->jenis->value] ?? 'bg-slate-300'; @endphp
                        <div class="flex items-center gap-2.5 py-2.5">
                            <span class="w-1 self-stretch rounded-full {{ $w }} shrink-0"></span>
                            <x-avatar :user="$u->skripsi->mahasiswa->user" :nama="$u->skripsi->mahasiswa->nama" :size="9" warna="bg-navy-50 text-navy" perbesar />
                            <span class="flex-1 min-w-0">
                                <span class="block text-[13px] font-semibold text-slate-800 truncate">{{ $u->skripsi->mahasiswa->nama }}</span>
                                <span class="block text-[11.5px] text-slate-500 truncate">{{ $u->jenis->singkat() }} · {{ $u->ruang ?? '-' }}</span>
                            </span>
                            <span class="text-right shrink-0 leading-tight">
                                <span @class(['block text-[12px] font-bold', 'text-gold-700' => $u->jadwal_mulai->isToday(), 'text-navy' => ! $u->jadwal_mulai->isToday()])>{{ $u->jadwal_mulai->isToday() ? 'Hari ini' : $u->jadwal_mulai->translatedFormat('D, j M') }}</span>
                                <span class="block text-[11.5px] text-slate-500 tabular-nums">{{ $u->jadwal_mulai->format('H.i') }}</span>
                            </span>
                        </div>
                    @empty
                        <x-kosong ikon="calendar" judul="Belum ada seminar terjadwal" class="!py-5" />
                    @endforelse
                </div>
            </section>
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
