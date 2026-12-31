{{-- Isi permohonan perubahan judul / pindah jalur (lama → baru + alasan). --}}
@props(['p'])
@php $d = $p->data ?? []; @endphp
<div {{ $attributes->merge(['class' => 'rounded-lg bg-slate-50 ring-1 ring-inset ring-slate-200 px-3 py-2.5 text-[12.5px] space-y-1.5']) }}>
    @if ($p->jenis === 'ganti_judul')
        <div><span class="eyebrow">Judul lama</span><div class="text-slate-500 line-through decoration-slate-300 leading-snug">{{ $d['judul_lama'] ?? '' }}</div></div>
        <div><span class="eyebrow !text-emerald-700">Judul baru</span><div class="font-semibold text-navy leading-snug">{{ $d['judul_baru'] ?? '' }}</div></div>
        @if (! empty($d['ringkasan']))<p class="text-slate-600 line-clamp-3">{{ $d['ringkasan'] }}</p>@endif
        <div class="flex items-center gap-1.5"><x-ikon n="book" size="13" class="text-navy-300" /><span class="text-slate-600">Log bimbingan: <strong class="text-slate-800">{{ ($d['log'] ?? 'baru') === 'lama' ? 'ikuti log lama' : 'mulai baru dari nol' }}</strong></span></div>
    @else
        <div class="flex flex-wrap items-center gap-1.5">
            <span class="chip chip-neutral">{{ \App\Enums\Jalur::from($d['jalur_lama'])->label() }}</span>
            <x-ikon n="arrow-right" size="14" class="text-slate-400" />
            <span class="chip chip-navy">{{ \App\Enums\Jalur::from($d['jalur_baru'])->label() }}</span>
            <span class="text-[11.5px] text-slate-400">saat tahap {{ strtolower(\App\Enums\TahapSkripsi::from($d['tahap'])->label()) }}</span>
        </div>
    @endif
    @if ($p->catatan)<div class="text-slate-600"><strong class="text-slate-700">Alasan:</strong> {{ $p->catatan }}</div>@endif
</div>
