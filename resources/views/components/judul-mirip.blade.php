@props(['mirip', 'nama' => false])
{{-- Judul lain yang mirip. $nama: tampilkan nama mahasiswa (untuk Koordinator Skripsi). --}}
@if ($mirip->isNotEmpty())
    <div class="mt-2 rounded-lg bg-amber-50 ring-1 ring-inset ring-amber-200 px-3 py-2">
        <div class="flex items-center gap-1.5 text-[12.5px] font-bold text-amber-900"><x-ikon n="alert" size="14" />Judul yang mirip
            @if ($mirip->contains('merah', true))<span class="chip chip-bad">Sangat mirip</span>@endif</div>
        <ul class="mt-1.5 space-y-1.5">
            @foreach ($mirip as $r)
                <li class="flex gap-2 items-start text-[12.5px]">
                    <span @class(['chip shrink-0 tabular-nums', 'chip-bad' => $r['merah'], 'chip-warn' => ! $r['merah']])>{{ $r['skor'] }}%</span>
                    <span class="min-w-0">
                        <span class="text-slate-800 font-semibold leading-snug">{{ $r['judul'] }}</span>
                        <span class="block text-slate-500">{{ $r['status'] }}{{ $r['tahun'] ? ' · '.$r['tahun'] : '' }}@if ($nama && $r['nama']) · {{ $r['nama'] }}@endif</span>
                    </span>
                </li>
            @endforeach
        </ul>
    </div>
@endif
