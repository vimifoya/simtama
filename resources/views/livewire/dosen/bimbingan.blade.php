<div class="flex flex-col gap-3">
    <div class="grid grid-cols-3 gap-2 sm:max-w-xl">
        @foreach ([['Sebagai PU', $rows->where('peran', 'pu')->count(), 'bg-navy text-gold'], ['Sebagai PP', $rows->where('peran', 'pp')->count(), 'bg-gold-50 text-gold-700'], [$dosen->homebase ? 'Kuota terpakai' : 'Total (tanpa batas)', $dosen->homebase ? $jumlah.'/'.$kuota : $jumlah, $penuh ? 'bg-rose-50 text-rose-700' : 'bg-emerald-50 text-emerald-700']] as [$l, $v, $w])
            <div class="stat !py-2.5 !gap-2.5"><span class="stat-ikon !w-9 !h-9 {{ $w }} font-extrabold text-[15px] tabular-nums">{{ $v }}</span><span class="text-[12px] text-slate-500 leading-tight">{{ $l }}</span></div>
        @endforeach
    </div>

    <div class="grid gap-3 md:grid-cols-2 2xl:grid-cols-3">
        @forelse ($rows as $p)
            @php $s = $p->skripsi; $rekan = $s->pembimbingAktif->firstWhere('peran', '!=', $p->peran); @endphp
            @php
                $fase = $s->faseBimbingan();
                $logFase = $s->log->where('fase', $fase);
                $ok = $logFase->where('status', 'disetujui')->count();
                $tunggu = $logFase->where('status', 'menunggu')->where('dosen_id', $dosen->id)->count();
            @endphp
            <a href="{{ route('dosen.persetujuan', ['skripsi' => $s->id]) }}" wire:navigate class="card flex flex-col group hover:ring-navy-200" wire:key="b{{ $p->id }}">
                <div class="flex items-start gap-2.5">
                    <span @class(['w-9 h-9 rounded-lg flex items-center justify-center text-[12px] font-extrabold shrink-0', 'bg-navy text-gold' => $p->peran === 'pu', 'bg-gold-50 text-gold-700 ring-1 ring-inset ring-gold/30' => $p->peran === 'pp'])>{{ strtoupper($p->peran) }}</span>
                    <div class="min-w-0 flex-1">
                        <div class="font-bold text-slate-800 leading-tight">{{ $s->mahasiswa->nama }}</div>
                        <div class="text-[12px] text-slate-500"><span class="font-mono">{{ $s->mahasiswa->nim }}</span> · {{ $s->jalur->label() }}</div>
                    </div>
                    <span class="chip chip-navy">{{ $s->tahap->label() }}</span>
                </div>
                <p class="mt-2.5 text-[13.5px] font-semibold text-navy leading-snug line-clamp-3">{{ $s->judul }}</p>
                <div class="mt-2.5">
                    <div class="flex items-center justify-between text-[11.5px] mb-1"><span class="text-slate-500">Log {{ strtolower($fase->label()) }}</span><span class="font-bold tabular-nums {{ $ok >= $minLog ? 'text-emerald-600' : 'text-navy' }}">{{ $ok }}/{{ $minLog }}@if ($tunggu)<span class="ml-1.5 chip chip-warn">{{ $tunggu }} menunggu</span>@endif</span></div>
                    <div class="h-1.5 rounded-full bg-slate-100 overflow-hidden"><div class="h-full rounded-full {{ $ok >= $minLog ? 'bg-emerald-500' : 'bg-gold' }}" style="width: {{ min(100, $minLog ? round($ok / $minLog * 100) : 100) }}%"></div></div>
                </div>
                <div class="mt-auto pt-2.5 flex flex-wrap items-center gap-x-3 gap-y-1 text-[12px] text-slate-500">
                    <span class="flex items-center gap-1"><x-ikon n="layers" size="13" />{{ $s->kbk }}</span>
                    @if ($rekan)<span class="flex items-center gap-1"><x-ikon n="user" size="13" />{{ strtoupper($rekan->peran) }}: {{ $rekan->dosen->nama }}</span>@endif
                </div>
            </a>
        @empty
            <div class="card md:col-span-2 2xl:col-span-3"><x-kosong ikon="users" judul="Belum ada mahasiswa bimbingan" pesan="Mahasiswa muncul di sini setelah Koordinator Skripsi menetapkan Anda sebagai PU atau PP." /></div>
        @endforelse
    </div>
</div>
