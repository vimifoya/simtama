@props(['saran', 'prop', 'pilih' => null])
{{-- Saran dosen yang cocok. Klik "Pakai" mengisi pilihan $prop lewat metode Livewire pakaiSaran. --}}
@if ($saran->isNotEmpty())
    <div class="mt-1.5 rounded-lg bg-navy-50/60 ring-1 ring-inset ring-navy-100 px-2.5 py-2">
        <div class="flex items-center gap-1.5 text-[11.5px] font-bold text-navy"><x-ikon n="sparkles" size="13" />Saran yang cocok</div>
        <ul class="mt-1 space-y-1">
            @foreach ($saran as $r)
                <li class="flex items-center gap-2 text-[12.5px]" wire:key="sr{{ $prop }}{{ $r['dosen']->id }}">
                    <span class="chip chip-navy shrink-0 tabular-nums">{{ $r['skor'] }}%</span>
                    <span class="min-w-0 flex-1 leading-tight"><span class="font-semibold text-slate-800">{{ $r['dosen']->nama_lengkap }}</span>@if ($r['alasan'])<span class="block text-[11.5px] text-slate-500">{{ implode(' · ', $r['alasan']) }}</span>@endif</span>
                    @if ((int) $pilih === $r['dosen']->id)
                        <span class="text-[11.5px] font-semibold text-emerald-700 inline-flex items-center gap-1 shrink-0"><x-ikon n="check" size="13" />Dipilih</span>
                    @else
                        <button type="button" wire:click="pakaiSaran('{{ $prop }}', {{ $r['dosen']->id }})" class="btn btn-ghost btn-sm !h-7 shrink-0">Pakai</button>
                    @endif
                </li>
            @endforeach
        </ul>
    </div>
@endif
