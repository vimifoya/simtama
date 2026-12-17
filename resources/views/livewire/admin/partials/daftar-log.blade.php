@php $tampil = fn ($v) => $v === null || $v === '' ? 'kosong' : (is_array($v) ? json_encode($v, JSON_UNESCAPED_UNICODE) : (is_bool($v) ? ($v ? 'ya' : 'tidak') : $v)); @endphp
<div class="divide-y divide-slate-100">
    @foreach ($log as $l)
        <div class="py-2.5 flex gap-3 text-[13px]">
            <div class="w-24 shrink-0 text-[12px] text-slate-500 tabular-nums">{{ $l->created_at->translatedFormat('j M Y') }}<br>{{ $l->created_at->format('H.i.s') }}</div>
            <div class="min-w-0 flex-1">
                <div class="flex flex-wrap items-center gap-1.5">
                    <span @class(['chip', 'chip-warn' => str_starts_with($l->aksi, 'koreksi') || str_contains($l->aksi, 'gagal') || $l->aksi === 'hapus', 'chip-neutral' => ! (str_starts_with($l->aksi, 'koreksi') || str_contains($l->aksi, 'gagal') || $l->aksi === 'hapus')])>{{ $l->aksi_label }}</span>
                    <span class="font-semibold text-navy">{{ $l->pelaku_nama ?? 'Sistem' }}</span>
                    @if ($l->peran)<span class="text-[11.5px] text-slate-400">{{ $l->peran }}</span>@endif
                </div>
                <div class="text-slate-700 mt-0.5 break-words">{{ $l->keterangan }}</div>
                @if ($l->sesudah || $l->sebelum)
                    <div class="mt-1 flex flex-wrap gap-1.5 text-[12px]">
                        @foreach (array_keys(($l->sesudah ?? []) + ($l->sebelum ?? [])) as $k)
                            @continue($loop->index >= 8)
                            <span class="rounded-md bg-slate-50 ring-1 ring-inset ring-slate-200 px-1.5 py-0.5 max-w-full break-all"><b>{{ $k }}</b>: @if ($l->sebelum)<span class="line-through text-slate-400">{{ \Illuminate\Support\Str::limit($tampil($l->sebelum[$k] ?? null), 60) }}</span> → @endif{{ \Illuminate\Support\Str::limit($tampil($l->sesudah[$k] ?? null), 60) }}</span>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    @endforeach
</div>
