{{-- Dropdown dosen. Butuh: $model, $label, $dosen --}}
<div>
    <label class="label">{{ $label }}</label>
    <select wire:model="{{ $model }}" class="field">
        <option value="">Pilih dosen…</option>
        @foreach ($dosen as $d)<option value="{{ $d->id }}">{{ $d->nama_lengkap }}{{ $d->homebase ? '' : ' (luar prodi)' }}</option>@endforeach
    </select>
    @error($model)<p class="err">{{ $message }}</p>@enderror
</div>
