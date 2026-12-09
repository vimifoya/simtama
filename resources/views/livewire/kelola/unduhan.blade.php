<div class="flex flex-col gap-3">
    <div class="flex flex-wrap gap-2 items-center">
        <p class="muted">Berkas publik di beranda. Satu berkas bertanda <strong>Utama</strong> menjadi tombol "Unduh Panduan".</p>
        <button wire:click="baru" class="btn ml-auto">+ Berkas</button>
    </div>

    @if ($form)
        <form wire:submit="simpan" class="card grid gap-3 md:grid-cols-4">
            <h2 class="h2 !text-base md:col-span-4">{{ $editId ? 'Ubah berkas' : 'Berkas baru' }}</h2>
            <div class="md:col-span-2"><label class="label">Judul</label><input wire:model="judul" class="field" placeholder="mis. Panduan Skripsi Informatika 2026">@error('judul')<p class="err">{{ $message }}</p>@enderror</div>
            <div><label class="label">Kategori</label><select wire:model="kategori" class="field">@foreach (\App\Models\Unduhan::KATEGORI as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</select></div>
            <div><label class="label">Urutan</label><input wire:model="urutan" type="number" class="field"></div>
            <div class="md:col-span-2"><label class="label">Keterangan (opsional)</label><input wire:model="keterangan" class="field"></div>
            <div class="md:col-span-2">
                <label class="label">Berkas {{ $editId ? '(kosongkan bila tidak diganti)' : '' }}</label>
                <input type="file" wire:model="file" class="text-sm">
                <div wire:loading wire:target="file" class="muted">Mengunggah…</div>
                @error('file')<p class="err">{{ $message }}</p>@enderror
                <p class="muted !text-xs">PDF, Word, Excel, PowerPoint, ODF, atau ZIP. Maks {{ $maksMb }} MB.</p>
            </div>
            <label class="inline-flex items-center gap-1.5 text-sm"><input type="checkbox" wire:model="publik" class="rounded border-gray-300 text-navy"> Tampil di beranda publik</label>
            <label class="inline-flex items-center gap-1.5 text-sm"><input type="checkbox" wire:model="utama" class="rounded border-gray-300 text-navy"> Jadikan utama (tombol Unduh Panduan)</label>
            <div class="md:col-span-4 flex gap-2">
                <button class="btn" wire:loading.attr="disabled">Simpan</button>
                <button type="button" wire:click="$set('form', false)" class="btn btn-ghost">Batal</button>
            </div>
        </form>
    @endif

    <div class="card !p-0 overflow-x-auto">
        <table class="tbl">
            <thead><tr><th>Judul</th><th>Kategori</th><th>Berkas</th><th>Disk</th><th class="text-right">Diunduh</th><th></th></tr></thead>
            <tbody>
            @forelse ($rows as $u)
                <tr wire:key="u{{ $u->id }}">
                    <td>
                        @if ($u->utama)<span class="chip chip-navy mr-1">Utama</span>@endif
                        @unless ($u->publik)<span class="chip chip-neutral mr-1">Tersembunyi</span>@endunless
                        <span class="font-semibold">{{ $u->judul }}</span>
                        @if ($u->keterangan)<div class="muted !text-xs">{{ $u->keterangan }}</div>@endif
                    </td>
                    <td>{{ \App\Models\Unduhan::KATEGORI[$u->kategori] ?? $u->kategori }}</td>
                    <td><a href="{{ route('berkas.show', $u->berkas) }}" class="text-navy-600 underline">{{ \Illuminate\Support\Str::limit($u->berkas->nama_asli, 40) }}</a><div class="muted !text-xs">{{ $u->berkas->ukuranTerbaca() }}</div></td>
                    <td><code class="text-xs">{{ $u->berkas->disk }}</code></td>
                    <td class="text-right">{{ $u->jumlah_unduh }}</td>
                    <td class="whitespace-nowrap text-right">
                        @unless ($u->utama)<button wire:click="jadikanUtama({{ $u->id }})" class="btn btn-ghost btn-sm">Jadikan utama</button>@endunless
                        <button wire:click="edit({{ $u->id }})" class="btn btn-ghost btn-sm">Ubah</button>
                        <button wire:click="hapus({{ $u->id }})" wire:confirm="Hapus berkas ini?" class="btn btn-danger btn-sm">Hapus</button>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="muted text-center py-4">Belum ada berkas.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
