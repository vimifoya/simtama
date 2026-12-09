<div class="flex flex-col gap-3">
    <x-kepala sub="Tampil di beranda publik. Yang lewat tanggal tampil sampai otomatis disembunyikan.">
        <button wire:click="baru" class="btn"><x-ikon n="plus" size="16" />Pengumuman</button>
    </x-kepala>

    @if ($form)
        <x-form-panel wire:submit="simpan" :judul="$editId ? 'Ubah pengumuman' : 'Pengumuman baru'" ikon="megaphone">
            <div class="grid gap-3 sm:grid-cols-4">
                <div class="sm:col-span-3"><label class="label">Judul</label><input wire:model="judul" class="field">@error('judul')<p class="err">{{ $message }}</p>@enderror</div>
                <div><label class="label">Kategori</label><select wire:model="kategori" class="field">@foreach (\App\Models\Pengumuman::KATEGORI as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</select></div>
                <div class="sm:col-span-4"><label class="label">Isi</label><textarea wire:model="isi" rows="6" class="field leading-relaxed"></textarea>@error('isi')<p class="err">{{ $message }}</p>@enderror</div>
                <div><label class="label">Status</label><select wire:model="status" class="field"><option value="terbit">Terbit</option><option value="draf">Draf</option></select></div>
                <div><label class="label">Terbit pada</label><input wire:model="terbit_pada" type="datetime-local" class="field">@error('terbit_pada')<p class="err">{{ $message }}</p>@enderror</div>
                <div><label class="label">Tampil sampai</label><input wire:model="tampil_sampai" type="date" class="field">@error('tampil_sampai')<p class="err">{{ $message }}</p>@enderror</div>
                <div class="flex items-end"><label class="pilihan w-full"><input type="checkbox" wire:model="disematkan" class="cek"><x-ikon n="pin" size="14" />Sematkan di atas</label></div>
            </div>
            <div class="flex gap-2 mt-4 pt-3 border-t border-slate-100">
                <button class="btn"><x-ikon n="check" size="16" />Simpan</button>
                <button type="button" wire:click="$set('form', false)" class="btn btn-ghost">Batal</button>
            </div>
        </x-form-panel>
    @endif

    <div class="tbl-wrap">
        <table class="tbl tbl-r">
            <thead><tr><th>Pengumuman</th><th>Kategori</th><th>Status</th><th>Terbit</th><th>Tampil sampai</th><th></th></tr></thead>
            <tbody>
            @forelse ($rows as $p)
                <tr wire:key="p{{ $p->id }}">
                    <td class="td-utama max-w-md">
                        <div class="flex flex-wrap items-center gap-1 mb-0.5">
                            @if ($p->disematkan)<span class="chip chip-navy"><x-ikon n="pin" size="11" />Disematkan</span>@endif
                            @if ($p->otomatis)<span class="chip chip-info"><x-ikon n="sparkles" size="11" />Otomatis</span>@endif
                        </div>
                        <div class="font-semibold text-slate-800 leading-snug">{{ $p->judul }}</div>
                        <div class="text-[12px] text-slate-400">oleh {{ $p->pembuat?->name ?? 'sistem' }}</div>
                    </td>
                    <td data-label="Kategori" class="text-slate-600">{{ \App\Models\Pengumuman::KATEGORI[$p->kategori] ?? $p->kategori }}</td>
                    <td data-label="Status"><span class="chip {{ $p->status === 'terbit' ? 'chip-ok' : 'chip-neutral' }}"><span class="dot"></span>{{ ucfirst($p->status) }}</span></td>
                    <td data-label="Terbit" class="hp-sembunyi whitespace-nowrap text-slate-600 text-[12.5px]">{{ $p->terbit_pada?->translatedFormat('j M Y, H:i') ?? '-' }}</td>
                    <td data-label="Tampil sampai" class="whitespace-nowrap text-slate-600 text-[12.5px]">{{ $p->tampil_sampai?->translatedFormat('j M Y') ?? 'selamanya' }}</td>
                    <td class="td-aksi">
                        <div class="aksi">
                            @if ($p->status === 'terbit')<a href="{{ route('pengumuman.show', $p) }}" target="_blank" class="btn btn-ghost btn-sm btn-icon" title="Lihat"><x-ikon n="eye" size="15" /></a>@endif
                            <button wire:click="sematkan({{ $p->id }})" @class(['btn btn-sm btn-icon', 'btn-soft !text-gold-700' => $p->disematkan, 'btn-ghost' => ! $p->disematkan]) title="{{ $p->disematkan ? 'Lepas sematan' : 'Sematkan' }}"><x-ikon n="pin" size="15" /></button>
                            <button wire:click="edit({{ $p->id }})" class="btn btn-ghost btn-sm"><x-ikon n="pencil" size="14" />Ubah</button>
                            <button wire:click="hapus({{ $p->id }})" wire:confirm="Hapus pengumuman ini?" class="btn btn-danger btn-sm btn-icon" title="Hapus"><x-ikon n="trash" size="15" /></button>
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6"><x-kosong ikon="megaphone" judul="Belum ada pengumuman" pesan="Pengumuman yang terbit tampil di beranda publik." /></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $rows->links() }}
</div>
