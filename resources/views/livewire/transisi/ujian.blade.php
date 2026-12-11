{{-- Isian satu ujian lama. Butuh: $j (sempro|semhas), $judul, $dosen, $wajibSelesai --}}
<div class="sm:col-span-2 rounded-xl ring-1 ring-slate-200 p-3">
    <div class="card-title mb-2">{{ $judul }}</div>
    <div class="grid gap-3 sm:grid-cols-2">
        <div><label class="label">Tanggal pelaksanaan</label><input type="date" wire:model="isi.{{ $j }}.tgl" class="field" max="{{ today()->toDateString() }}">@error("isi.$j.tgl")<p class="err">{{ $message }}</p>@enderror</div>
        <div><label class="label">Nilai</label><input type="number" step="0.01" min="0" max="100" wire:model="isi.{{ $j }}.nilai" class="field">@error("isi.$j.nilai")<p class="err">{{ $message }}</p>@enderror</div>
        @include('livewire.transisi.pilih-dosen', ['model' => "isi.$j.ketua_id", 'label' => 'Ketua penguji'])
        @include('livewire.transisi.pilih-dosen', ['model' => "isi.$j.anggota_id", 'label' => 'Anggota penguji'])
        <div>
            <label class="label">Hasil</label>
            <select wire:model="isi.{{ $j }}.hasil" class="field"><option value="minor">Revisi minor</option><option value="major">Revisi major</option></select>
            @error("isi.$j.hasil")<p class="err">{{ $message }}</p>@enderror
        </div>
        <div>
            <label class="label">Revisi</label>
            <select wire:model.live="isi.{{ $j }}.revisi" class="field">
                <option value="selesai">Sudah disetujui PU & PP</option>
                @unless ($wajibSelesai)<option value="belum">Belum selesai</option>@endunless
            </select>
            @error("isi.$j.revisi")<p class="err">{{ $message }}</p>@enderror
        </div>
        <div class="sm:col-span-2">@include('livewire.transisi.berkas', ['kunci' => $j.'_ba', 'label' => 'Scan berita acara '.($j === 'sempro' ? 'Sempro' : 'Semhas')])</div>
    </div>
</div>
