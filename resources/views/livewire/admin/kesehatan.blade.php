<div class="flex flex-col gap-4" wire:poll.60s>
    @php
        $warna = ['ok' => 'chip-ok', 'perhatian' => 'chip-warn', 'masalah' => 'chip-bad'];
        $label = ['ok' => 'Baik', 'perhatian' => 'Perlu perhatian', 'masalah' => 'Bermasalah'];
        $ukuran = fn ($b) => $b === null ? '–' : ($b >= 1073741824 ? number_format($b / 1073741824, 1, ',', '.').' GB' : number_format($b / 1048576, 1, ',', '.').' MB');
    @endphp

    @if (session('status'))
        <div class="rounded-xl bg-navy-50 ring-1 ring-inset ring-navy-100 px-3.5 py-2.5 text-[13px] text-navy flex items-start gap-2"><x-ikon n="info" size="15" class="mt-0.5 shrink-0" />{{ session('status') }}</div>
    @endif

    {{-- Ringkasan --}}
    <div class="grid grid-cols-2 lg:grid-cols-6 gap-2">
        @foreach ($cek as $k => $c)
            <a href="#cek-{{ $k }}" class="card !p-3 flex flex-col gap-1.5 hover:ring-navy-200 transition">
                <div class="flex items-center gap-2 text-[12.5px] font-semibold text-slate-700"><x-ikon :n="$c['ikon']" size="15" class="text-slate-400" />{{ $c['judul'] }}</div>
                <span class="chip {{ $warna[$c['status']] }} self-start"><span class="dot"></span>{{ $label[$c['status']] }}</span>
            </a>
        @endforeach
    </div>

    <div class="grid lg:grid-cols-2 gap-4 items-start">
        {{-- Tugas terjadwal --}}
        <div id="cek-cron" class="card">
            <div class="card-head">
                <span class="card-ikon"><x-ikon n="clock" size="16" /></span>
                <div class="flex-1"><div class="card-title">Tugas terjadwal</div><div class="card-sub">{{ $cek['cron']['pesan'] }}</div></div>
                <span class="chip {{ $warna[$cek['cron']['status']] }}"><span class="dot"></span>{{ $label[$cek['cron']['status']] }}</span>
            </div>
            <dl class="grid grid-cols-2 gap-2 text-[13px]">
                <dt class="text-slate-500">Terakhir berjalan</dt>
                <dd class="font-medium text-slate-800">{{ $cek['cron']['terakhir']?->translatedFormat('d M Y, H.i.s') ?? 'Belum pernah' }}</dd>
                <dt class="text-slate-500">Cadangan database</dt><dd class="text-slate-800">tiap hari pukul {{ str_replace(':', '.', pengaturan('cadangan.jam')) }}</dd>
            </dl>
        </div>

        {{-- Cadangan --}}
        <div id="cek-cadangan" class="card">
            <div class="card-head">
                <span class="card-ikon"><x-ikon n="database" size="16" /></span>
                <div class="flex-1"><div class="card-title">Cadangan database</div><div class="card-sub">{{ $cek['cadangan']['pesan'] }}</div></div>
                <span class="chip {{ $warna[$cek['cadangan']['status']] }}"><span class="dot"></span>{{ $label[$cek['cadangan']['status']] }}</span>
            </div>
            <dl class="grid grid-cols-2 gap-2 text-[13px]">
                <dt class="text-slate-500">Terakhir berhasil</dt>
                <dd class="font-medium text-slate-800">
                    @if ($t = $cek['cadangan']['terakhir'])
                        {{ $t->created_at->translatedFormat('d M Y, H.i') }} · {{ $ukuran($t->ukuran) }}
                    @else
                        Belum ada
                    @endif
                </dd>
                @if ($g = $cek['cadangan']['gagal'])
                    <dt class="text-slate-500">Gagal terakhir</dt><dd class="text-rose-700">{{ $g->created_at->translatedFormat('d M, H.i') }}: {{ Str::limit($g->pesan, 120) }}</dd>
                @endif
            </dl>
            <div class="mt-3 flex justify-end"><a href="{{ route('pengaturan.penyimpanan') }}#cadangan" class="btn btn-ghost btn-sm"><x-ikon n="arrow-right" size="14" />Kelola cadangan</a></div>
        </div>

        {{-- Antrean --}}
        <div id="cek-antrean" class="card lg:col-span-2">
            <div class="card-head flex-wrap">
                <span class="card-ikon"><x-ikon n="mail" size="16" /></span>
                <div class="flex-1 min-w-[200px]"><div class="card-title">Antrean email & notifikasi</div><div class="card-sub">{{ $cek['antrean']['pesan'] }}</div></div>
                <span class="chip {{ $warna[$cek['antrean']['status']] }}"><span class="dot"></span>{{ $label[$cek['antrean']['status']] }}</span>
            </div>
            <div class="grid grid-cols-3 gap-2 mb-3">
                <div class="rounded-lg bg-slate-50 p-2.5"><div class="text-[11.5px] text-slate-500">Menunggu dikirim</div><div class="text-lg font-bold text-navy">{{ $cek['antrean']['tunggu'] }}</div></div>
                <div class="rounded-lg bg-slate-50 p-2.5"><div class="text-[11.5px] text-slate-500">Gagal (tersimpan)</div><div @class(['text-lg font-bold', 'text-rose-700' => $cek['antrean']['jumlah_gagal'], 'text-navy' => ! $cek['antrean']['jumlah_gagal']])>{{ $cek['antrean']['jumlah_gagal'] }}</div></div>
                <div class="rounded-lg bg-slate-50 p-2.5"><div class="text-[11.5px] text-slate-500">Notifikasi gagal 7 hari</div><div class="text-lg font-bold text-navy">{{ $cek['antrean']['notif_gagal'] }}</div></div>
            </div>
            @if ($cek['antrean']['gagal']->isNotEmpty())
                <div class="flex justify-end mb-2">
                    <button type="button" wire:click="cobaUlangSemua" wire:confirm="Coba ulang semua antrean gagal?" class="btn btn-sm"><x-ikon n="refresh" size="14" />Coba ulang semua</button>
                </div>
                <div class="divide-y divide-slate-100">
                    @foreach ($cek['antrean']['gagal'] as $j)
                        <div wire:key="gagal-{{ $j['uuid'] }}" class="py-2 flex flex-wrap items-start gap-2 text-[13px]">
                            <div class="min-w-0 flex-1">
                                <div class="font-medium text-slate-800">{{ $j['nama'] }} <span class="text-slate-400 font-normal">· {{ $j['waktu']->translatedFormat('d M, H.i') }}</span></div>
                                <div class="text-[12px] text-rose-700 break-words">{{ $j['pesan'] }}</div>
                            </div>
                            <button type="button" wire:click="cobaUlang('{{ $j['uuid'] }}')" class="btn btn-ghost btn-sm"><x-ikon n="refresh" size="14" />Coba ulang</button>
                            <button type="button" wire:click="buang('{{ $j['uuid'] }}')" wire:confirm="Buang antrean ini?" class="btn btn-ghost btn-sm !text-rose-700"><x-ikon n="trash" size="14" /></button>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        {{-- Penyimpanan --}}
        <div id="cek-penyimpanan" class="card">
            <div class="card-head">
                <span class="card-ikon"><x-ikon n="cloud" size="16" /></span>
                <div class="flex-1"><div class="card-title">Penyimpanan berkas</div><div class="card-sub">{{ $cek['penyimpanan']['pesan'] }}</div></div>
                <span class="chip {{ $warna[$cek['penyimpanan']['status']] }}"><span class="dot"></span>{{ $label[$cek['penyimpanan']['status']] }}</span>
            </div>
            <dl class="grid grid-cols-2 gap-2 text-[13px] mb-2">
                <dt class="text-slate-500">Unggahan baru ke</dt><dd class="font-medium text-slate-800">{{ $cek['penyimpanan']['aktif'] }}</dd>
                <dt class="text-slate-500">Ruang disk server</dt><dd class="text-slate-800">{{ $ukuran($cek['penyimpanan']['bebas']) }} bebas dari {{ $ukuran($cek['penyimpanan']['total']) }}</dd>
                <dt class="text-slate-500">Berkas di server</dt><dd class="text-slate-800">{{ $cek['penyimpanan']['lokal'] }}</dd>
            </dl>
            @foreach ($cek['penyimpanan']['akun'] as $a)
                <div class="mt-2">
                    <div class="flex justify-between gap-2 text-[12px]"><span class="truncate text-slate-700">{{ $a->email }} @if ($a->galat)<span class="text-rose-700">· bermasalah</span>@elseif (! $a->giliran)<span class="text-slate-400">· di luar giliran</span>@endif</span><span class="text-slate-500 shrink-0">{{ $a->persen() !== null ? str_replace('.', ',', $a->persen()).'%' : '–' }}</span></div>
                    <div class="h-1.5 rounded-full bg-slate-100 overflow-hidden mt-1"><div @class(['h-full', 'bg-rose-500' => $a->penuh(), 'bg-emerald-500' => ! $a->penuh()]) style="width: {{ min(100, $a->persen() ?? 0) }}%"></div></div>
                </div>
            @endforeach
            <div class="mt-3 flex justify-end"><a href="{{ route('pengaturan.penyimpanan') }}" class="btn btn-ghost btn-sm"><x-ikon n="arrow-right" size="14" />Pengaturan penyimpanan</a></div>
        </div>

        {{-- Versi --}}
        <div id="cek-versi" class="card">
            <div class="card-head">
                <span class="card-ikon"><x-ikon n="gauge" size="16" /></span>
                <div class="flex-1"><div class="card-title">Server & versi</div><div class="card-sub">{{ $cek['versi']['pesan'] }}</div></div>
                <span class="chip {{ $warna[$cek['versi']['status']] }}"><span class="dot"></span>{{ $label[$cek['versi']['status']] }}</span>
            </div>
            <dl class="grid grid-cols-2 gap-x-2 gap-y-1.5 text-[13px]">
                @foreach ($cek['versi']['baris'] as $k => $v)
                    <dt class="text-slate-500">{{ $k }}</dt><dd class="text-slate-800 break-words">{{ $v }}</dd>
                @endforeach
            </dl>
            <div class="mt-3 flex flex-wrap gap-1">
                @foreach ($cek['versi']['ekstensi'] as $e => $ada)
                    <span class="chip {{ $ada ? 'chip-ok' : 'chip-bad' }}"><span class="dot"></span>{{ $e }}</span>
                @endforeach
            </div>
        </div>

        {{-- Galat & log --}}
        <div id="cek-log" class="card lg:col-span-2">
            <div class="card-head flex-wrap">
                <span class="card-ikon"><x-ikon n="alert" size="16" /></span>
                <div class="flex-1 min-w-[200px]"><div class="card-title">Galat & log</div><div class="card-sub">{{ $cek['log']['pesan'] }}</div></div>
                <span class="chip {{ $warna[$cek['log']['status']] }}"><span class="dot"></span>{{ $label[$cek['log']['status']] }}</span>
            </div>
            <div class="flex flex-wrap items-center gap-x-4 gap-y-2 text-[13px] text-slate-600 mb-2">
                <span>Berkas log server: <b class="text-slate-800">{{ $ukuran($cek['log']['ukuran']) }}</b></span>
                <span>Catatan log sistem: <b class="text-slate-800">{{ number_format($cek['log']['log_sistem'], 0, ',', '.') }}</b></span>
                <span class="flex-1"></span>
                @if ($keutuhan)
                    <span @class(['text-[12.5px] font-semibold', 'text-emerald-700' => ! $keutuhan['rusak'], 'text-rose-700' => $keutuhan['rusak']])>{{ $keutuhan['rusak'] ? 'Log sistem tidak utuh mulai catatan #'.$keutuhan['rusak'] : number_format($keutuhan['jumlah'], 0, ',', '.').' catatan utuh' }}</span>
                @endif
                <button type="button" wire:click="cekKeutuhan" class="btn btn-ghost btn-sm" wire:loading.attr="disabled" wire:target="cekKeutuhan"><x-ikon n="check-circle" size="14" />Cek keutuhan log</button>
                <a href="{{ route('admin.log-sistem') }}" class="btn btn-ghost btn-sm"><x-ikon n="arrow-right" size="14" />Log sistem</a>
            </div>
            @if ($cek['log']['galat'])
                <div class="divide-y divide-slate-100">
                    @foreach ($cek['log']['galat'] as $g)
                        <div class="py-1.5 text-[12.5px] flex gap-3"><span class="text-slate-400 shrink-0 w-24">{{ $g['waktu']->translatedFormat('d M, H.i') }}</span><span class="text-slate-700 break-words min-w-0">{{ $g['pesan'] }}</span></div>
                    @endforeach
                </div>
            @else
                <x-kosong ikon="check-circle" judul="Tidak ada galat tercatat" />
            @endif
        </div>
    </div>
</div>
