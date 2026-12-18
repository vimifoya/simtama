<div class="max-w-xl flex flex-col gap-3">
    <x-kartu-dosen :dosen="$d" :peran="$peran" :tautan="$tautan" />
    @if ($email || $wa)
        <div class="card !py-2.5 text-[13px] text-slate-600 flex flex-wrap gap-x-4 gap-y-1">
            @if ($email && $d->kontak_email)<span class="inline-flex items-center gap-1.5"><x-ikon n="mail" size="14" class="text-slate-400" />{{ $email }}</span>@endif
            @if ($wa)<span class="inline-flex items-center gap-1.5"><x-ikon n="phone" size="14" class="text-slate-400" />{{ $wa }}</span>@endif
        </div>
    @endif
    @if ($bolehKelola)<a href="{{ auth()->user()->dosen?->id === $d->id ? route('dosen.jadwal') : route('master.dosen.jadwal', $d) }}" wire:navigate class="btn btn-ghost btn-sm self-start"><x-ikon n="pencil" size="14" />Ubah jadwal & kontak</a>@endif
</div>
