@use('App\Support\SyaratAlur')
<div class="flex flex-col gap-4">
    <div class="flex gap-1.5 overflow-x-auto -mx-4 px-4 md:mx-0 md:px-0 pb-0.5">
        @foreach (['syarat' => 'Syarat tiap tahap', 'persetujuan' => 'Siapa yang menyetujui'] as $k => $v)
            <button type="button" wire:click="$set('tab', '{{ $k }}')" @class(['tab shrink-0', 'tab-on' => $tab === $k])>{{ $v }}</button>
        @endforeach
    </div>

    @if ($tab === 'syarat')
        <form wire:submit="simpanSyarat" class="card !p-0 overflow-hidden" wire:key="syarat-{{ $kelompok }}">
            <div class="flex flex-wrap items-center gap-2 px-4 py-3 border-b border-slate-100">
                <div class="flex flex-wrap gap-1.5" role="group" aria-label="Berlaku untuk">
                    @foreach (SyaratAlur::KELOMPOK as $k => $v)
                        <button type="button" wire:click="pilihKelompok('{{ $k }}')" aria-pressed="{{ $kelompok === $k ? 'true' : 'false' }}" @class(['pilihan', '!bg-navy !text-white font-semibold' => $kelompok === $k])>{{ $v }}</button>
                    @endforeach
                </div>
                <p class="card-sub w-full">{{ $kelompok === 'umum' ? 'Centang atau isi angka untuk mensyaratkan. Kosong berarti tidak disyaratkan.' : 'Isian berwarna kuning berbeda dari aturan umum. Yang lain mengikuti aturan umum.' }}</p>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-[13px] border-collapse">
                    <thead><tr class="bg-slate-50 text-slate-500 text-[12px]">
                        <th class="text-left font-semibold px-3 sm:px-4 py-2 sticky left-0 bg-slate-50 z-10 min-w-[128px] sm:min-w-[210px]">Syarat</th>
                        @foreach ($tahap as $t)<th class="font-semibold px-2 py-2 text-center min-w-[92px]">{{ $t }}</th>@endforeach
                    </tr></thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($syarat as $s => [$label, $tipe, , $satuan])
                            <tr wire:key="s-{{ $s }}">
                                <th scope="row" class="text-left font-semibold text-navy px-3 sm:px-4 py-2 sticky left-0 bg-white z-10 leading-snug">{{ $label }}@if ($satuan)<span class="font-normal text-slate-400"> ({{ $satuan }})</span>@endif</th>
                                @foreach ($tahap as $t => $namaTahap)
                                    @php($beda = $umum && SyaratAlur::punya($s, $t, 'umum') && (string) ($umum[$t][$s] ?: '') !== (string) (($isi[$t][$s] ?? '') ?: ''))
                                    <td @class(['px-2 py-1.5 text-center', 'bg-gold/15' => $beda])>
                                        @if (! SyaratAlur::punya($s, $t, $kelompok))
                                            <span class="text-slate-200" aria-hidden="true">·</span>
                                        @elseif ($tipe === 'ya')
                                            <input type="checkbox" wire:model="isi.{{ $t }}.{{ $s }}" class="w-5 h-5 rounded border-slate-300 text-navy focus:ring-gold" aria-label="{{ $label }} untuk {{ $namaTahap }}">
                                        @else
                                            <input type="number" min="0" step="{{ $tipe === 'angka' ? 1 : 0.01 }}" wire:model="isi.{{ $t }}.{{ $s }}" placeholder="–" class="field !w-[76px] !px-2 text-center mx-auto" aria-label="{{ $label }} untuk {{ $namaTahap }}">
                                        @endif
                                        @error("isi.$t.$s")<p class="err text-left">{{ $message }}</p>@enderror
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="flex flex-wrap items-center gap-2 px-4 py-3 border-t border-slate-100">
                <button type="button" wire:click="kembalikanSyarat" wire:confirm="Kembalikan syarat {{ SyaratAlur::KELOMPOK[$kelompok] }} ke bawaan?" class="btn btn-ghost btn-sm"><x-ikon n="refresh" size="14" />Kembalikan ke bawaan</button>
                <a href="{{ route('pengaturan.syarat') }}" wire:navigate class="btn btn-ghost btn-sm"><x-ikon n="file" size="14" />Syarat berkas</a>
                <button class="btn ml-auto"><x-ikon n="check" size="16" />Simpan syarat</button>
            </div>
        </form>
    @else
        <form wire:submit="simpanRantai" class="card !p-0 overflow-hidden">
            <p class="card-sub px-4 py-3 border-b border-slate-100">PU dan PP lebih dulu, lalu Koordinator Skripsi, lalu Koordinator Prodi.</p>
            <ul class="divide-y divide-slate-100">
                @foreach ($jenis as $j => $nama)
                    <li class="px-4 py-3 sm:flex sm:items-center gap-4" wire:key="r-{{ $j }}">
                        <div class="font-semibold text-[13.5px] text-navy sm:w-56 mb-2 sm:mb-0">{{ ucfirst($nama) }}</div>
                        <div class="flex flex-wrap gap-1.5">
                            @foreach ($peran as $p => $lbl)
                                <label class="pilihan"><input type="checkbox" wire:model="rantai.{{ $j }}.{{ $p }}" class="cek">{{ $lbl }}</label>
                            @endforeach
                        </div>
                        @error("rantai.$j")<p class="err">{{ $message }}</p>@enderror
                    </li>
                @endforeach
            </ul>
            <div class="flex flex-wrap items-center gap-2 px-4 py-3 border-t border-slate-100">
                <button type="button" wire:click="kembalikanRantai" wire:confirm="Kembalikan semua penyetuju ke bawaan?" class="btn btn-ghost btn-sm"><x-ikon n="refresh" size="14" />Kembalikan ke bawaan</button>
                <button class="btn ml-auto"><x-ikon n="check" size="16" />Simpan penyetuju</button>
            </div>
        </form>
    @endif
</div>
