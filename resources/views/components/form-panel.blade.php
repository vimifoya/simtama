{{-- Panel form yang muncul di atas daftar. --}}
@props(['judul', 'ikon' => 'pencil', 'tutup' => "\$set('form', false)"])
<form {{ $attributes->merge(['class' => 'form-card']) }}>
    <div class="flex items-center gap-2.5 mb-3">
        <span class="card-ikon !bg-gold-50 !text-gold-700 !ring-gold/30"><x-ikon :n="$ikon" size="16" /></span>
        <h2 class="card-title flex-1">{{ $judul }}</h2>
        <button type="button" wire:click="{{ $tutup }}" class="btn btn-ghost btn-icon" aria-label="Tutup"><x-ikon n="x" size="16" /></button>
    </div>
    {{ $slot }}
</form>
