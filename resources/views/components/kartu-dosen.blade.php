{{-- Kartu jadwal & kontak dosen (mahasiswa bimbingan, staf, dosen). --}}
@props(['dosen', 'peran' => [], 'tautan' => []])
<section {{ $attributes->merge(['class' => 'card']) }}>
    <div class="flex items-start gap-3">
        <x-avatar :user="$dosen->user" :nama="$dosen->nama" :size="12" warna="bg-navy-50 text-navy" perbesar />
        <div class="min-w-0 flex-1">
            <div class="font-bold text-navy leading-tight">{{ $dosen->nama_lengkap }}</div>
            <div class="flex flex-wrap gap-1 mt-1">
                @foreach ($peran as $p)<span @class(['chip', 'chip-navy' => in_array($p, ['PU', 'PP'], true), 'chip-neutral' => ! in_array($p, ['PU', 'PP'], true)])>{{ ['PU' => 'Pembimbing Utama', 'PP' => 'Pembimbing Pendamping', 'PA' => 'Dosen PA', 'KS' => 'Koordinator Skripsi', 'KP' => 'Koordinator Prodi'][$p] ?? $p }}</span>@endforeach
                @if ($dosen->kbk)<span class="chip chip-info">{{ $dosen->kbk }}</span>@endif
            </div>
        </div>
    </div>

    @if ($dosen->sedangCuti())
        <div class="mt-3 rounded-lg bg-amber-50 ring-1 ring-inset ring-amber-200 px-3 py-2 text-[12.5px] text-amber-900 flex gap-2"><x-ikon n="clock" size="15" class="mt-0.5" /><span>Tidak tersedia sampai <strong>{{ $dosen->cuti_sampai->translatedFormat('j M Y') }}</strong>@if ($dosen->cuti_ket) · {{ $dosen->cuti_ket }}@endif</span></div>
    @elseif ($dosen->cuti_dari && $dosen->cuti_dari->gt(today()))
        <p class="mt-3 text-[12px] text-amber-700">Tidak tersedia {{ $dosen->cuti_dari->translatedFormat('j M') }}–{{ $dosen->cuti_sampai->translatedFormat('j M Y') }}@if ($dosen->cuti_ket) · {{ $dosen->cuti_ket }}@endif</p>
    @endif

    <div class="mt-3">
        <div class="eyebrow mb-1">Jadwal bimbingan</div>
        @forelse ($dosen->jadwalBimbingan as $j)
            <div class="flex items-center gap-3 py-1 text-[13px]">
                <span class="w-14 shrink-0 font-semibold text-slate-700">{{ $j->hariLabel() }}</span>
                <span class="tabular-nums text-slate-700 shrink-0">{{ $j->jam() }}</span>
                <span class="min-w-0 truncate text-[12.5px] text-slate-500">{{ $j->tempat }}@if ($j->catatan) · {{ $j->catatan }}@endif</span>
            </div>
        @empty
            <p class="text-[12.5px] text-slate-400">Belum diisi. Hubungi dosen untuk membuat janji.</p>
        @endforelse
    </div>

    @if ($tautan || $dosen->kontak_jam || $dosen->kontak_catatan)
        <div class="mt-3 pt-3 border-t border-slate-100">
            @if ($dosen->kontak_jam || $dosen->kontak_catatan)<p class="text-[12px] text-slate-500 mb-2">{{ collect([$dosen->kontak_jam, $dosen->kontak_catatan])->filter()->join(' · ') }}</p>@endif
            <div class="flex flex-wrap gap-2">
                @isset($tautan['wa'])<a href="{{ $tautan['wa'] }}" target="_blank" rel="noopener" class="btn btn-sm !bg-emerald-600 hover:!bg-emerald-700"><x-ikon n="phone" size="14" />WhatsApp</a>@endisset
                @isset($tautan['email'])<a href="{{ $tautan['email'] }}" class="btn btn-ghost btn-sm"><x-ikon n="mail" size="14" />Email</a>@endisset
            </div>
        </div>
    @endif
</section>
