@php
    $angka = fn ($v, $d = 0) => $v === null ? '–' : number_format($v, $d, ',', '.');
    $namaBulan = fn (int $b) => \Carbon\CarbonImmutable::create($tahun, $b, 1)->translatedFormat('M');
@endphp
<div class="flex flex-col gap-4">
    {{-- Filter dalam satu baris: tab, tahun, unduh. --}}
    <div class="flex flex-wrap items-center gap-2">
        <div class="flex gap-1.5 overflow-x-auto -mx-4 px-4 md:mx-0 md:px-0 pb-0.5 w-full sm:w-auto">
            @foreach ($tabs as $k => $v)
                <button wire:click="$set('tab', '{{ $k }}')" @class(['tab shrink-0', 'tab-on' => $tab === $k])>{{ $v }}</button>
            @endforeach
        </div>
        <div class="flex gap-2 ml-auto">
            <select wire:model.live="tahun" class="field !h-9 !w-auto" aria-label="Tahun">
                @foreach ($tahunList as $t)<option value="{{ $t }}">{{ $t }}</option>@endforeach
            </select>
            <a href="{{ route('laporan.csv', ['jenis' => $csv, 'tahun' => $tahun]) }}" class="btn btn-ghost btn-sm !h-9"><x-ikon n="download" size="15" />CSV</a>
        </div>
    </div>

    @if ($tab === 'ringkasan')
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
            @foreach ([
                ['Skripsi berjalan', $angka($ringkasan['berjalan']), 'book', 'bg-navy-50 text-navy'],
                ["Lulus {$tahun}", $angka($ringkasan['lulus']), 'graduation', 'bg-emerald-50 text-emerald-700'],
                ['Rata-rata Sempro → Sidang', $ringkasan['rata_bulan'] === null ? '–' : $angka($ringkasan['rata_bulan'], 1).' bln', 'clock', 'bg-gold-50 text-gold-700'],
                ['Rata-rata nilai akhir', $angka($ringkasan['rata_nilai'], 2), 'award', 'bg-sky-50 text-sky-700'],
            ] as [$label, $nilai, $ikon, $warna])
                <div class="stat">
                    <span class="stat-ikon {{ $warna }}"><x-ikon :n="$ikon" size="19" /></span>
                    <div class="min-w-0">
                        <div class="text-[22px] font-extrabold text-navy leading-none tabular-nums">{{ $nilai }}</div>
                        <div class="text-[12px] text-slate-500 mt-1 leading-tight">{{ $label }}</div>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="grid gap-4 xl:grid-cols-[minmax(0,1fr)_minmax(0,1.3fr)] items-start">
            <section class="card">
                <div class="card-head !mb-3">
                    <span class="card-ikon"><x-ikon n="layers" size="16" /></span>
                    <div><div class="card-title">Sebaran tahap</div><div class="card-sub">Skripsi berjalan saat ini · {{ $ringkasan['judul_baru'] }} judul disetujui tahun {{ $tahun }}</div></div>
                </div>
                @php $maks = max(1, collect($ringkasan['per_tahap'])->max('total')); @endphp
                <ul class="space-y-2.5" role="list">
                    @foreach ($ringkasan['per_tahap'] as $r)
                        <li class="grid grid-cols-[minmax(0,8.5rem)_1fr_2rem] items-center gap-2.5" title="{{ $r['tahap']->label() }}: {{ $r['total'] }} (reguler {{ $r['reguler'] }}, publikasi {{ $r['publikasi'] }})">
                            <span class="text-[12.5px] text-slate-600 truncate">{{ $r['tahap']->label() }}</span>
                            <span class="h-3 rounded-r bg-slate-100 overflow-hidden">
                                @if ($r['total'])<span class="block h-full bg-navy rounded-r" style="width: {{ round($r['total'] / $maks * 100) }}%"></span>@endif
                            </span>
                            <span class="text-[13px] font-bold text-slate-800 tabular-nums text-right">{{ $r['total'] }}</span>
                        </li>
                    @endforeach
                </ul>
                <p class="text-[11.5px] text-slate-400 mt-3">Arahkan kursor ke baris untuk rincian jalur. Rincian lengkap ada di CSV.</p>
            </section>

            <section class="card !p-0 overflow-hidden">
                <div class="card-head px-4 pt-4 !mb-2">
                    <span class="card-ikon !bg-rose-50 !text-rose-600 !ring-rose-200"><x-ikon n="alert" size="16" /></span>
                    <div class="flex-1"><div class="card-title">Perlu perhatian</div><div class="card-sub">Batas waktu lewat atau ≤ 30 hari, dan tanpa bimbingan > {{ pengaturan('laporan.hari_tanpa_bimbingan') }} hari</div></div>
                    <a href="{{ route('laporan.csv', ['jenis' => 'perhatian', 'tahun' => $tahun]) }}" class="btn btn-ghost btn-sm"><x-ikon n="download" size="14" />CSV</a>
                </div>
                <ul class="divide-y divide-slate-100">
                    @forelse ($perhatian as $r)
                        @php $s = $r['skripsi']; @endphp
                        <li class="px-4 py-2.5 flex items-start gap-2.5" wire:key="ph{{ $s->id }}{{ $r['tingkat'] }}">
                            @php [$ikon, $chip, $lbl] = ['lewat' => ['alert', 'chip-bad', 'Lewat batas'], 'dekat' => ['clock', 'chip-warn', 'Mendekati batas'], 'diam' => ['book', 'chip-neutral', 'Tanpa bimbingan']][$r['tingkat']]; @endphp
                            <span class="chip {{ $chip }} shrink-0 mt-0.5"><x-ikon :n="$ikon" size="12" />{{ $lbl }}</span>
                            <div class="min-w-0 flex-1">
                                <div class="text-[13px] font-semibold text-slate-800 leading-tight">{{ $s->mahasiswa->nama }} <span class="font-mono font-normal text-[11.5px] text-slate-400">{{ $s->mahasiswa->nim }}</span></div>
                                <div class="text-[12px] text-slate-500">{{ $r['alasan'] }} · {{ $s->tahap->label() }}, {{ $s->jalur->label() }}</div>
                            </div>
                        </li>
                    @empty
                        <li><x-kosong ikon="check-circle" judul="Semua aman" pesan="Tidak ada mahasiswa yang melewati batas atau lama tidak bimbingan." class="!py-6" /></li>
                    @endforelse
                </ul>
            </section>
        </div>

        <section class="card !p-0 overflow-hidden">
            <div class="card-head px-4 pt-4 !mb-2">
                <span class="card-ikon !bg-gold-50 !text-gold-700 !ring-gold/30"><x-ikon n="clipboard" size="16" /></span>
                <div class="flex-1"><div class="card-title">Mahasiswa tahap Sidang belum lulus Kompre</div><div class="card-sub">Kompre wajib lulus sebelum pendaftaran Sidang; tidak menjadi syarat pengajuan judul, Sempro, atau Semhas</div></div>
                <span class="chip {{ $belumKompre->isEmpty() ? 'chip-ok' : 'chip-warn' }}">{{ $belumKompre->count() }}</span>
                <a href="{{ route('laporan.csv', ['jenis' => 'kompre-sidang', 'tahun' => $tahun]) }}" class="btn btn-ghost btn-sm"><x-ikon n="download" size="14" />CSV</a>
            </div>
            <ul class="divide-y divide-slate-100 grid sm:grid-cols-2 sm:divide-y-0 sm:gap-x-4 px-0 sm:px-4 sm:pb-3">
                @forelse ($belumKompre as $s)
                    <li class="px-4 sm:px-0 py-2 flex items-center gap-2.5 sm:border-b sm:border-slate-100" wire:key="tr{{ $s->id }}">
                        <div class="min-w-0 flex-1">
                            <div class="text-[13px] font-semibold text-slate-800 leading-tight truncate">{{ $s->mahasiswa->nama }} <span class="font-mono font-normal text-[11.5px] text-slate-400">{{ $s->mahasiswa->nim }}</span></div>
                            <div class="text-[12px] text-slate-500">{{ $s->tahap->label() }} · {{ $s->jalur->label() }}{{ $s->data_migrasi ? ' · data migrasi' : '' }}</div>
                        </div>
                        @if ($s->tahap === \App\Enums\TahapSkripsi::Sidang)<span class="chip chip-bad shrink-0">Sidang terkunci</span>@endif
                    </li>
                @empty
                    <li class="sm:col-span-2"><x-kosong ikon="check-circle" judul="Tidak ada" pesan="Semua mahasiswa pada tahap Sidang sudah lulus Kompre." class="!py-5" /></li>
                @endforelse
            </ul>
        </section>
    @elseif ($tab === 'statistik')
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
            @foreach ([
                ["Lulus {$tahun}", $angka($stat['lulus']), 'graduation', 'bg-emerald-50 text-emerald-700'],
                ['Rata-rata lama skripsi', $stat['rata_bulan'] === null ? '–' : $angka($stat['rata_bulan'], 1).' bln', 'clock', 'bg-gold-50 text-gold-700'],
                ['Median lama skripsi', $stat['median_bulan'] === null ? '–' : $angka($stat['median_bulan'], 1).' bln', 'clock', 'bg-navy-50 text-navy'],
                ['Lulus ≤ 12 bulan', $stat['tepat'] === null ? '–' : $stat['tepat'].'%', 'check-circle', 'bg-sky-50 text-sky-700'],
            ] as [$label, $nilai, $ikon, $warna])
                <div class="stat">
                    <span class="stat-ikon {{ $warna }}"><x-ikon :n="$ikon" size="19" /></span>
                    <div class="min-w-0">
                        <div class="text-[22px] font-extrabold text-navy leading-none tabular-nums">{{ $nilai }}</div>
                        <div class="text-[12px] text-slate-500 mt-1 leading-tight">{{ $label }}</div>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="grid gap-4 lg:grid-cols-2 items-start">
            <section class="card">
                <div class="card-head !mb-3">
                    <span class="card-ikon"><x-ikon n="layers" size="16" /></span>
                    <div><div class="card-title">Sebaran lama skripsi</div><div class="card-sub">Lulusan {{ $tahun }}, sesuai skor durasi Panduan</div></div>
                </div>
                @php $maks = max(1, max($stat['sebaran'])); @endphp
                <ul class="space-y-2.5" role="list">
                    @foreach ($stat['sebaran'] as $label => $n)
                        <li class="grid grid-cols-[6.5rem_1fr_2rem] items-center gap-2.5">
                            <span class="text-[12.5px] text-slate-600">{{ $label }}</span>
                            <span class="h-3 rounded-r bg-slate-100 overflow-hidden">@if ($n)<span class="block h-full rounded-r {{ $loop->index < 2 ? 'bg-navy' : 'bg-gold-600' }}" style="width: {{ round($n / $maks * 100) }}%"></span>@endif</span>
                            <span class="text-[13px] font-bold text-slate-800 tabular-nums text-right">{{ $n }}</span>
                        </li>
                    @endforeach
                </ul>
            </section>

            <section class="card">
                <div class="card-head !mb-3">
                    <span class="card-ikon"><x-ikon n="route" size="16" /></span>
                    <div><div class="card-title">Rata-rata lama per tahap</div><div class="card-sub">Dari tanggal seminar/sidang lulusan {{ $tahun }}</div></div>
                </div>
                @php $maksH = max(1, collect($stat['per_tahap'])->max('hari')); @endphp
                <ul class="space-y-2.5" role="list">
                    @foreach ($stat['per_tahap'] as $r)
                        <li class="grid grid-cols-[minmax(0,11rem)_1fr_4.5rem] items-center gap-2.5" title="{{ $r['n'] }} mahasiswa">
                            <span class="text-[12.5px] text-slate-600 truncate">{{ $r['tahap'] }}</span>
                            <span class="h-3 rounded-r bg-slate-100 overflow-hidden">@if ($r['hari'])<span class="block h-full bg-navy rounded-r" style="width: {{ round($r['hari'] / $maksH * 100) }}%"></span>@endif</span>
                            <span class="text-[12.5px] font-bold text-slate-800 tabular-nums text-right">{{ $r['hari'] === null ? '–' : $angka($r['hari'] / 30.4, 1).' bln' }}</span>
                        </li>
                    @endforeach
                </ul>
            </section>
        </div>

        <section class="card !p-0 overflow-hidden">
            <div class="card-head px-4 pt-4 !mb-2">
                <span class="card-ikon !bg-rose-50 !text-rose-600 !ring-rose-200"><x-ikon n="alert" size="16" /></span>
                <div class="flex-1"><div class="card-title">Macet lebih dari {{ pengaturan('laporan.bulan_macet') }} bulan</div><div class="card-sub">Tahap tidak maju sejak mulai skripsi, seminar/sidang, atau revisi terakhir</div></div>
                <span class="chip {{ $stat['macet']->isEmpty() ? 'chip-ok' : 'chip-bad' }}">{{ $stat['macet']->count() }}</span>
                <a href="{{ route('laporan.csv', ['jenis' => 'macet', 'tahun' => $tahun]) }}" class="btn btn-ghost btn-sm"><x-ikon n="download" size="14" />CSV</a>
            </div>
            <ul class="divide-y divide-slate-100">
                @forelse ($stat['macet'] as $r)
                    @php $s = $r['skripsi']; @endphp
                    <li class="px-4 py-2.5 flex items-start gap-2.5" wire:key="mc{{ $s->id }}">
                        <span class="chip {{ $r['bulan'] >= 12 ? 'chip-bad' : 'chip-warn' }} shrink-0 mt-0.5 tabular-nums">{{ $r['bulan'] }} bln</span>
                        <div class="min-w-0 flex-1">
                            <div class="text-[13px] font-semibold text-slate-800 leading-tight">{{ $s->mahasiswa->nama }} <span class="font-mono font-normal text-[11.5px] text-slate-400">{{ $s->mahasiswa->nim }}</span></div>
                            <div class="text-[12px] text-slate-500">{{ $s->tahap->label() }}, {{ $s->jalur->label() }} · sejak {{ $r['sejak']->translatedFormat('j M Y') }} · bimbingan terakhir {{ $r['bimbingan']?->translatedFormat('j M Y') ?? 'belum ada' }}</div>
                            <div class="text-[12px] text-slate-400 truncate">{{ $s->pembimbingAktif->map(fn ($p) => strtoupper($p->peran).' '.$p->dosen->nama_lengkap)->join(' · ') }}</div>
                        </div>
                    </li>
                @empty
                    <li><x-kosong ikon="check-circle" judul="Tidak ada yang macet" pesan="Semua skripsi berjalan maju dalam {{ pengaturan('laporan.bulan_macet') }} bulan terakhir." class="!py-6" /></li>
                @endforelse
            </ul>
        </section>

        <div class="grid gap-4 xl:grid-cols-2 items-start">
            <section class="card">
                <div class="card-head !mb-3">
                    <span class="card-ikon"><x-ikon n="users" size="16" /></span>
                    <div><div class="card-title">Beban bimbingan dosen</div><div class="card-sub">PU + PP berjalan · {{ $stat['keterangan'] }}</div></div>
                </div>
                @php $maksD = max(1, $stat['kuota'], $stat['dosen']->max('jumlah')); @endphp
                <ul class="space-y-2" role="list">
                    @forelse ($stat['dosen'] as $d)
                        @php $penuh = $d['kuota'] !== null && $d['jumlah'] >= $d['kuota']; @endphp
                        <li class="grid grid-cols-[minmax(0,12rem)_1fr_3.5rem] items-center gap-2.5">
                            <span class="text-[12.5px] text-slate-700 truncate" title="{{ $d['nama'] }}">{{ $d['nama'] }}@unless ($d['homebase'])<span class="text-slate-400"> · luar</span>@endunless</span>
                            <span class="h-3 rounded-r bg-slate-100 overflow-hidden relative">
                                @if ($d['jumlah'])<span class="block h-full rounded-r {{ $penuh ? 'bg-rose-500' : 'bg-navy' }}" style="width: {{ round($d['jumlah'] / $maksD * 100) }}%"></span>@endif
                                @if ($d['kuota'])<span class="absolute inset-y-0 w-0.5 bg-gold-600" style="left: {{ round($d['kuota'] / $maksD * 100) }}%"></span>@endif
                            </span>
                            <span class="text-[12.5px] font-bold tabular-nums text-right {{ $penuh ? 'text-rose-600' : 'text-slate-800' }}"><span title="{{ $d['teks'] }}">{{ $d['jumlah'] }}{{ $d['kuota'] !== null ? '/'.$d['kuota'] : '' }}</span></span>
                        </li>
                    @empty
                        <li><x-kosong ikon="users" judul="Belum ada data dosen" class="!py-5" /></li>
                    @endforelse
                </ul>
            </section>

            <section class="card !p-0 overflow-hidden">
                <div class="card-head px-4 pt-4 !mb-2">
                    <span class="card-ikon !bg-gold-50 !text-gold-700 !ring-gold/30"><x-ikon n="award" size="16" /></span>
                    <div class="flex-1"><div class="card-title">Rekap 5 tahun (bahan akreditasi)</div><div class="card-sub">{{ $tahun - 4 }}–{{ $tahun }}</div></div>
                    <a href="{{ route('laporan.csv', ['jenis' => 'akreditasi', 'tahun' => $tahun]) }}" class="btn btn-ghost btn-sm"><x-ikon n="download" size="14" />CSV</a>
                </div>
                <div class="overflow-x-auto">
                    <table class="tbl">
                        <thead><tr><th>Tahun</th><th class="text-right">Judul</th><th class="text-right">Lulusan</th><th class="text-right">Lama</th><th class="text-right">≤ 12 bln</th><th class="text-right">Publikasi</th><th class="text-right">Nilai</th></tr></thead>
                        <tbody>
                            @foreach (array_reverse($stat['akreditasi']) as $r)
                                <tr>
                                    <td class="font-semibold">{{ $r['tahun'] }}</td>
                                    <td class="text-right tabular-nums">{{ $r['judul_baru'] }}</td>
                                    <td class="text-right tabular-nums">{{ $r['lulus'] }}</td>
                                    <td class="text-right tabular-nums">{{ $r['rata_bulan'] === null ? '–' : $angka($r['rata_bulan'], 1).' bln' }}</td>
                                    <td class="text-right tabular-nums">{{ $r['tepat'] === null ? '–' : $r['tepat'].'%' }}</td>
                                    <td class="text-right tabular-nums">{{ $r['publikasi'] }}</td>
                                    <td class="text-right tabular-nums">{{ $angka($r['rata_nilai'], 2) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    @elseif ($tab === 'ujian')
        @php
            $total = collect($jenisUjian)->mapWithKeys(fn ($j) => [$j->value => collect(['daftar', 'terlaksana', 'minor', 'major', 'ulang', 'batal'])
                ->mapWithKeys(fn ($k) => [$k => collect($bulanan)->sum(fn ($b) => $b['jenis'][$j->value][$k])])->all()]);
            $maksBulan = max(1, collect($bulanan)->max(fn ($b) => collect($b['jenis'])->sum('terlaksana')));
        @endphp
        <div class="grid sm:grid-cols-3 gap-3">
            @foreach ($jenisUjian as $j)
                @php $t = $total[$j->value]; @endphp
                <div class="card !py-3">
                    <div class="eyebrow">{{ $j->label() }} {{ $tahun }}</div>
                    <div class="flex items-baseline gap-1.5 mt-1"><span class="text-[22px] font-extrabold text-navy tabular-nums leading-none">{{ $t['terlaksana'] }}</span><span class="text-[12px] text-slate-500">terlaksana dari {{ $t['daftar'] }} pendaftar</span></div>
                    <div class="flex flex-wrap gap-1 mt-2">
                        <span class="chip chip-ok">Minor {{ $t['minor'] }}</span><span class="chip chip-warn">Major {{ $t['major'] }}</span><span class="chip chip-bad">Ulang {{ $t['ulang'] }}</span>
                        @if ($t['batal'])<span class="chip chip-neutral">Batal/gugur {{ $t['batal'] }}</span>@endif
                    </div>
                </div>
            @endforeach
        </div>

        <section class="card">
            <div class="card-head !mb-3"><span class="card-ikon"><x-ikon n="calendar" size="16" /></span><div><div class="card-title">Ujian terlaksana per periode</div><div class="card-sub">Sempro, Semhas, dan Sidang digabung, menurut bulan pendaftaran</div></div></div>
            <div class="grid grid-cols-12 gap-1 sm:gap-2 items-end h-32" role="img" aria-label="Jumlah ujian terlaksana per bulan {{ $tahun }}">
                @foreach ($bulanan as $b)
                    @php $n = collect($b['jenis'])->sum('terlaksana'); @endphp
                    <div class="flex flex-col items-center justify-end h-full group" title="{{ $namaBulan($b['bulan']) }}: {{ $n }} terlaksana ({{ collect($jenisUjian)->map(fn ($j) => $j->singkat().' '.$b['jenis'][$j->value]['terlaksana'])->join(', ') }})">
                        @if ($n)<span class="text-[11px] font-bold text-slate-700 tabular-nums mb-0.5">{{ $n }}</span>@endif
                        <span class="w-full max-w-7 rounded-t bg-navy group-hover:bg-navy-600" style="height: {{ $n ? max(4, round($n / $maksBulan * 100)) : 0 }}%"></span>
                        <span class="w-full max-w-7 h-px bg-slate-200"></span>
                    </div>
                @endforeach
            </div>
            <div class="grid grid-cols-12 gap-1 sm:gap-2 mt-1">@foreach ($bulanan as $b)<span class="text-center text-[10.5px] text-slate-400">{{ $namaBulan($b['bulan']) }}</span>@endforeach</div>
        </section>

        <div class="tbl-wrap">
            <table class="tbl tbl-r">
                <thead><tr><th>Periode</th><th class="text-right">Daftar</th><th class="text-right">Terlaksana</th><th class="text-right">Minor / Major / Ulang</th><th class="text-right">Batal/gugur</th></tr></thead>
                <tbody>
                    @php $ada = false; @endphp
                    @foreach ($bulanan as $b)
                        @foreach ($jenisUjian as $j)
                            @php $v = $b['jenis'][$j->value]; @endphp
                            @continue(! $v['daftar'])
                            @php $ada = true; @endphp
                            <tr wire:key="u{{ $b['bulan'] }}{{ $j->value }}">
                                <td class="td-utama"><span class="font-semibold text-slate-800">{{ \Carbon\CarbonImmutable::create($tahun, $b['bulan'], 1)->translatedFormat('F') }}</span> <span class="chip chip-navy ml-1">{{ $j->singkat() }}</span></td>
                                <td data-label="Daftar" class="text-right tabular-nums">{{ $v['daftar'] }}</td>
                                <td data-label="Terlaksana" class="text-right tabular-nums font-semibold">{{ $v['terlaksana'] }}</td>
                                <td data-label="Mi / Ma / U" class="text-right tabular-nums">{{ $v['minor'] }} / {{ $v['major'] }} / {{ $v['ulang'] }}</td>
                                <td data-label="Batal" class="text-right tabular-nums">{{ $v['batal'] }}</td>
                            </tr>
                        @endforeach
                    @endforeach
                    @unless ($ada)<tr><td colspan="5"><x-kosong ikon="calendar" judul="Belum ada pendaftaran tahun {{ $tahun }}" class="!py-6" /></td></tr>@endunless
                </tbody>
            </table>
        </div>

        <section class="card">
            <div class="card-head !mb-3">
                <span class="card-ikon"><x-ikon n="refresh" size="16" /></span>
                <div class="flex-1"><div class="card-title">Perubahan jadwal {{ $tahun }}</div><div class="card-sub">Jadwal yang diubah setelah diterbitkan</div></div>
                @if ($perubahan['daftar']->isNotEmpty())<a href="{{ route('laporan.csv', ['jenis' => 'perubahan', 'tahun' => $tahun]) }}" class="btn btn-ghost btn-sm"><x-ikon n="download" size="14" />CSV</a>@endif
            </div>
            @if ($perubahan['daftar']->isEmpty())
                <x-kosong ikon="calendar" judul="Tidak ada perubahan jadwal" class="!py-6" />
            @else
                <div class="flex flex-wrap gap-1.5">
                    @foreach (\App\Models\RiwayatJadwal::TINDAKAN as $k => $l)
                        @continue($k === 'terbit' || ! $perubahan['per_tindakan'][$k])
                        <span class="chip chip-neutral">{{ $l }} <b class="tabular-nums">{{ $perubahan['per_tindakan'][$k] }}</b></span>
                    @endforeach
                </div>
                @if ($perubahan['per_dosen']->isNotEmpty())
                    <div class="mt-3 text-[12.5px] text-slate-600"><span class="eyebrow mr-1">Dosen berhalangan</span>
                        {{ $perubahan['per_dosen']->map(fn ($n, $nama) => $nama.' ('.$n.')')->join(', ') }}</div>
                @endif
                <ul class="mt-3 divide-y divide-slate-100">
                    @foreach ($perubahan['daftar']->take(30) as $r)
                        <li class="py-2 text-[12.5px]" wire:key="pj{{ $r->id }}">
                            <div class="flex flex-wrap items-center gap-x-2 gap-y-0.5">
                                <span class="font-semibold text-slate-800">{{ $r->ujian?->skripsi?->mahasiswa?->nama }}</span>
                                <span class="chip chip-navy">{{ $r->ujian?->jenis->singkat() }}</span>
                                <span class="chip chip-warn">{{ $r->label() }}</span>
                                <span class="text-slate-400 ml-auto tabular-nums">{{ $r->created_at->translatedFormat('j M Y') }}</span>
                            </div>
                            <div class="text-slate-500 mt-0.5">{{ $r->alasan }}</div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    @elseif ($tab === 'kelulusan')
        @php $huruf = $lulusan->countBy('huruf')->sortKeys(); @endphp
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
            <div class="stat"><span class="stat-ikon bg-emerald-50 text-emerald-700"><x-ikon n="graduation" size="19" /></span><div><div class="text-[22px] font-extrabold text-navy leading-none tabular-nums">{{ $lulusan->count() }}</div><div class="text-[12px] text-slate-500 mt-1">Lulus {{ $tahun }}</div></div></div>
            <div class="stat"><span class="stat-ikon bg-gold-50 text-gold-700"><x-ikon n="clock" size="19" /></span><div><div class="text-[22px] font-extrabold text-navy leading-none tabular-nums">{{ $lulusan->whereNotNull('bulan')->isEmpty() ? '–' : $angka($lulusan->avg('bulan'), 1) }}</div><div class="text-[12px] text-slate-500 mt-1">Rata-rata bulan Sempro → Sidang</div></div></div>
            <div class="stat"><span class="stat-ikon bg-sky-50 text-sky-700"><x-ikon n="award" size="19" /></span><div><div class="text-[22px] font-extrabold text-navy leading-none tabular-nums">{{ $lulusan->isEmpty() ? '–' : $angka($lulusan->avg('nilai'), 2) }}</div><div class="text-[12px] text-slate-500 mt-1">Rata-rata nilai akhir</div></div></div>
            <div class="stat"><span class="stat-ikon bg-navy-50 text-navy"><x-ikon n="route" size="19" /></span><div><div class="text-[15px] font-extrabold text-navy leading-tight tabular-nums">{{ $lulusan->where('jalur', \App\Enums\Jalur::Reguler)->count() }} reguler · {{ $lulusan->where('jalur', \App\Enums\Jalur::Publikasi)->count() }} publikasi</div><div class="text-[12px] text-slate-500 mt-1">{{ $huruf->map(fn ($n, $h) => "{$h}: {$n}")->join(' · ') ?: 'Sebaran huruf' }}</div></div></div>
        </div>
        <div class="tbl-wrap">
            <table class="tbl tbl-r">
                <thead><tr><th>Mahasiswa</th><th>Jalur</th><th>Tanggal lulus</th><th class="text-right">Durasi</th><th class="text-right">Nilai</th><th>Pembimbing</th></tr></thead>
                <tbody>
                @forelse ($lulusan as $r)
                    <tr wire:key="l{{ $r['nim'] }}">
                        <td class="td-utama"><div class="font-semibold text-slate-800">{{ $r['nama'] }} <span class="font-mono text-[11.5px] text-slate-400">{{ $r['nim'] }}</span></div><div class="text-[12px] text-slate-500 line-clamp-1">{{ $r['judul'] }}</div></td>
                        <td data-label="Jalur">{{ $r['jalur']->label() }}</td>
                        <td data-label="Lulus" class="whitespace-nowrap">{{ $r['tgl_lulus']?->translatedFormat('j M Y') }}</td>
                        <td data-label="Durasi" class="text-right tabular-nums">{{ $r['bulan'] === null ? '–' : $angka($r['bulan'], 1).' bln' }}</td>
                        <td data-label="Nilai" class="text-right tabular-nums"><strong>{{ $angka($r['nilai'], 2) }}</strong> <span class="chip chip-navy">{{ $r['huruf'] }}</span></td>
                        <td data-label="Pembimbing" class="td-lebar text-[12px] text-slate-600">{{ collect([$r['pu'], $r['pp']])->filter()->join(' · ') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6"><x-kosong ikon="graduation" judul="Belum ada kelulusan tahun {{ $tahun }}" class="!py-6" /></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    @else
        <div class="tbl-wrap">
            <table class="tbl tbl-r">
                <thead><tr><th>Dosen</th><th class="text-right">PU berjalan</th><th class="text-right">PP berjalan</th><th class="text-right">Ketua penguji</th><th class="text-right">Anggota penguji</th><th class="text-right">Lulusan {{ $tahun }}</th></tr></thead>
                <tbody>
                @forelse ($dosen as $i => $r)
                    <tr wire:key="d{{ $i }}">
                        <td class="td-utama"><div class="font-semibold text-slate-800">{{ $r['nama'] }}</div>@unless ($r['homebase'])<span class="chip chip-neutral">Luar homebase</span>@endunless</td>
                        <td data-label="PU" class="text-right tabular-nums">{{ $r['pu'] }}</td>
                        <td data-label="PP" class="text-right tabular-nums">{{ $r['pp'] }}</td>
                        <td data-label="Ketua" class="text-right tabular-nums">{{ $r['ketua'] }}</td>
                        <td data-label="Anggota" class="text-right tabular-nums">{{ $r['anggota'] }}</td>
                        <td data-label="Lulusan" class="text-right tabular-nums font-semibold">{{ $r['lulusan'] }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6"><x-kosong ikon="briefcase" judul="Belum ada data dosen" class="!py-6" /></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <p class="text-[11.5px] text-slate-400 -mt-2">Penguji dihitung dari seminar/sidang yang sudah diputuskan pada tahun {{ $tahun }}. Kuota bimbingan ada di menu Pembimbing & beban.</p>
    @endif
</div>
