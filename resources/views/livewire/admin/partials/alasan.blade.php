<div class="{{ $kolom ?? 'sm:col-span-3' }} flex flex-wrap gap-2 items-start">
    <div class="flex-1 min-w-[220px]"><label class="label">Alasan koreksi (wajib, tercatat di log)</label><input wire:model="alasan" class="field" placeholder="mis. Salah input tahap oleh staf, dikonfirmasi Koord. Skripsi">@error('alasan')<p class="err">{{ $message }}</p>@enderror</div>
    <div class="flex gap-2 sm:pt-[22px]">
        <button type="button" wire:click="tutup" class="btn btn-ghost">Batal</button>
        <button class="btn btn-gold"><x-ikon n="check" size="15" />Simpan koreksi</button>
    </div>
</div>
