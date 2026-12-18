{{-- Status persetujuan berjenjang (PU, PP, lalu pemutus akhir bila ada). --}}
@props(['p'])
<ol {{ $attributes->merge(['class' => 'space-y-1.5']) }}>
    @foreach ($p->persetujuan as $ps)
        @php
            $tunggu = ! in_array($ps->peran, ['pu', 'pp'], true) && $ps->status === 'menunggu' && $p->persetujuan->whereIn('peran', ['pu', 'pp'])->contains(fn ($x) => $x->status !== 'setuju');
        @endphp
        <li class="flex items-start gap-2.5 rounded-lg px-2.5 py-2 ring-1 ring-inset {{ ['setuju' => 'ring-emerald-200 bg-emerald-50/50', 'tolak' => 'ring-rose-200 bg-rose-50/50', 'menunggu' => 'ring-slate-200 bg-white'][$ps->status] }}">
            <span @class(['w-7 h-7 rounded-full flex items-center justify-center shrink-0 text-[10.5px] font-extrabold',
                'bg-emerald-500 text-white' => $ps->status === 'setuju', 'bg-rose-500 text-white' => $ps->status === 'tolak',
                'bg-gold text-navy' => $ps->status === 'menunggu' && ! $tunggu, 'bg-slate-100 text-slate-400' => $tunggu])>
                @if ($ps->status === 'setuju')<x-ikon n="check" size="14" stroke="3" />@elseif ($ps->status === 'tolak')<x-ikon n="x" size="14" stroke="3" />@else{{ \App\Models\Persetujuan::SINGKAT[$ps->peran] }}@endif
            </span>
            <span class="flex-1 min-w-0">
                <span class="block text-[12.5px] font-semibold text-slate-800 leading-tight">{{ \App\Models\Persetujuan::PERAN[$ps->peran] }}</span>
                <span class="block text-[11.5px] text-slate-500 truncate">{{ $ps->dosen?->nama_lengkap ?? ($ps->pemutus?->name ?? \App\Models\Persetujuan::PERAN[$ps->peran]) }}</span>
                @if ($ps->catatan)<span class="block text-[12px] text-slate-600 mt-0.5">“{{ $ps->catatan }}”</span>@endif
            </span>
            <span class="text-[11px] text-slate-400 whitespace-nowrap mt-0.5">{{ $ps->diputuskan_at?->translatedFormat('j M') ?? ($tunggu ? 'setelah PU & PP' : 'menunggu') }}</span>
        </li>
    @endforeach
</ol>
