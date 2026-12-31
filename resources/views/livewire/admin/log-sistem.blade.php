@php $tampil = fn ($v) => $v === null || $v === '' ? 'kosong' : (is_array($v) ? json_encode($v, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : (is_bool($v) ? ($v ? 'ya' : 'tidak') : (string) $v)); @endphp
<div class="flex flex-col gap-3">
    <section class="card !p-3">
        <div class="grid gap-2 sm:grid-cols-2 lg:grid-cols-4">
            <div class="sm:col-span-2 relative">
                <x-ikon n="search" size="15" class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400" />
                <input wire:model.live.debounce.400ms="q" type="search" class="field !pl-9" placeholder="Cari nama, NPM/NIP, judul, ID, IP…" aria-label="Cari log">
            </div>
            <input wire:model.live.debounce.400ms="pelaku" class="field" placeholder="Pelaku (nama atau sistem)" aria-label="Pelaku">
            <select wire:model.live="peran" class="field" aria-label="Peran">
                <option value="">Semua peran</option>
                @foreach (\App\Enums\Peran::cases() as $p)<option value="{{ $p->value }}">{{ $p->label() }}</option>@endforeach
            </select>
            <select wire:model.live="modul" class="field" aria-label="Modul">
                <option value="">Semua modul</option>
                @foreach (\App\Models\LogSistem::MODUL as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach
            </select>
            <select wire:model.live="aksi" class="field" aria-label="Jenis aksi">
                <option value="">Semua aksi</option>
                @foreach (\App\Models\LogSistem::AKSI as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach
            </select>
            <select wire:model.live="objek" class="field" aria-label="Objek">
                <option value="">Semua objek</option>
                @foreach ($objekList as $o)<option value="{{ $o }}">{{ \Illuminate\Support\Str::headline(class_basename($o)) }}</option>@endforeach
            </select>
            <div class="grid grid-cols-[minmax(0,1fr)_auto_minmax(0,1fr)] gap-1.5 items-center">
                <input wire:model.live="dari" type="date" class="field min-w-0 !px-2" aria-label="Dari tanggal">
                <span class="text-slate-400">–</span>
                <input wire:model.live="sampai" type="date" class="field min-w-0 !px-2" aria-label="Sampai tanggal">
            </div>
        </div>
        <div class="flex flex-wrap items-center gap-2 mt-2.5">
            <span class="text-[12.5px] text-slate-500">{{ number_format($log->total(), 0, ',', '.') }} catatan</span>
            @if ($this->filter())<button wire:click="reset_filter" class="btn btn-ghost btn-sm"><x-ikon n="x" size="14" />Hapus filter</button>@endif
            <div class="flex gap-2 ml-auto">
                <button wire:click="cekKeutuhan" wire:loading.attr="disabled" class="btn btn-ghost btn-sm"><x-ikon n="lock" size="14" />Cek keutuhan log</button>
                <a href="{{ route('admin.log-sistem.csv', $this->filter()) }}" class="btn btn-ghost btn-sm"><x-ikon n="download" size="14" />CSV</a>
            </div>
        </div>
        @if ($keutuhan)
            <div @class(['mt-2.5 rounded-lg px-3 py-2 text-[13px] flex items-center gap-2', 'bg-emerald-50 text-emerald-800' => ! $keutuhan['rusak'], 'bg-red-50 text-red-800' => $keutuhan['rusak']])>
                <x-ikon :n="$keutuhan['rusak'] ? 'alert' : 'check-circle'" size="16" />
                @if ($keutuhan['rusak'])
                    Log tidak utuh: catatan #{{ $keutuhan['rusak'] }} tidak cocok dengan rantai sebelumnya (kemungkinan diubah langsung di database).
                @else
                    Log utuh. {{ number_format($keutuhan['jumlah'], 0, ',', '.') }} catatan diperiksa, tidak ada yang diubah atau dihapus.
                @endif
            </div>
        @endif
    </section>

    <section class="card !p-0 overflow-hidden">
        @if ($log->isEmpty())
            <div class="p-4"><x-kosong ikon="clock" judul="Tidak ada catatan" pesan="Belum ada kejadian yang cocok dengan pencarian ini." /></div>
        @else
            <div class="divide-y divide-slate-100">
                @foreach ($log as $l)
                    <div wire:key="log-{{ $l->id }}">
                        <button type="button" wire:click="alih({{ $l->id }})" class="w-full text-left px-3 sm:px-4 py-2.5 flex gap-3 text-[13px] hover:bg-slate-50">
                            <div class="w-[84px] shrink-0 text-[12px] text-slate-500 tabular-nums leading-tight">{{ $l->created_at->translatedFormat('j M Y') }}<br>{{ $l->created_at->format('H.i.s') }}</div>
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <span @class(['chip', 'chip-warn' => in_array($l->aksi, ['hapus', 'login_gagal', 'terkunci', 'gagal', 'tugas_gagal', 'antrean_gagal']) || str_starts_with($l->aksi, 'koreksi'), 'chip-neutral' => ! (in_array($l->aksi, ['hapus', 'login_gagal', 'terkunci', 'gagal', 'tugas_gagal', 'antrean_gagal']) || str_starts_with($l->aksi, 'koreksi'))])>{{ $l->aksi_label }}</span>
                                    <span class="text-[11.5px] text-slate-500">{{ $l->modul_label }}</span>
                                    <span class="font-semibold text-navy">{{ $l->pelaku_nama ?? 'Sistem' }}</span>
                                    @if ($l->penyamar_id)<span class="chip chip-warn">lewat Masuk sebagai</span>@endif
                                </div>
                                <div class="text-slate-700 mt-0.5 break-words">{{ $l->keterangan }}</div>
                            </div>
                            <x-ikon n="chevron-down" size="15" class="text-slate-400 shrink-0 mt-1 transition-transform {{ $buka === $l->id ? 'rotate-180' : '' }}" />
                        </button>
                        @if ($buka === $l->id)
                            <div class="px-3 sm:px-4 pb-3 sm:pl-[108px] text-[12.5px]">
                                <dl class="grid grid-cols-[110px_minmax(0,1fr)] gap-x-3 gap-y-1 text-slate-600">
                                    <dt class="text-slate-400">ID log</dt><dd>#{{ $l->id }}</dd>
                                    <dt class="text-slate-400">Peran saat itu</dt><dd>{{ $l->peran ?: '–' }}</dd>
                                    @if ($l->subjek_type)<dt class="text-slate-400">Objek</dt><dd class="break-words">{{ $l->subjek_label ?: class_basename($l->subjek_type).' #'.$l->subjek_id }}</dd>@endif
                                    <dt class="text-slate-400">IP</dt><dd>{{ $l->ip ?: '–' }}</dd>
                                    <dt class="text-slate-400">Perangkat</dt><dd class="break-words">{{ $l->perangkat ?: '–' }}</dd>
                                </dl>
                                @if ($l->sebelum || $l->sesudah)
                                    <div class="mt-2 overflow-x-auto">
                                        <table class="tbl text-[12.5px]">
                                            <thead><tr><th>Data</th><th>Sebelum</th><th>Sesudah</th></tr></thead>
                                            <tbody>
                                                @foreach (array_keys(($l->sebelum ?? []) + ($l->sesudah ?? [])) as $k)
                                                    <tr><td class="font-medium">{{ $k }}</td><td class="text-slate-500 break-all">{{ $tampil($l->sebelum[$k] ?? null) }}</td><td class="break-all">{{ $tampil($l->sesudah[$k] ?? null) }}</td></tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                @endif
                                @if ($l->data)
                                    <div class="mt-2 text-slate-500 break-all">{{ $tampil($l->data) }}</div>
                                @endif
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
            <div class="p-3">{{ $log->links() }}</div>
        @endif
    </section>

    @if ($arsip->isNotEmpty())
        <section class="card">
            <div class="card-head"><span class="card-ikon"><x-ikon n="database" size="16" /></span><div><div class="card-title">Arsip tahunan</div></div></div>
            <div class="flex flex-wrap gap-2">
                @foreach ($arsip as $a)<a href="{{ route('admin.log-sistem.arsip', basename($a)) }}" class="btn btn-ghost btn-sm"><x-ikon n="download" size="14" />{{ basename($a) }}</a>@endforeach
            </div>
        </section>
    @endif
</div>
