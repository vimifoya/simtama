@props(['id' => 'password', 'name' => null, 'ikon' => false])
{{-- Kolom kata sandi dengan tombol mata (tampil/sembunyikan). JS polos agar jalan juga di halaman tamu tanpa Alpine. --}}
<div class="relative {{ $ikon ? 'field-cari' : '' }}">
    @if ($ikon)<x-ikon n="lock" size="16" />@endif
    <input id="{{ $id }}" name="{{ $name ?? $id }}" type="password" {{ $attributes->merge(['class' => 'field !pr-10']) }}>
    <button type="button" class="absolute right-1 top-1/2 -translate-y-1/2 w-8 h-8 rounded-md flex items-center justify-center text-slate-400 hover:text-slate-600 sandi-mata"
            aria-label="Tampilkan kata sandi" aria-pressed="false"
            onclick="const i=document.getElementById('{{ $id }}'),t=i.type==='password';i.type=t?'text':'password';this.setAttribute('aria-pressed',t);this.setAttribute('aria-label',t?'Sembunyikan kata sandi':'Tampilkan kata sandi');this.querySelector('[data-buka]').classList.toggle('hidden',t);this.querySelector('[data-tutup]').classList.toggle('hidden',!t);i.focus()">
        <span data-buka><x-ikon n="eye" size="16" /></span>
        <span data-tutup class="hidden"><x-ikon n="eye-off" size="16" /></span>
    </button>
</div>
