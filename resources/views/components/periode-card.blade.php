@props(['periode'])
@php($fmt = fn ($p) => $p ? $p['mulai']->translatedFormat('j M').' – '.$p['selesai']->translatedFormat('j M Y') : '-')
<div {{ $attributes->merge(['class' => 'bg-white text-gray-900 rounded-xl px-4 py-3.5 border-t-4 border-gold']) }}>
    <div class="flex justify-between items-center gap-2 mb-2">
        <strong class="text-[15px] text-navy">Periode {{ $periode['hari_ini']->translatedFormat('F Y') }}</strong>
        <span class="muted">Hari ini: {{ $periode['hari_ini']->translatedFormat('D, j M') }}</span>
    </div>
    <div class="flex justify-between gap-2 py-2 border-b border-[#F0F1F3] flex-wrap">
        <div><div class="font-bold text-sm">Sempro, Semhas, Sidang</div><div class="muted">Pendaftaran {{ $fmt($periode['ujian']) }} (awal bulan)</div></div>
        @if ($periode['ujian'])<span class="chip {{ $periode['ujian']['kelas'] }} self-center">{{ $periode['ujian']['status'] }}</span>@endif
    </div>
    <div class="flex justify-between gap-2 py-2 flex-wrap">
        <div><div class="font-bold text-sm">Ujian Komprehensif</div><div class="muted">Pendaftaran {{ $fmt($periode['kompre']) }} (akhir bulan)</div></div>
        @if ($periode['kompre'])<span class="chip {{ $periode['kompre']['kelas'] }} self-center">{{ $periode['kompre']['status'] }}</span>@endif
    </div>
    <p class="muted !text-xs mt-1">Periode berikutnya: Sempro, Semhas, Sidang {{ $fmt($periode['ujian_berikutnya']) }}. Dihitung dari hari kerja staf.</p>
</div>
