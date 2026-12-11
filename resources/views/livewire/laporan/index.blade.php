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
                    <div class="flex-1"><div class="card-title">Perlu perhatian</div><div class="card-sub">Batas waktu lewat atau ≤ 30 hari, dan tanpa bimbingan > {{ \App\Services\LaporanProdi::HARI_TANPA_BIMBINGAN }} hari</div></div>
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
                <div class="flex-1"><div class="card-title">Mahasiswa transisi belum lulus Kompre</div><div class="card-sub">Skripsi sudah berjalan sebelum aturan Kompre-sebelum-Sempro; wajib lulus Kompre sebelum daftar Sidang</div></div>
                <span class="chip {{ $transisi->isEmpty() ? 'chip-ok' : 'chip-warn' }}">{{ $transisi->count() }}</span>
                <a href="{{ route('laporan.csv', ['jenis' => 'transisi', 'tahun' => $tahun]) }}" class="btn btn-ghost btn-sm"><x-ikon n="download" size="14" />CSV</a>
            </div>
            <ul class="divide-y divide-slate-100 grid sm:grid-cols-2 sm:divide-y-0 sm:gap-x-4 px-0 sm:px-4 sm:pb-3">
                @forelse ($transisi as $s)
                    <li class="px-4 sm:px-0 py-2 flex items-center gap-2.5 sm:border-b sm:border-slate-100" wire:key="tr{{ $s->id }}">
                        <div class="min-w-0 flex-1">
                            <div class="text-[13px] font-semibold text-slate-800 leading-tight truncate">{{ $s->mahasiswa->nama }} <span class="font-mono font-normal text-[11.5px] text-slate-400">{{ $s->mahasiswa->nim }}</span></div>
                            <div class="text-[12px] text-slate-500">{{ $s->tahap->label() }} · {{ $s->jalur->label() }}{{ $s->data_migrasi ? ' · data migrasi' : '' }}</div>
                        </div>
                        @if ($s->tahap === \App\Enums\TahapSkripsi::Sidang)<span class="chip chip-bad shrink-0">Sidang terkunci</span>@endif
                    </li>
                @empty
                    <li class="sm:col-span-2"><x-kosong ikon="check-circle" judul="Tidak ada" pesan="Semua mahasiswa transisi sudah lulus Kompre." class="!py-5" /></li>
                @endforelse
            </ul>
        </section>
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
