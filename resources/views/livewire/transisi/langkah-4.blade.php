{{-- Langkah 4: tahap terakhir --}}
@php($tahap = $isi['tahap'] ?? null)
<div class="grid gap-3 sm:grid-cols-2">
    <div class="sm:col-span-2">
        <span class="label">Tahap terakhir yang sudah dilalui</span>
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-1.5">
            @foreach ($tahapPilihan as $k => $l)<label class="pilihan !rounded-lg"><input type="radio" wire:model.live="isi.tahap" value="{{ $k }}" class="text-navy focus:ring-navy-600">{{ $l }}</label>@endforeach
        </div>
        @error('isi.tahap')<p class="err">{{ $message }}</p>@enderror
    </div>
    @if ($tahap === 'proposal')
        <div><label class="label">Jumlah bimbingan bertanda tangan</label><input type="number" min="0" max="50" wire:model.live.blur="isi.jumlah_bimbingan" class="field">@error('isi.jumlah_bimbingan')<p class="err">{{ $message }}</p>@enderror</div>
        <div>@include('livewire.transisi.berkas', ['kunci' => 'kartu', 'label' => 'Scan kartu bimbingan'])</div>
    @endif
    @if (in_array($tahap, ['sempro', 'semhas'], true))
        @include('livewire.transisi.ujian', ['j' => 'sempro', 'judul' => 'Seminar Proposal', 'wajibSelesai' => $tahap === 'semhas'])
    @endif
    @if ($tahap === 'semhas')
        @include('livewire.transisi.ujian', ['j' => 'semhas', 'judul' => 'Seminar Hasil', 'wajibSelesai' => false])
    @endif
    @if (($isi['jalur'] ?? null) === 'publikasi' && $tahap === 'sempro')
        @php($sa = $isi['artikel']['status'] ?? 'belum')
        <div class="sm:col-span-2 rounded-xl ring-1 ring-slate-200 p-3">
            <div class="card-title mb-2">Artikel publikasi</div>
            <div class="grid gap-3 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label class="label">Status artikel</label>
                    <select wire:model.live="isi.artikel.status" class="field">@foreach (\App\Services\LayananTransisi::STATUS_ARTIKEL as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select>
                    @error('isi.artikel.status')<p class="err">{{ $message }}</p>@enderror
                </div>
                @if ($sa !== 'belum')
                    <div class="sm:col-span-2"><label class="label">Judul artikel</label><input wire:model="isi.artikel.judul" class="field">@error('isi.artikel.judul')<p class="err">{{ $message }}</p>@enderror</div>
                    <div><label class="label">Nama jurnal / prosiding</label><input wire:model="isi.artikel.venue" class="field">@error('isi.artikel.venue')<p class="err">{{ $message }}</p>@enderror</div>
                    <div><label class="label">Jenis</label><select wire:model="isi.artikel.jenis" class="field">@foreach (\App\Models\Artikel::JENIS as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select>@error('isi.artikel.jenis')<p class="err">{{ $message }}</p>@enderror</div>
                    <div><label class="label">Peringkat</label><select wire:model="isi.artikel.peringkat" class="field"><option value="">Pilih…</option>@foreach (config('simtama.peringkat_publikasi') as $k => [$l])<option value="{{ $k }}">{{ $l }}</option>@endforeach</select>@error('isi.artikel.peringkat')<p class="err">{{ $message }}</p>@enderror</div>
                    <div><label class="label">Tanggal submit</label><input type="date" wire:model="isi.artikel.tgl_submit" class="field" max="{{ today()->toDateString() }}">@error('isi.artikel.tgl_submit')<p class="err">{{ $message }}</p>@enderror</div>
                @endif
                @if (in_array($sa, ['diterima', 'terbit'], true))
                    <div><label class="label">Tanggal diterima</label><input type="date" wire:model="isi.artikel.tgl_diterima" class="field" max="{{ today()->toDateString() }}">@error('isi.artikel.tgl_diterima')<p class="err">{{ $message }}</p>@enderror</div>
                    <div>@include('livewire.transisi.berkas', ['kunci' => 'loa', 'label' => 'Letter of Acceptance (LoA)'])</div>
                @endif
            </div>
        </div>
    @endif
</div>
