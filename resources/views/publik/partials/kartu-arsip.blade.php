{{-- Kartu satu skripsi di arsip. $s = Skripsi lulus; $gelap = di beranda tema gelap. --}}
@php
    $pu = $s->pembimbingAktif->firstWhere('peran', 'pu')?->dosen;
    $pp = $s->pembimbingAktif->firstWhere('peran', 'pp')?->dosen;
    $abstrak = $s->abstrak ?: $s->ringkasan;
@endphp
@if ($gelap ?? false)
    <article class="rounded-2xl bg-white/[.03] ring-1 ring-inset ring-white/[.08] p-4 flex flex-col">
        <div class="flex flex-wrap gap-1.5">
            <span class="bd-chip bd-chip-info">{{ $s->kbk }}</span>
            <span class="bd-chip bg-white/5 text-slate-300 ring-white/10">{{ $s->tgl_lulus?->format('Y') }}</span>
            @if ($s->jalur === \App\Enums\Jalur::Publikasi)<span class="bd-chip bd-chip-ok">Publikasi</span>@endif
        </div>
        <h3 class="text-[14px] font-bold text-white mt-2 leading-snug line-clamp-3">{{ $s->judul }}</h3>
        <p class="text-[12.5px] text-slate-400 mt-1">{{ $s->mahasiswa?->nama }}</p>
        <p class="text-[12px] text-slate-500 mt-auto pt-2">{{ collect([$pu?->nama_lengkap, $pp?->nama_lengkap])->filter()->join(' · ') }}</p>
    </article>
@else
    <article class="card !p-4">
        <div class="flex flex-wrap gap-1.5 items-center">
            <span class="chip chip-info">{{ $s->kbk }}</span>
            <span class="chip chip-neutral">Lulus {{ $s->tgl_lulus?->translatedFormat('F Y') }}</span>
            @if ($s->jalur === \App\Enums\Jalur::Publikasi)<span class="chip chip-ok">Jalur publikasi</span>@endif
        </div>
        <h3 class="text-[15px] font-bold text-navy mt-2 leading-snug">{{ $s->judul }}</h3>
        <p class="text-[13px] text-slate-600 mt-0.5 font-semibold">{{ $s->mahasiswa?->nama }}</p>
        <dl class="mt-2 grid gap-x-4 gap-y-0.5 sm:grid-cols-2 text-[12.5px]">
            @if ($pu)<div><dt class="inline text-slate-400">PU</dt> <dd class="inline text-slate-700">{{ $pu->nama_lengkap }}</dd></div>@endif
            @if ($pp)<div><dt class="inline text-slate-400">PP</dt> <dd class="inline text-slate-700">{{ $pp->nama_lengkap }}</dd></div>@endif
        </dl>
        @if ($abstrak)
            <details class="mt-2 group">
                <summary class="text-[12.5px] font-semibold text-navy-600 list-none inline-flex items-center gap-1">Abstrak <x-ikon n="chevron-down" size="14" class="group-open:rotate-180 transition-transform" /></summary>
                <p class="mt-1.5 text-[13px] leading-relaxed text-slate-600 whitespace-pre-line">{{ $abstrak }}</p>
            </details>
        @endif
    </article>
@endif
