<div class="grid gap-4 xl:grid-cols-[minmax(0,1.65fr)_minmax(0,1fr)] items-start">
    <div class="flex flex-col gap-4 min-w-0">
        <section class="card">
            <div class="flex flex-wrap items-start gap-3">
                <span class="w-10 h-10 rounded-xl bg-navy text-gold flex items-center justify-center shrink-0"><x-ikon n="graduation" size="19" /></span>
                <div class="min-w-0 flex-1">
                    <div class="card-title">Data akademik</div>
                    <div class="card-sub">@if ($transisi)Perbarui SKS, IPK, dan transkrip setelah ada nilai baru; angka dipakai syarat ujian setelah disahkan {{ $m->dosenPa ? 'Dosen PA ('.$m->dosenPa->nama_lengkap.')' : 'Dosen PA' }}.@else Dipakai sebagai syarat Kompre, seminar, dan sidang setelah disahkan {{ $m->dosenPa ? 'Dosen PA ('.$m->dosenPa->nama_lengkap.')' : 'Dosen PA' }}.@endif</div>
                </div>
                @if ($menunggu)<span class="chip chip-warn">Menunggu pengesahan</span>@elseif ($sah)<span class="chip chip-ok">Sah</span>@endif
            </div>

            @php($tampil = $menunggu ?? $sah)
            <dl class="mt-4 grid grid-cols-3 gap-2 text-center">
                <div class="rounded-lg bg-slate-50 py-2"><dt class="eyebrow">SKS lulus</dt><dd class="text-[20px] font-extrabold text-navy tabular-nums">{{ $tampil?->sks_lulus ?? '-' }}</dd></div>
                <div class="rounded-lg bg-slate-50 py-2"><dt class="eyebrow">IPK</dt><dd class="text-[20px] font-extrabold text-navy tabular-nums">{{ $tampil ? number_format((float) $tampil->ipk, 2) : '-' }}</dd></div>
                <div class="rounded-lg bg-slate-50 py-2"><dt class="eyebrow">Nilai D/E</dt><dd class="text-[20px] font-extrabold {{ $tampil?->ada_de ? 'text-rose-600' : 'text-emerald-600' }}">{{ $tampil ? ($tampil->ada_de ? 'Ada' : 'Tidak') : '-' }}</dd></div>
            </dl>

            @if ($pakaiKbk)
                <div class="mt-3">
                    <div class="eyebrow mb-1.5">Syarat KBK</div>
                    <div class="flex flex-wrap gap-1.5">
                        @foreach ($statusKbk as $kbkNama => $st)
                            <span class="chip {{ $st['boleh'] ? 'chip-ok' : 'chip-neutral' }}" title="{{ $st['pengecualian'] ? 'Pengecualian: '.$st['pengecualian'] : ($st['alasan'] ?? '') }}">
                                <x-ikon n="{{ $st['boleh'] ? 'check' : 'lock' }}" size="12" />{{ $kbkNama }} · {{ $st['pengecualian'] ? 'dikecualikan' : $st['lulus'].'/'.$st['min'] }}
                            </span>
                        @endforeach
                    </div>
                    @if ($mkTampil)
                        <details class="mt-2 text-[12.5px]">
                            <summary class="cursor-pointer text-navy-500 font-semibold">{{ count($mkTampil) }} MK pilihan {{ $menunggu ? 'dikirim' : 'tercatat' }}</summary>
                            <ul class="mt-1.5 grid gap-1 sm:grid-cols-2">
                                @foreach ($mkTampil as $e)
                                    <li class="flex items-center gap-2 rounded-md bg-slate-50 px-2 py-1"><span class="font-mono text-[11px] text-slate-400">{{ $e['kode'] }}</span><span class="truncate flex-1">{{ $e['nama'] }}</span><strong class="text-navy">{{ $e['nilai'] }}</strong></li>
                                @endforeach
                            </ul>
                        </details>
                    @endif
                </div>
            @endif

            @if ($menunggu)
                <p class="mt-3 text-[12.5px] text-slate-500">Dikirim {{ $menunggu->created_at->translatedFormat('j M Y, H:i') }}.@if ($m->dosenPa) Bila Dosen PA belum merespons sampai {{ $batas->translatedFormat('j M') }}, Koordinator Skripsi atau staf prodi dapat mengesahkannya.@endif</p>
            @endif
            @if ($ditolak)
                <div class="mt-3 rounded-lg bg-rose-50 ring-1 ring-inset ring-rose-200 px-3 py-2.5 text-[13px] text-rose-800 flex gap-2">
                    <x-ikon n="alert" size="16" class="mt-0.5" /><div><strong>Dikembalikan {{ $ditolak->peranLabel() }}:</strong> {{ $ditolak->catatan }}</div>
                </div>
            @endif
            @if ($hambatan && ! $menunggu)
                <ul class="mt-3 space-y-1">
                    @foreach ($hambatan as $h)<li class="text-[12.5px] text-slate-600 flex gap-1.5"><x-ikon n="info" size="14" class="text-navy-300 mt-0.5" />{{ $h }}</li>@endforeach
                </ul>
            @endif

            @unless ($form)
                <div class="mt-4 pt-3 border-t border-slate-100 flex flex-wrap items-center gap-2">
                    @if ($menunggu?->transkrip)<a href="{{ route('berkas.show', $menunggu->transkrip) }}" class="btn btn-ghost btn-sm"><x-ikon n="file" size="14" />Transkrip terkirim</a>@endif
                    <button wire:click="buka" class="btn btn-gold ml-auto"><x-ikon n="{{ $menunggu ? 'pencil' : ($sah ? 'refresh' : 'plus') }}" size="16" />{{ $menunggu ? 'Ubah data' : ($sah ? 'Perbarui data' : 'Isi data akademik') }}</button>
                </div>
            @endunless
        </section>

        @if ($form)
            <x-form-panel judul="{{ $menunggu ? 'Ubah data akademik' : 'Data akademik terbaru' }}" ikon="graduation" wire:submit="kirim">
                <div class="grid gap-3 sm:grid-cols-3">
                    <div><label class="label">SKS lulus</label><input type="number" min="0" max="200" wire:model="sks_lulus" class="field tabular-nums">@error('sks_lulus')<p class="err">{{ $message }}</p>@enderror</div>
                    <div><label class="label">IPK</label><input inputmode="decimal" wire:model="ipk" class="field tabular-nums" placeholder="3,45">@error('ipk')<p class="err">{{ $message }}</p>@enderror</div>
                    <div><label class="label">Ada nilai D/E?</label>
                        <select wire:model="ada_de" class="field"><option value="0">Tidak ada</option><option value="1">Ada</option></select>@error('ada_de')<p class="err">{{ $message }}</p>@enderror</div>
                </div>
                @if ($pakaiKbk && $daftarMk->isNotEmpty())
                    <div class="mt-4">
                        <label class="label">MK pilihan yang sudah diambil <span class="text-slate-400 font-normal">(isi nilainya, kosongkan yang belum diambil)</span></label>
                        <div class="grid gap-1.5 sm:grid-cols-2">
                            @foreach ($daftarMk as $mkp)
                                <div class="flex items-center gap-2 rounded-lg ring-1 ring-inset ring-slate-200 px-2.5 py-1.5" wire:key="mk{{ $mkp->id }}">
                                    <div class="min-w-0 flex-1">
                                        <div class="text-[13px] font-semibold text-slate-700 truncate">{{ $mkp->nama }}</div>
                                        <div class="text-[11px] text-slate-400"><span class="font-mono">{{ $mkp->kode }}</span> · {{ implode(', ', $mkp->kbk ?? []) }}</div>
                                    </div>
                                    <select wire:model="mk.{{ $mkp->id }}" class="field !w-20 !py-1">
                                        <option value="">-</option>
                                        @foreach ($huruf as $h)<option value="{{ $h }}">{{ $h }}</option>@endforeach
                                    </select>
                                </div>
                            @endforeach
                        </div>
                        @error('mk')<p class="err">{{ $message }}</p>@enderror
                    </div>
                @endif
                <div class="mt-3">
                    <label class="label">Transkrip / KHS terbaru <span class="text-slate-400 font-normal">(PDF/foto, maks {{ $maksMb }} MB{{ $menunggu?->transkrip_id ? ', kosongkan bila tetap' : '' }})</span></label>
                    <input type="file" wire:model="transkrip" accept=".pdf,image/*" class="field">
                    <div wire:loading wire:target="transkrip" class="text-[12px] text-slate-500 mt-1">Mengunggah…</div>
                    @error('transkrip')<p class="err">{{ $message }}</p>@enderror
                </div>
                <div class="flex gap-2 mt-4"><button class="btn" wire:loading.attr="disabled"><x-ikon n="send" size="15" />Kirim ke Dosen PA</button><button type="button" wire:click="$set('form', false)" class="btn btn-ghost">Batal</button></div>
            </x-form-panel>
        @endif
    </div>

    <aside class="card">
        <h2 class="card-title mb-2">Riwayat pengesahan</h2>
        <ul class="divide-y divide-slate-100">
            @forelse ($riwayat as $r)
                <li class="py-2 flex flex-wrap items-center gap-x-2 gap-y-0.5 text-[13px]" wire:key="r{{ $r->id }}">
                    <span class="font-semibold text-navy tabular-nums">{{ $r->sks_lulus }} SKS · {{ number_format((float) $r->ipk, 2) }}</span>
                    <span class="chip {{ $r->statusChip() }}">{{ $r->statusLabel() }}</span>
                    @if ($r->transkrip)<a href="{{ route('berkas.show', $r->transkrip) }}" class="ml-auto text-[12px] text-navy-500 hover:underline">Transkrip</a>@endif
                    <div class="w-full text-[11.5px] text-slate-500">
                        {{ $r->created_at->translatedFormat('j M Y') }}
                        @if ($r->diputuskan_at) · {{ $r->peranLabel() }} {{ $r->pemutus?->name }}, {{ $r->diputuskan_at->translatedFormat('j M Y') }}@endif
                        @if ($r->isian_awal) · dibetulkan dari {{ $r->isian_awal['sks_lulus'] }} SKS / {{ $r->isian_awal['ipk'] }}@endif
                    </div>
                </li>
            @empty
                <li><x-kosong ikon="graduation" judul="Belum ada data" class="!py-4" /></li>
            @endforelse
        </ul>
    </aside>
</div>
