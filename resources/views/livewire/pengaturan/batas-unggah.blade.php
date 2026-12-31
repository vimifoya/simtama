<form wire:submit="simpan" class="card">
    <div class="card-head">
        <span class="card-ikon"><x-ikon n="upload" size="16" /></span>
        <div><div class="card-title">Batas ukuran unggahan</div><div class="card-sub">Kosongkan untuk ikut batas umum {{ $umum }} MB. Syarat berkas ujian diatur di tiap syarat.</div></div>
    </div>
    <div class="divide-y divide-slate-100">
        @foreach ($jenis as $k => [$nama, $ket])
            <div class="flex items-center gap-3 py-1.5">
                <div class="min-w-0 flex-1">
                    <div class="text-[13px] font-semibold text-slate-800 truncate">{{ $nama }}</div>
                    <div class="text-[11.5px] text-slate-400 truncate">{{ $ket }}</div>
                </div>
                <div class="flex items-center gap-1.5 shrink-0">
                    <input wire:model="mb.{{ $k }}" type="number" min="1" max="500" class="field !w-20 !h-8 text-right" placeholder="{{ $umum }}" aria-label="Maks MB {{ $nama }}">
                    <span class="text-[12px] text-slate-500">MB</span>
                </div>
            </div>
            @error("mb.$k")<p class="err -mt-1 pb-1">{{ $message }}</p>@enderror
        @endforeach
    </div>
    <div class="flex items-center justify-end gap-2 mt-3 pt-3 border-t border-slate-100">
        @if ($tersimpan)<span class="text-[12px] text-emerald-600 flex items-center gap-1"><x-ikon n="check" size="14" />Tersimpan</span>@endif
        <button class="btn"><x-ikon n="check" size="16" />Simpan batas</button>
    </div>
</form>
