{{-- Langkah 3: skripsi & pembimbing --}}
<div class="grid gap-3 sm:grid-cols-2">
    <div class="sm:col-span-2"><label class="label">Judul skripsi</label><textarea wire:model="isi.judul" rows="2" class="field"></textarea>@error('isi.judul')<p class="err">{{ $message }}</p>@enderror</div>
    <div class="sm:col-span-2">
        <span class="label">KBK</span>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-1.5">
            @foreach (pengaturan('kbk.daftar') as $k)<label class="pilihan !rounded-lg"><input type="radio" wire:model="isi.kbk" value="{{ $k }}" class="text-navy focus:ring-navy-600">{{ $k }}</label>@endforeach
        </div>
        @error('isi.kbk')<p class="err">{{ $message }}</p>@enderror
    </div>
    <div>
        <span class="label">Jalur</span>
        <div class="grid grid-cols-2 gap-1.5">
            <label class="pilihan !rounded-lg"><input type="radio" wire:model.live="isi.jalur" value="reguler" class="text-navy focus:ring-navy-600">Reguler</label>
            <label class="pilihan !rounded-lg"><input type="radio" wire:model.live="isi.jalur" value="publikasi" class="text-navy focus:ring-navy-600">Publikasi</label>
        </div>
        @error('isi.jalur')<p class="err">{{ $message }}</p>@enderror
    </div>
    <div><label class="label">Tanggal mulai skripsi</label><input type="date" wire:model="isi.tgl_mulai" class="field" max="{{ today()->toDateString() }}">@error('isi.tgl_mulai')<p class="err">{{ $message }}</p>@enderror</div>
    @include('livewire.transisi.pilih-dosen', ['model' => 'isi.pu_id', 'label' => 'Pembimbing Utama (PU)'])
    @include('livewire.transisi.pilih-dosen', ['model' => 'isi.pp_id', 'label' => 'Pembimbing Pendamping (PP)'])
    <div class="sm:col-span-2">@include('livewire.transisi.berkas', ['kunci' => 'sk', 'label' => 'SK pembimbing / persetujuan judul'])</div>
</div>
