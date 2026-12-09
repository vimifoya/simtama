<div class="flex flex-col gap-4 max-w-4xl">
    <form wire:submit="simpan" class="card">
        <div class="card-head">
            <span class="card-ikon"><x-ikon n="cloud" size="16" /></span>
            <div><div class="card-title">Disk aktif untuk unggahan baru</div><div class="card-sub">Berkas lama tetap dibaca dari disk asalnya. Kredensial diatur di <code>.env</code> server.</div></div>
        </div>
        <div class="flex flex-col gap-2">
            @foreach ($disks as $nama => $d)
                <div wire:key="disk-{{ $nama }}" @class(['rounded-xl ring-1 ring-inset p-3 transition', 'ring-navy-600/50 bg-navy-50/50' => $diskAktif === $nama, 'ring-slate-200' => $diskAktif !== $nama, 'opacity-70' => ! $d['siap']])>
                    <div class="flex flex-wrap items-center gap-3">
                        <label class="flex items-center gap-3 flex-1 min-w-[220px] cursor-pointer">
                            <input type="radio" wire:model.live="diskAktif" value="{{ $nama }}" @disabled(! $d['siap']) class="text-navy focus:ring-navy-600">
                            <span @class(['w-9 h-9 rounded-lg flex items-center justify-center shrink-0', 'bg-navy text-gold' => $diskAktif === $nama, 'bg-slate-100 text-slate-500' => $diskAktif !== $nama])><x-ikon :n="$nama === 'berkas_lokal' ? 'database' : 'cloud'" size="17" /></span>
                            <span class="min-w-0">
                                <span class="block font-semibold text-[13.5px] text-slate-800">{{ $d['label'] }}</span>
                                <span class="block text-[12px] text-slate-400 font-mono">{{ $nama }}@if ($s = $statistik[$nama] ?? null) · {{ $s->jumlah }} berkas · {{ number_format($s->total / 1048576, 1, ',', '.') }} MB @endif</span>
                            </span>
                        </label>
                        <span class="chip {{ $d['siap'] ? 'chip-ok' : 'chip-neutral' }}"><span class="dot"></span>{{ $d['siap'] ? 'Terkonfigurasi' : 'Belum dikonfigurasi' }}</span>
                        <button type="button" wire:click="uji('{{ $nama }}')" class="btn btn-ghost btn-sm" wire:loading.attr="disabled" wire:target="uji('{{ $nama }}')">
                            <x-ikon n="refresh" size="14" wire:loading.class="animate-spin" wire:target="uji('{{ $nama }}')" />Uji koneksi
                        </button>
                    </div>
                    @if (isset($hasilUji[$nama]))
                        <p @class(['mt-2 text-[12.5px] flex items-start gap-1.5 animate-muncul', 'text-emerald-700' => $hasilUji[$nama]['ok'], 'text-rose-700' => ! $hasilUji[$nama]['ok']])>
                            <x-ikon :n="$hasilUji[$nama]['ok'] ? 'check-circle' : 'alert'" size="14" class="mt-0.5" />{{ $hasilUji[$nama]['pesan'] }}
                        </p>
                    @endif
                </div>
            @endforeach
            @error('diskAktif')<p class="err">{{ $message }}</p>@enderror
        </div>
        <div class="mt-4 pt-3 border-t border-slate-100 flex flex-wrap items-end gap-3">
            <div>
                <label class="label">Ukuran maksimum per berkas</label>
                <div class="flex items-center gap-2"><input wire:model="maksMb" type="number" class="field !w-24"><span class="muted">MB</span></div>
                @error('maksMb')<p class="err">{{ $message }}</p>@enderror
            </div>
            <p class="text-[12px] text-slate-400 flex-1 min-w-[200px]">Pastikan <code>upload_max_filesize</code> dan <code>post_max_size</code> PHP di hosting tidak lebih kecil.</p>
            <button class="btn"><x-ikon n="check" size="16" />Simpan</button>
        </div>
    </form>
</div>
