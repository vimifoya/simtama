<div class="flex flex-col gap-3">
    <x-kepala sub="Berkas publik di beranda. Satu berkas Utama menjadi tombol Unduh Panduan.">
        <button wire:click="baru" class="btn"><x-ikon n="plus" size="16" />Berkas</button>
    </x-kepala>

    @if ($form)
        <x-form-panel wire:submit="simpan" :judul="$editId ? 'Ubah berkas' : 'Berkas baru'" ikon="upload">
            <div class="grid gap-3 sm:grid-cols-4">
                <div class="sm:col-span-2"><label class="label">Judul</label><input wire:model="judul" class="field" placeholder="mis. Panduan Skripsi Informatika 2026">@error('judul')<p class="err">{{ $message }}</p>@enderror</div>
                <div><label class="label">Kategori</label><select wire:model="kategori" class="field">@foreach (\App\Models\Unduhan::KATEGORI as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</select></div>
                <div><label class="label">Urutan</label><input wire:model="urutan" type="number" class="field"></div>
                <div class="sm:col-span-4"><label class="label">Keterangan (opsional)</label><input wire:model="keterangan" class="field"></div>
                <div class="sm:col-span-4">
                    <label class="label">Berkas {{ $editId ? '(kosongkan bila tidak diganti)' : '' }}</label>
                    <label class="flex flex-col items-center justify-center gap-1 rounded-xl border-2 border-dashed border-slate-300 bg-slate-50 px-4 py-5 text-center cursor-pointer hover:border-navy-300 hover:bg-navy-50/40">
                        <x-ikon n="upload" size="22" class="text-navy-300" />
                        <span class="text-[13px] font-semibold text-navy">{{ $file ? $file->getClientOriginalName() : 'Pilih berkas' }}</span>
                        <span class="text-[12px] text-slate-400">PDF, Word, Excel, PowerPoint, ODF, atau ZIP · maks {{ $maksMb }} MB</span>
                        <input type="file" wire:model="file" class="sr-only">
                    </label>
                    <div wire:loading wire:target="file" class="muted mt-1 flex items-center gap-1.5"><x-ikon n="refresh" size="14" class="animate-spin" />Mengunggah…</div>
                    @error('file')<p class="err">{{ $message }}</p>@enderror
                </div>
                <div class="sm:col-span-4 flex flex-wrap gap-1.5">
                    <label class="pilihan"><input type="checkbox" wire:model="publik" class="cek"><x-ikon n="globe" size="14" />Tampil di beranda publik</label>
                    <label class="pilihan"><input type="checkbox" wire:model="utama" class="cek"><x-ikon n="book" size="14" />Jadikan utama (Unduh Panduan)</label>
                </div>
            </div>
            <div class="flex gap-2 mt-4 pt-3 border-t border-slate-100">
                <button class="btn" wire:loading.attr="disabled" wire:target="file,simpan"><x-ikon n="check" size="16" />Simpan</button>
                <button type="button" wire:click="$set('form', false)" class="btn btn-ghost">Batal</button>
            </div>
        </x-form-panel>
    @endif

    <div class="tbl-wrap">
        <table class="tbl tbl-r">
            <thead><tr><th>Berkas</th><th>Kategori</th><th>Disk</th><th class="text-right">Diunduh</th><th></th></tr></thead>
            <tbody>
            @forelse ($rows as $u)
                <tr wire:key="u{{ $u->id }}">
                    <td class="td-utama">
                        <div class="flex items-center gap-2.5">
                            <span @class(['w-9 h-9 rounded-lg flex items-center justify-center shrink-0', 'bg-navy text-gold' => $u->utama, 'bg-navy-50 text-navy' => ! $u->utama])><x-ikon :n="$u->utama ? 'book' : 'file'" size="16" /></span>
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-1">
                                    <span class="font-semibold text-slate-800">{{ $u->judul }}</span>
                                    @if ($u->utama)<span class="chip chip-navy">Utama</span>@endif
                                    @unless ($u->publik)<span class="chip chip-neutral">Tersembunyi</span>@endunless
                                </div>
                                <a href="{{ route('berkas.show', $u->berkas) }}" class="text-[12px] text-slate-400 hover:text-navy-600 hover:underline">{{ \Illuminate\Support\Str::limit($u->berkas->nama_asli, 40) }} · {{ $u->berkas->ukuranTerbaca() }}</a>
                            </div>
                        </div>
                    </td>
                    <td data-label="Kategori" class="text-slate-600">{{ \App\Models\Unduhan::KATEGORI[$u->kategori] ?? $u->kategori }}</td>
                    <td data-label="Disk"><span class="chip chip-neutral font-mono"><x-ikon n="cloud" size="11" />{{ $u->berkas->disk }}</span></td>
                    <td data-label="Diunduh" class="text-right tabular-nums font-semibold">{{ number_format($u->jumlah_unduh, 0, ',', '.') }}×</td>
                    <td class="td-aksi">
                        <div class="aksi">
                            @unless ($u->utama)<button wire:click="jadikanUtama({{ $u->id }})" class="btn btn-soft btn-sm" title="Jadikan utama"><x-ikon n="book" size="14" /><span class="hidden xl:inline">Jadikan utama</span></button>@endunless
                            <button wire:click="edit({{ $u->id }})" class="btn btn-ghost btn-sm"><x-ikon n="pencil" size="14" />Ubah</button>
                            <button wire:click="hapus({{ $u->id }})" wire:confirm="Hapus berkas ini?" class="btn btn-danger btn-sm btn-icon" title="Hapus"><x-ikon n="trash" size="15" /></button>
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5"><x-kosong ikon="file" judul="Belum ada berkas" pesan="Unggah panduan skripsi dan template lampiran." /></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
