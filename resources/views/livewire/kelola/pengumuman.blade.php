<div class="flex flex-col gap-3">
    <div class="flex flex-wrap gap-2 items-center">
        <p class="muted">Tampil di beranda publik. Pengumuman kedaluwarsa (lewat "tampil sampai") otomatis disembunyikan.</p>
        <button wire:click="baru" class="btn ml-auto">+ Pengumuman</button>
    </div>

    @if ($form)
        <form wire:submit="simpan" class="card grid gap-3 md:grid-cols-4">
            <h2 class="h2 !text-base md:col-span-4">{{ $editId ? 'Ubah pengumuman' : 'Pengumuman baru' }}</h2>
            <div class="md:col-span-3"><label class="label">Judul</label><input wire:model="judul" class="field">@error('judul')<p class="err">{{ $message }}</p>@enderror</div>
            <div><label class="label">Kategori</label><select wire:model="kategori" class="field">@foreach (\App\Models\Pengumuman::KATEGORI as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</select></div>
            <div class="md:col-span-4"><label class="label">Isi</label><textarea wire:model="isi" rows="6" class="field"></textarea>@error('isi')<p class="err">{{ $message }}</p>@enderror</div>
            <div><label class="label">Status</label><select wire:model="status" class="field"><option value="terbit">Terbit</option><option value="draf">Draf</option></select></div>
            <div><label class="label">Terbit pada</label><input wire:model="terbit_pada" type="datetime-local" class="field">@error('terbit_pada')<p class="err">{{ $message }}</p>@enderror</div>
            <div><label class="label">Tampil sampai (opsional)</label><input wire:model="tampil_sampai" type="date" class="field">@error('tampil_sampai')<p class="err">{{ $message }}</p>@enderror</div>
            <label class="inline-flex items-center gap-1.5 text-sm self-end"><input type="checkbox" wire:model="disematkan" class="rounded border-gray-300 text-navy"> Sematkan di atas</label>
            <div class="md:col-span-4 flex gap-2">
                <button class="btn">Simpan</button>
                <button type="button" wire:click="$set('form', false)" class="btn btn-ghost">Batal</button>
            </div>
        </form>
    @endif

    <div class="card !p-0 overflow-x-auto">
        <table class="tbl">
            <thead><tr><th>Judul</th><th>Kategori</th><th>Status</th><th>Terbit</th><th>Tampil sampai</th><th></th></tr></thead>
            <tbody>
            @forelse ($rows as $p)
                <tr wire:key="p{{ $p->id }}">
                    <td>
                        @if ($p->disematkan)<span class="chip chip-navy mr-1">Disematkan</span>@endif
                        @if ($p->otomatis)<span class="chip chip-info mr-1">Otomatis</span>@endif
                        <span class="font-semibold">{{ $p->judul }}</span>
                        <div class="muted !text-xs">oleh {{ $p->pembuat?->name ?? 'sistem' }}</div>
                    </td>
                    <td>{{ \App\Models\Pengumuman::KATEGORI[$p->kategori] ?? $p->kategori }}</td>
                    <td><span class="chip {{ $p->status === 'terbit' ? 'chip-ok' : 'chip-neutral' }}">{{ ucfirst($p->status) }}</span></td>
                    <td class="whitespace-nowrap">{{ $p->terbit_pada?->translatedFormat('j M Y H:i') ?? '-' }}</td>
                    <td class="whitespace-nowrap">{{ $p->tampil_sampai?->translatedFormat('j M Y') ?? '-' }}</td>
                    <td class="whitespace-nowrap text-right">
                        @if ($p->status === 'terbit')<a href="{{ route('pengumuman.show', $p) }}" target="_blank" class="btn btn-ghost btn-sm">Lihat</a>@endif
                        <button wire:click="sematkan({{ $p->id }})" class="btn btn-ghost btn-sm">{{ $p->disematkan ? 'Lepas' : 'Sematkan' }}</button>
                        <button wire:click="edit({{ $p->id }})" class="btn btn-ghost btn-sm">Ubah</button>
                        <button wire:click="hapus({{ $p->id }})" wire:confirm="Hapus pengumuman ini?" class="btn btn-danger btn-sm">Hapus</button>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="muted text-center py-4">Belum ada pengumuman.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $rows->links() }}
</div>
