{{-- Langkah 2: akademik & Kompre --}}
<div class="grid gap-3 sm:grid-cols-2">
    <div><label class="label">SKS lulus</label><input type="number" min="0" max="200" wire:model="isi.sks_lulus" class="field">@error('isi.sks_lulus')<p class="err">{{ $message }}</p>@enderror</div>
    <div><label class="label">IPK</label><input type="number" step="0.01" min="0" max="4" wire:model="isi.ipk" class="field" placeholder="mis. 3.45">@error('isi.ipk')<p class="err">{{ $message }}</p>@enderror</div>
    <div class="sm:col-span-2">@include('livewire.transisi.berkas', ['kunci' => 'transkrip', 'label' => 'Transkrip nilai terbaru'])</div>
    <div class="sm:col-span-2">
        <span class="label">Ujian Komprehensif</span>
        <div class="grid grid-cols-2 gap-1.5">
            <label class="pilihan !rounded-lg"><input type="radio" wire:model.live="isi.kompre" value="belum" class="text-navy focus:ring-navy-600">Belum lulus</label>
            <label class="pilihan !rounded-lg"><input type="radio" wire:model.live="isi.kompre" value="lulus" class="text-navy focus:ring-navy-600">Sudah lulus</label>
        </div>
        @error('isi.kompre')<p class="err">{{ $message }}</p>@enderror
    </div>
    @if (($isi['kompre'] ?? null) === 'lulus')
        <div><label class="label">Tanggal lulus Kompre</label><input type="date" wire:model="isi.kompre_tgl" class="field" max="{{ today()->toDateString() }}">@error('isi.kompre_tgl')<p class="err">{{ $message }}</p>@enderror</div>
        <div><label class="label">Nilai akhir Kompre</label><input type="number" step="0.01" min="0" max="100" wire:model="isi.kompre_nilai" class="field">@error('isi.kompre_nilai')<p class="err">{{ $message }}</p>@enderror</div>
        <div class="sm:col-span-2">@include('livewire.transisi.berkas', ['kunci' => 'kompre_bukti', 'label' => 'Bukti lulus Kompre'])</div>
    @else
        <p class="sm:col-span-2 text-[12.5px] text-slate-500 flex gap-1.5"><x-ikon n="info" size="14" class="mt-0.5 shrink-0 text-navy-300" />Daftar Kompre saat periodenya dibuka. {{ \App\Support\SyaratAlur::kalimatKompre(['transisi', 'umum']) }}.</p>
    @endif
</div>
