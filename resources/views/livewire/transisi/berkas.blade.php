{{-- Unggahan satu berkas riwayat transisi. Butuh: $kunci, $label, $berkasAda, $unggah, $maksMb --}}
@php($ada = $berkasAda[$kunci] ?? null)
<div>
    <span class="label">{{ $label }}</span>
    <label class="flex items-center gap-3 rounded-xl border-2 border-dashed border-slate-300 bg-slate-50 px-3 py-2.5 cursor-pointer hover:border-navy-300 hover:bg-navy-50/40">
        <span class="w-8 h-8 rounded-lg bg-white ring-1 ring-slate-200 text-navy-300 flex items-center justify-center shrink-0"><x-ikon n="upload" size="16" /></span>
        <span class="min-w-0">
            <span class="block text-[13px] font-semibold text-navy truncate">{{ isset($unggah[$kunci]) && is_object($unggah[$kunci]) ? $unggah[$kunci]->getClientOriginalName() : ($ada ? 'Ganti berkas' : 'Pilih PDF / foto') }}</span>
            <span class="block text-[11.5px] text-slate-400">maks {{ $maksMb }} MB</span>
        </span>
        <input type="file" wire:model="unggah.{{ $kunci }}" accept="application/pdf,image/jpeg,image/png" class="sr-only">
    </label>
    @if ($ada)<a href="{{ route('berkas.show', $ada) }}" target="_blank" class="link text-[12px] inline-flex items-center gap-1 mt-1"><x-ikon n="file" size="13" />{{ \Illuminate\Support\Str::limit($ada->nama_asli, 40) }}</a>@endif
    <div wire:loading wire:target="unggah.{{ $kunci }}" class="muted mt-1 text-[12px]">Mengunggah…</div>
    @error('unggah.'.$kunci)<p class="err">{{ $message }}</p>@enderror
</div>
