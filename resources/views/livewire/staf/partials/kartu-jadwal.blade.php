{{-- Kartu ujian di papan jadwal: $ada (['u' => Ujian, 'draf' => bool]), $r (ruang), $tampilRuang, $singkat, $hp --}}
@php $u = $ada['u']; $nama = $u->skripsi->mahasiswa->nama; @endphp
@if ($ada['draf'])
    <button type="button" wire:click="lepas({{ $u->id }})" title="Draf · klik untuk melepas" @class(['rounded-md px-1.5 py-1 text-left ring-1 ring-dashed ring-amber-400 bg-amber-50 text-amber-900 truncate', 'flex-1 px-2 py-1.5' => $hp ?? false])>
        <span class="font-semibold">{{ ($hp ?? false) ? $nama : \Illuminate\Support\Str::limit($nama, 16) }}</span> <span class="opacity-70">{{ $u->jenis->singkat() }}</span>
        <span @class(['text-[10.5px] opacity-70', 'block' => ! ($hp ?? false)])>{{ $tampilRuang ? $singkat($r).' · ' : '' }}draf</span>
    </button>
@else
    <button type="button" wire:click="bukaUbah({{ $u->id }})" title="Terbit · klik untuk mengubah" @class(['rounded-md px-1.5 py-1 text-left bg-navy text-white truncate', 'flex-1 px-2 py-1.5' => $hp ?? false])>
        <span class="font-semibold">{{ ($hp ?? false) ? $nama : \Illuminate\Support\Str::limit($nama, 16) }}</span> <span class="text-gold">{{ $u->jenis->singkat() }}</span>
        @if ($tampilRuang || $u->diubah_at)<span @class(['text-[10.5px] opacity-70', 'block' => ! ($hp ?? false)])>{{ $tampilRuang ? $singkat($r) : '' }}{{ $tampilRuang && $u->diubah_at ? ' · ' : '' }}{{ $u->diubah_at ? 'diubah' : '' }}</span>@endif
    </button>
@endif
