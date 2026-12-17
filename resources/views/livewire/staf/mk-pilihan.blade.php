<div class="flex flex-col gap-4">
    <section class="card flex flex-wrap items-center gap-3">
        <span class="card-ikon"><x-ikon n="layers" size="16" /></span>
        <div class="min-w-0 flex-1">
            <div class="card-title">MK pilihan & KBK</div>
            <div class="card-sub">Mahasiswa boleh memilih KBK bila lulus minimal {{ $minMk }} MK pilihan KBK itu dengan nilai minimal {{ $nilaiMin }}</div>
        </div>
        <div class="flex flex-wrap gap-1.5">
            @foreach ($perKbk as $k => $n)<span class="chip {{ $n >= $minMk ? 'chip-navy' : 'chip-warn' }}" title="{{ $n < $minMk ? 'MK pilihan aktif kurang dari syarat minimal' : '' }}">{{ $k }} · {{ $n }}</span>@endforeach
        </div>
    </section>

    <div class="flex flex-wrap gap-1">
        @if ($bolehMk)<button wire:click="$set('tab', 'mk')" @class(['tab', 'tab-on' => $tab === 'mk'])>MK pilihan · {{ $mk->count() }}</button>@endif
        @if ($bolehKecuali)<button wire:click="$set('tab', 'pengecualian')" @class(['tab', 'tab-on' => $tab === 'pengecualian'])>Pengecualian KBK</button>@endif
    </div>

    @if ($tab === 'mk' && $bolehMk)
        @if ($form)
            <x-form-panel judul="{{ $editId ? 'Ubah MK pilihan' : 'MK pilihan baru' }}" ikon="layers" wire:submit="simpan">
                <div class="grid gap-3 sm:grid-cols-[140px_minmax(0,1fr)_90px]">
                    <div><label class="label">Kode</label><input wire:model="kode" class="field font-mono uppercase" placeholder="TIF-3101">@error('kode')<p class="err">{{ $message }}</p>@enderror</div>
                    <div><label class="label">Nama MK</label><input wire:model="nama" class="field">@error('nama')<p class="err">{{ $message }}</p>@enderror</div>
                    <div><label class="label">SKS</label><input type="number" min="1" max="6" wire:model="sks" class="field tabular-nums">@error('sks')<p class="err">{{ $message }}</p>@enderror</div>
                </div>
                <div class="mt-3">
                    <label class="label">KBK <span class="text-slate-400 font-normal">(boleh lebih dari satu)</span></label>
                    <div class="flex flex-wrap gap-2">
                        @foreach ($daftarKbk as $k)
                            <label class="flex items-center gap-2 rounded-lg ring-1 ring-inset ring-slate-200 px-2.5 py-1.5 text-[13px] cursor-pointer has-[:checked]:ring-navy has-[:checked]:bg-navy-50">
                                <input type="checkbox" value="{{ $k }}" wire:model="kbk" class="rounded text-navy">{{ $k }}
                            </label>
                        @endforeach
                    </div>
                    @error('kbk')<p class="err">{{ $message }}</p>@enderror
                </div>
                <label class="mt-3 flex items-center gap-2 text-[13px]"><input type="checkbox" wire:model="aktif" class="rounded text-navy">Aktif (tampil di formulir Data akademik)</label>
                <div class="flex gap-2 mt-4"><button class="btn"><x-ikon n="check" size="15" />Simpan</button><button type="button" wire:click="$set('form', false)" class="btn btn-ghost">Batal</button></div>
            </x-form-panel>
        @endif

        <x-impor-csv kolom="kode, nama, sks, kbk" catatan="KBK lebih dari satu dipisah tanda |, ditulis sama dengan daftar KBK. Kode yang sudah ada diperbarui." :hasil="$hasilImpor" />

        <div class="tbl-wrap">
            <div class="p-3 border-b border-slate-100 flex flex-wrap gap-2 items-center">
                <div class="field-cari sm:max-w-xs flex-1"><x-ikon n="search" size="15" /><input type="search" wire:model.live.debounce.300ms="cari" placeholder="Cari kode atau nama MK" class="field"></div>
                <button wire:click="baru" class="btn btn-gold btn-sm ml-auto"><x-ikon n="plus" size="14" />MK pilihan</button>
            </div>
            <table class="tbl tbl-r">
                <thead><tr><th>MK</th><th>SKS</th><th>KBK</th><th>Status</th><th class="text-right"></th></tr></thead>
                <tbody>
                @forelse ($mk as $r)
                    <tr wire:key="mk{{ $r->id }}">
                        <td class="td-utama"><span class="font-semibold text-slate-800">{{ $r->nama }}</span><span class="block font-mono text-[11.5px] text-slate-400">{{ $r->kode }}</span></td>
                        <td data-label="SKS" class="tabular-nums">{{ $r->sks }}</td>
                        <td data-label="KBK"><div class="flex flex-wrap gap-1">@foreach ((array) $r->kbk as $k)<span class="chip chip-neutral">{{ $k }}</span>@endforeach</div></td>
                        <td data-label="Status"><span class="chip {{ $r->aktif ? 'chip-ok' : 'chip-neutral' }}">{{ $r->aktif ? 'Aktif' : 'Nonaktif' }}</span></td>
                        <td class="text-right whitespace-nowrap">
                            <button wire:click="ubah({{ $r->id }})" class="btn btn-ghost btn-icon" aria-label="Ubah"><x-ikon n="pencil" size="15" /></button>
                            <button wire:click="hapus({{ $r->id }})" wire:confirm="Hapus MK ini? Nilai yang sudah diisi mahasiswa tetap tersimpan." class="btn btn-ghost btn-icon" aria-label="Hapus"><x-ikon n="trash" size="15" /></button>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5"><x-kosong ikon="layers" judul="Belum ada MK pilihan" pesan="Tambahkan MK pilihan atau impor dari CSV." /></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    @endif

    @if ($tab === 'pengecualian' && $bolehKecuali)
        <section class="card">
            <h2 class="card-title mb-1">Beri pengecualian</h2>
            <p class="card-sub mb-3">Mahasiswa boleh memilih KBK ini walau syarat MK pilihan belum terpenuhi.</p>
            <div class="grid gap-3 md:grid-cols-2">
                <div class="relative">
                    <label class="label">Mahasiswa</label>
                    @if ($terpilih)
                        <div class="field flex items-center gap-2"><span class="truncate flex-1">{{ $terpilih->nama }} <span class="font-mono text-slate-400 text-[12px]">{{ $terpilih->nim }}</span></span><button type="button" wire:click="$set('mhsId', null)" class="text-slate-400 hover:text-rose-600" aria-label="Ganti"><x-ikon n="x" size="14" /></button></div>
                    @else
                        <div class="field-cari"><x-ikon n="search" size="15" /><input wire:model.live.debounce.300ms="cariMhs" class="field" placeholder="Ketik nama atau NPM"></div>
                        @if ($calon->isNotEmpty())
                            <ul class="absolute z-20 mt-1 w-full rounded-lg bg-white shadow-lg ring-1 ring-slate-200 py-1 max-h-60 overflow-auto">
                                @foreach ($calon as $c)<li><button type="button" wire:click="pilihMhs({{ $c->id }})" class="w-full text-left px-3 py-1.5 text-[13px] hover:bg-slate-50">{{ $c->nama }} <span class="font-mono text-slate-400 text-[12px]">{{ $c->nim }}</span></button></li>@endforeach
                            </ul>
                        @endif
                    @endif
                    @error('mhsId')<p class="err">{{ $message }}</p>@enderror
                </div>
                <div><label class="label">KBK</label>
                    <select wire:model="kbkKecuali" class="field"><option value="">Pilih KBK</option>@foreach ($daftarKbk as $k)<option value="{{ $k }}">{{ $k }}</option>@endforeach</select>
                    @error('kbkKecuali')<p class="err">{{ $message }}</p>@enderror</div>
            </div>
            <div class="mt-3"><label class="label">Alasan</label><textarea wire:model="alasan" rows="2" class="field"></textarea>@error('alasan')<p class="err">{{ $message }}</p>@enderror</div>
            <div class="mt-3"><button wire:click="beriPengecualian" class="btn"><x-ikon n="check" size="15" />Simpan pengecualian</button></div>
        </section>

        <div class="tbl-wrap">
            <table class="tbl tbl-r">
                <thead><tr><th>Mahasiswa</th><th>KBK</th><th>Alasan</th><th>Oleh</th><th class="text-right"></th></tr></thead>
                <tbody>
                @forelse ($pengecualian as $p)
                    <tr wire:key="p{{ $p->id }}">
                        <td class="td-utama"><span class="font-semibold text-slate-800">{{ $p->mahasiswa?->nama }}</span><span class="block font-mono text-[11.5px] text-slate-400">{{ $p->mahasiswa?->nim }}</span></td>
                        <td data-label="KBK">{{ $p->kbk }}</td>
                        <td data-label="Alasan" class="max-w-[360px]">{{ $p->alasan }}</td>
                        <td data-label="Oleh" class="text-[12.5px] text-slate-500">{{ $p->pemberi?->name ?? '–' }}<span class="block">{{ $p->updated_at->translatedFormat('j M Y') }}</span></td>
                        <td class="text-right"><button wire:click="cabutPengecualian({{ $p->id }})" wire:confirm="Cabut pengecualian ini?" class="btn btn-ghost btn-icon" aria-label="Cabut"><x-ikon n="trash" size="15" /></button></td>
                    </tr>
                @empty
                    <tr><td colspan="5"><x-kosong ikon="user-check" judul="Belum ada pengecualian" /></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    @endif
</div>
