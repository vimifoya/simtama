{{-- Kartu beban bimbingan dosen (semua peran). $data dari BebanBimbingan::ringkasan(). --}}
@props(['data', 'klik' => false, 'tampil' => 8])
<section {{ $attributes->merge(['class' => 'card']) }} x-data="{ semua: false }">
    <div class="card-head !mb-2.5">
        <span class="card-ikon"><x-ikon n="gauge" size="16" /></span>
        <div class="min-w-0"><div class="card-title">Beban bimbingan dosen</div><div class="card-sub">{{ $data['keterangan'] }}@if ($data['homebase']->concat($data['luar'])->contains(fn ($d) => $d['review_pu'] || $d['review_pp'])) · <span class="text-amber-600">+n</span> = sedang mereview judul @endif</div></div>
    </div>
    <div class="grid grid-cols-3 gap-1.5 mb-3">
        @foreach ([['Mhs aktif', $data['aktif'], 'text-navy'], ['Kuota PU · PP', $data['kuota_pu'].' · '.$data['kuota_pp'], 'text-navy'], ['Dosen penuh', $data['penuh'], $data['penuh'] ? 'text-rose-600' : 'text-emerald-600']] as [$l, $v, $w])
            <div class="rounded-lg bg-slate-50 ring-1 ring-inset ring-slate-100 px-2 py-1.5 text-center">
                <div class="text-[18px] font-extrabold leading-none tabular-nums {{ $w }}">{{ $v }}</div>
                <div class="text-[10.5px] text-slate-500 font-semibold mt-0.5">{{ $l }}</div>
            </div>
        @endforeach
    </div>

    @if ($data['homebase']->isEmpty())
        <x-kosong ikon="users" judul="Belum ada dosen yang dibatasi kuota" class="!py-4" />
    @else
        <ul class="space-y-2">
            @foreach ($data['homebase'] as $i => $d)
                @php $warna = $d['isi'] >= 100 ? 'bg-rose-500' : ($d['isi'] >= 70 ? 'bg-amber-400' : 'bg-emerald-500'); @endphp
                <li @if ($i >= $tampil) x-show="semua" x-cloak @endif wire:key="bb{{ $d['id'] }}">
                    @if ($klik)<button type="button" wire:click="$set('dosen', {{ $d['id'] }})" class="w-full text-left group rounded-md -mx-1 px-1 py-0.5 hover:bg-navy-50/60">@endif
                    <div class="flex items-baseline gap-2">
                        <span class="flex-1 min-w-0 truncate text-[13px] font-semibold text-slate-800 {{ $klik ? 'group-hover:text-navy-600' : '' }}">{{ $d['nama'] }}</span>
                        <span class="text-[12px] font-bold tabular-nums whitespace-nowrap">
                            <span class="{{ $d['penuh_pu'] ? 'text-rose-600' : 'text-navy' }}">PU {{ $d['pu'] }}@if ($d['review_pu'])<span class="text-amber-600" title="Sedang mereview judul">+{{ $d['review_pu'] }}</span>@endif<span class="text-slate-400 font-medium">{{ $d['kuota_pu'] !== null ? '/'.$d['kuota_pu'] : '' }}</span></span>
                            <span class="text-slate-300 font-normal">·</span>
                            <span class="{{ $d['penuh_pp'] ? 'text-rose-600' : 'text-navy' }}">PP {{ $d['pp'] }}@if ($d['review_pp'])<span class="text-amber-600" title="Sedang mereview judul">+{{ $d['review_pp'] }}</span>@endif<span class="text-slate-400 font-medium">{{ $d['kuota_pp'] !== null ? '/'.$d['kuota_pp'] : '' }}</span></span>
                        </span>
                    </div>
                    <div class="mt-1 h-1.5 rounded-full bg-slate-100 overflow-hidden" role="meter" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $d['isi'] }}" aria-label="Beban {{ $d['nama'] }}">
                        <div class="h-full rounded-full {{ $warna }} transition-[width] duration-500" style="width: {{ max($d['isi'], $d['total'] ? 4 : 0) }}%"></div>
                    </div>
                    @if ($klik)</button>@endif
                </li>
            @endforeach
        </ul>
        @if ($data['homebase']->count() > $tampil)
            <button type="button" @click="semua = !semua" class="mt-2 text-[12.5px] font-semibold text-navy-600 hover:underline flex items-center gap-1">
                <span x-text="semua ? 'Ringkas' : 'Lihat semua {{ $data['homebase']->count() }} dosen'"></span><x-ikon n="chevron-down" size="14" ::class="semua && 'rotate-180'" />
            </button>
        @endif
    @endif

    @if ($data['luar']->isNotEmpty())
        <div class="mt-3 pt-2.5 border-t border-slate-100">
            <div class="eyebrow mb-1.5">Tanpa batas kuota</div>
            <div class="flex flex-wrap gap-1">
                @foreach ($data['luar'] as $d)<span class="chip chip-neutral" title="{{ $d['instansi'] }}">{{ $d['nama'] }} · {{ $d['total'] }}</span>@endforeach
            </div>
        </div>
    @endif
    <p class="mt-3 text-[11px] text-slate-400 leading-snug flex gap-1"><x-ikon n="info" size="12" class="mt-px" />Mahasiswa aktif = sudah mengajukan judul dan belum lulus. Dosen yang kuota PU atau PP-nya penuh tidak bisa dipilih untuk peran itu.</p>
</section>
