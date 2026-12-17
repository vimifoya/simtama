<div class="flex flex-col gap-3">
    @if ($atasNama)
        <div class="rounded-lg bg-amber-50 ring-1 ring-inset ring-amber-200 px-3 py-2 text-[13px] text-amber-900 flex items-center gap-2"><x-ikon n="user-check" size="15" />Mengisi atas nama <strong>{{ $d->nama }}</strong></div>
    @endif

    @if ($p)
        <section @class(['card flex flex-wrap items-center gap-3', '!bg-emerald-50 ring-1 ring-emerald-200' => $sudah])>
            <span class="card-ikon"><x-ikon n="calendar" size="16" /></span>
            <div class="min-w-[12rem] flex-1">
                <div class="card-title">Seminar {{ $p->label() }} · {{ $masa }}</div>
                <div class="card-sub">@if ($sudah)Kesediaan sudah dikonfirmasi. Perubahan setelah ini tetap tersimpan dan staf diberi tahu.@elseif ($terlibat)Tandai slot yang tidak bisa, lalu tekan tombol konfirmasi.@else Anda belum tercatat sebagai pembimbing/penguji di periode ini, tetapi tetap bisa mengisi.@endif</div>
            </div>
            @unless ($sudah)<button wire:click="konfirmasi" class="btn btn-gold w-full sm:w-auto"><x-ikon n="check" size="15" />Kesediaan saya sudah sesuai</button>@endunless
        </section>
    @endif

    <section class="card !p-3">
        <div class="flex flex-wrap items-center gap-2 mb-2">
            <button wire:click="geser(-1)" class="btn btn-ghost btn-icon" aria-label="Minggu sebelumnya"><x-ikon n="chevron-down" size="16" class="rotate-90" /></button>
            <span class="font-semibold text-navy text-[13.5px]">{{ $hari->first()?->translatedFormat('j M') }} – {{ $hari->last()?->translatedFormat('j M Y') }}</span>
            <button wire:click="geser(1)" class="btn btn-ghost btn-icon" aria-label="Minggu berikutnya"><x-ikon n="chevron-right" size="16" /></button>
            <input wire:model.blur="catatan" class="field !h-8 sm:!w-64 ml-auto" placeholder="Catatan untuk tanda berikutnya (opsional)">
            <p class="w-full text-[12px] text-slate-500">Ketuk slot untuk menandai <strong>tidak bisa</strong>, ketuk lagi untuk membatalkan. Slot yang tidak ditandai dianggap bersedia.</p>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full table-fixed border-separate border-spacing-1 text-[12.5px]">
                <thead>
                    <tr><th class="w-10 sm:w-14"></th>
                        @foreach ($hari as $h)
                            @php $s = $sel[$h->toDateString()]; $tutup = $s['libur'] || $s['lewat']; @endphp
                            <th class="pb-1">
                                <div @class(['font-semibold', 'text-navy' => in_array($h->toDateString(), $hariMasa, true), 'text-slate-600' => ! in_array($h->toDateString(), $hariMasa, true)])>{{ $h->translatedFormat('D') }}<span class="block sm:inline font-normal sm:font-semibold text-[11px] sm:text-[12.5px]"> {{ $h->translatedFormat('j M') }}</span></div>
                                @if ($s['libur'])<span class="text-[11px] text-slate-400 font-normal">Libur</span>
                                @elseif (! $tutup && ! $s['rutinSehari'])
                                    <button wire:click="alihkan('{{ $h->toDateString() }}', null)" @class(['mt-0.5 text-[11px] rounded-full px-2 py-0.5 font-semibold', 'bg-rose-600 text-white' => $s['sehari'], 'bg-slate-100 text-slate-500 hover:bg-rose-50' => ! $s['sehari']])>Sehari<span class="hidden sm:inline">{{ $s['sehari'] ? ' tidak bisa' : ' penuh' }}</span></button>
                                @endif
                            </th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                @foreach ($jamSlot as $j)
                    <tr>
                        <td class="text-right pr-1 font-semibold text-slate-500 tabular-nums">{{ $j }}</td>
                        @foreach ($hari as $h)
                            @php $s = $sel[$h->toDateString()]; $t = $s['jam'][$j] ?? null; $tidak = $s['sehari'] || $s['rutinSehari'] || $t; $tutup = $s['libur'] || $s['lewat']; $selRutin = $s['rutinSehari'] || $t?->rutin(); @endphp
                            <td>
                                <button type="button" @if (! $tutup && ! $selRutin && ! $s['sehari']) wire:click="alihkan('{{ $h->toDateString() }}', '{{ $j }}')" @else disabled @endif
                                    title="{{ $selRutin ? 'Pola rutin (hapus di daftar pola)' : ($t?->catatan ?? $s['sehari']?->catatan ?? '') }}"
                                    @class(['w-full h-10 rounded-lg ring-1 ring-inset text-[11.5px] font-semibold transition',
                                        'bg-slate-50 ring-slate-100 text-slate-300' => $tutup,
                                        'bg-rose-50 ring-rose-300 text-rose-700' => ! $tutup && $tidak,
                                        'bg-emerald-50 ring-emerald-200 text-emerald-700 hover:bg-emerald-100' => ! $tutup && ! $tidak])>
                                    @if ($tutup)–@elseif ($tidak){{ $selRutin ? 'Rutin' : 'Tidak' }}<span class="hidden sm:inline">{{ $selRutin ? '' : ' bisa' }}</span>@else Bisa @endif
                                </button>
                            </td>
                        @endforeach
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </section>

    <section class="card">
        <div class="flex items-center gap-2">
            <h2 class="card-title">Pola rutin</h2>
            <span class="card-sub">mis. setiap Rabu pukul 08:00 mengajar</span>
            <button wire:click="$toggle('formRutin')" class="btn btn-ghost btn-sm ml-auto"><x-ikon n="plus" size="14" />Pola</button>
        </div>
        @if ($formRutin)
            <form wire:submit="simpanRutin" class="mt-3 grid gap-2 sm:grid-cols-[1fr_1fr_1fr_auto] items-start animate-muncul">
                <select wire:model="hariRutin" class="field">@foreach (\App\Models\KesediaanDosen::HARI as $i => $n)<option value="{{ $i }}">Setiap {{ $n }}</option>@endforeach</select>
                <select wire:model="jamRutin" class="field"><option value="">Sehari penuh</option>@foreach ($jamSlot as $j)<option value="{{ $j }}">Pukul {{ $j }}</option>@endforeach</select>
                <div><input type="date" wire:model="sampaiRutin" class="field" title="Berlaku sampai (kosongkan bila terus)">@error('sampaiRutin')<p class="err">{{ $message }}</p>@enderror</div>
                <button class="btn"><x-ikon n="check" size="15" />Simpan</button>
            </form>
        @endif
        <ul class="mt-2 divide-y divide-slate-100">
            @forelse ($rutin as $r)
                <li class="py-1.5 flex items-center gap-2 text-[13px]" wire:key="r{{ $r->id }}">
                    <span class="font-semibold text-navy">{{ $r->keterangan() }}</span>
                    <span class="text-slate-400 truncate flex-1">{{ $r->catatan }}</span>
                    <button wire:click="hapusRutin({{ $r->id }})" class="btn btn-ghost btn-icon !h-7 !w-7" aria-label="Hapus"><x-ikon n="x" size="13" /></button>
                </li>
            @empty
                <li class="muted py-2">Belum ada pola rutin.</li>
            @endforelse
        </ul>
    </section>
</div>
