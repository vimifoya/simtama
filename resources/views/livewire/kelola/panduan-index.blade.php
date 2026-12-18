<div class="flex flex-col gap-4">
    <div class="flex flex-wrap items-center gap-2">
        <div class="field-cari flex-1 min-w-[200px] sm:max-w-xs"><x-ikon n="search" size="15" /><input type="search" wire:model.live.debounce.300ms="cari" placeholder="Cari panduan" class="field"></div>
        <a href="{{ route('panduan.index') }}" wire:navigate class="btn btn-ghost btn-sm ml-auto"><x-ikon n="eye" size="14" />Lihat Pusat Panduan</a>
        <button wire:click="baru" class="btn btn-sm"><x-ikon n="plus" size="14" />Panduan baru</button>
    </div>

    @if ($form)
        <x-form-panel wire:submit="simpan" :judul="$editId ? 'Ubah panduan' : 'Panduan baru'" ikon="help" tutup="$set('form', false)">
            <div class="grid gap-3 lg:grid-cols-2">
                <div class="flex flex-col gap-3">
                    <div><label class="label">Judul</label><input wire:model="f.judul" class="field font-semibold" maxlength="150" placeholder="mis. Mendaftar Seminar Proposal">@error('f.judul')<p class="err">{{ $message }}</p>@enderror</div>
                    <div><label class="label">Ringkasan (satu kalimat)</label><input wire:model="f.ringkasan" class="field" maxlength="300">@error('f.ringkasan')<p class="err">{{ $message }}</p>@enderror</div>
                    <div>
                        <label class="label">Isi</label>
                        <textarea wire:model.live.debounce.600ms="f.isi" rows="10" class="field font-mono !text-[12.5px]" placeholder="1. Buka menu **Seminar & sidang**.&#10;2. Unggah berkas syarat.&#10;[gambar 1]&#10;3. Tekan Kirim ke staf prodi."></textarea>
                        @error('f.isi')<p class="err">{{ $message }}</p>@enderror
                        <p class="text-[11.5px] text-slate-500 mt-1">1. 2. 3. = langkah · - = poin · **tebal** · [gambar 1] = sisipkan gambar · [[sidang.toefl_min]] = angka pengaturan</p>
                    </div>
                    <div><label class="label">Contoh pertanyaan untuk asisten (satu per baris)</label><textarea wire:model="f.variasi" rows="3" class="field" placeholder="cara daftar sempro&#10;bagaimana mendaftar seminar proposal"></textarea></div>
                </div>
                <div class="flex flex-col gap-3">
                    <div><label class="label">Untuk peran</label>
                        <div class="flex flex-wrap gap-x-3 gap-y-1">@foreach ($peranPilihan as $k => $l)<label class="pilihan"><input type="checkbox" wire:model="f.peran" value="{{ $k }}" class="cek">{{ $l }}</label>@endforeach</div>
                        <p class="text-[11.5px] text-slate-500 mt-0.5">Tidak dicentang = semua peran.</p></div>
                    <div><label class="label">Tampil di tombol ? halaman</label>
                        <select wire:model="f.halaman" multiple size="5" class="field !h-auto">@foreach (\App\Livewire\Kelola\PanduanIndex::HALAMAN as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select>
                        <p class="text-[11.5px] text-slate-500 mt-0.5">Tahan Ctrl untuk memilih lebih dari satu.</p></div>
                    <div class="grid grid-cols-2 gap-3">
                        <div><label class="label">Tombol "Buka halaman"</label>
                            <select wire:model="f.rute" class="field"><option value="">Tanpa tombol</option>@foreach (\App\Livewire\Kelola\PanduanIndex::HALAMAN as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select></div>
                        <div><label class="label">Tur "Tunjukkan"</label>
                            <select wire:model="f.tur" class="field"><option value="">Tanpa tur</option>@foreach ($turPilihan as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select></div>
                    </div>
                    <div>
                        <label class="label">Gambar</label>
                        @if ($gambar)
                            <div class="flex flex-wrap gap-2 mb-2">
                                @foreach ($gambar as $i => $gid)
                                    @if ($b = $berkasGambar[$gid] ?? null)
                                        <div class="relative w-24" wire:key="g{{ $gid }}">
                                            <img src="{{ route('berkas.show', [$b, 'tampil' => 1]) }}" alt="" class="w-24 h-16 object-cover rounded-lg ring-1 ring-slate-200">
                                            <span class="absolute top-1 left-1 chip !py-0 !bg-navy !text-white !ring-navy">{{ $i + 1 }}</span>
                                            <div class="flex justify-between mt-0.5">
                                                <button type="button" wire:click="geser({{ $i }}, -1)" class="text-[11px] text-slate-500 hover:text-navy" @disabled($i === 0)>‹</button>
                                                <button type="button" wire:click="hapusGambar({{ $gid }})" class="text-[11px] text-rose-600 hover:underline">Hapus</button>
                                                <button type="button" wire:click="geser({{ $i }}, 1)" class="text-[11px] text-slate-500 hover:text-navy" @disabled($loop->last)>›</button>
                                            </div>
                                        </div>
                                    @endif
                                @endforeach
                            </div>
                        @endif
                        <input type="file" wire:model="gambarBaru" multiple accept="image/png,image/jpeg,image/webp" class="field !py-1.5">
                        @error('gambarBaru.*')<p class="err">{{ $message }}</p>@enderror
                        @if ($gambarBaru)<p class="text-[11.5px] text-slate-500 mt-0.5">{{ count($gambarBaru) }} gambar baru menjadi gambar {{ count($gambar) + 1 }}–{{ count($gambar) + count($gambarBaru) }} setelah disimpan.</p>@endif
                    </div>
                    <div class="flex flex-wrap items-end gap-3">
                        <div><label class="label">Urutan</label><input type="number" wire:model="f.urutan" min="0" max="9999" class="field !w-24"></div>
                        <label class="pilihan"><input type="checkbox" wire:model="f.aktif" class="cek">Aktif</label>
                    </div>
                    @if ($pratinjau && trim($f['isi'] ?? '') !== '')
                        <div><div class="label">Pratinjau</div><div class="rounded-xl ring-1 ring-slate-200 bg-slate-50/60 px-3.5 py-2 isi-panduan !text-[13px] max-h-72 overflow-y-auto">{{ $pratinjau }}</div></div>
                    @endif
                </div>
            </div>
            <div class="flex gap-2 mt-4 pt-3 border-t border-slate-100"><button class="btn" wire:loading.attr="disabled"><x-ikon n="check" size="16" />Simpan</button></div>
        </x-form-panel>
    @endif

    <div class="tbl-wrap">
        <table class="tbl tbl-r">
            <thead><tr><th>Panduan</th><th>Peran</th><th>Dibaca</th><th>Status</th><th class="text-right"></th></tr></thead>
            <tbody>
            @forelse ($daftar as $p)
                <tr wire:key="p{{ $p->id }}">
                    <td class="td-utama max-w-[520px]">
                        <a href="{{ route('panduan.show', $p) }}" wire:navigate class="font-semibold text-slate-800 leading-snug hover:text-navy">{{ $p->judul }}</a>
                        <div class="text-[12px] text-slate-500 line-clamp-1">{{ \App\Models\Faq::isiAngka((string) $p->ringkasan) }}</div>
                        <div class="flex flex-wrap gap-1 mt-1">
                            @if ($p->tur)<span class="chip chip-info !py-0"><x-ikon n="pointer" size="11" />Tur</span>@endif
                            @if ($p->halaman)<span class="chip chip-neutral !py-0">Tombol ? · {{ count($p->halaman) }} halaman</span>@endif
                            @if ($p->gambar)<span class="chip chip-neutral !py-0">{{ count($p->gambar) }} gambar</span>@endif
                        </div>
                    </td>
                    <td data-label="Peran" class="text-[12.5px]">{{ $p->labelPeran() }}</td>
                    <td data-label="Dibaca" class="tabular-nums">{{ $p->dilihat }}×</td>
                    <td data-label="Status"><button wire:click="aktifkan({{ $p->id }})" class="chip {{ $p->aktif ? 'chip-ok' : 'chip-neutral' }}">{{ $p->aktif ? 'Aktif' : 'Nonaktif' }}</button></td>
                    <td class="text-right whitespace-nowrap">
                        <a href="{{ route('panduan.pdf', $p) }}" target="_blank" class="btn btn-ghost btn-icon" aria-label="PDF"><x-ikon n="download" size="15" /></a>
                        <button wire:click="ubah({{ $p->id }})" class="btn btn-ghost btn-icon" aria-label="Ubah"><x-ikon n="pencil" size="15" /></button>
                        <button wire:click="hapus({{ $p->id }})" wire:confirm="Hapus panduan ini beserta gambarnya?" class="btn btn-ghost btn-icon" aria-label="Hapus"><x-ikon n="trash" size="15" /></button>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5"><x-kosong ikon="help" judul="Belum ada panduan" pesan="Tulis langkah-langkah pemakaian untuk setiap peran." /></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
