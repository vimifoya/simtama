<div class="divide-y divide-slate-100">
    @foreach ($log as $l)
        <div class="py-2.5 flex gap-3 text-[13px]">
            <div class="w-28 shrink-0 text-[12px] text-slate-500 tabular-nums">{{ $l->created_at->translatedFormat('j M Y') }}<br>{{ $l->created_at->format('H.i') }}</div>
            <div class="min-w-0 flex-1">
                <div class="flex flex-wrap items-center gap-1.5"><span class="chip {{ str_starts_with($l->aksi, 'koreksi') ? 'chip-warn' : 'chip-neutral' }}">{{ \App\Models\LogAdmin::AKSI[$l->aksi] ?? $l->aksi }}</span><span class="font-semibold text-navy">{{ $l->pelaku?->name ?? 'Sistem' }}</span>@if ($l->ip)<span class="text-[11.5px] text-slate-400">{{ $l->ip }}</span>@endif</div>
                <div class="text-slate-700 mt-0.5">{{ $l->keterangan }}</div>
                @if ($l->data['sebelum'] ?? null)
                    <div class="mt-1 flex flex-wrap gap-1.5 text-[12px]">
                        @foreach ($l->data['sesudah'] as $k => $v)
                            <span class="rounded-md bg-slate-50 ring-1 ring-inset ring-slate-200 px-1.5 py-0.5"><b>{{ $k }}</b>: <span class="line-through text-slate-400">{{ $l->data['sebelum'][$k] ?? 'kosong' }}</span> → {{ $v ?? 'kosong' }}</span>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    @endforeach
</div>
