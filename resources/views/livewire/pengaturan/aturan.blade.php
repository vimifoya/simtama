@php
    use App\Livewire\Pengaturan\Aturan;
    use App\Support\SkemaPengaturan;
    $jenisRubrik = ['sempro' => 'Seminar Proposal', 'semhas' => 'Seminar Hasil', 'sidang' => 'Sidang Skripsi', 'artikel' => 'Publikasi (sidang jalur publikasi)'];
@endphp
<div class="grid gap-4 xl:grid-cols-2 items-start">
    @foreach ($kartu as $k)
        @php $lebar = collect($k['isian'])->contains(fn ($i) => ($i['lebar'] ?? null) === 'penuh'); @endphp
        <form wire:submit="simpan('{{ $k['kunci'] }}')" wire:key="kartu-{{ $k['kunci'] }}" @class(['card', 'xl:col-span-2' => $lebar])>
            <div class="card-head">
                <span class="card-ikon"><x-ikon :n="$k['ikon']" size="16" /></span>
                <div class="min-w-0 flex-1"><div class="card-title">{{ $k['judul'] }}</div>@isset($k['sub'])<div class="card-sub">{{ $k['sub'] }}</div>@endisset</div>
            </div>
            <div class="grid gap-3 sm:grid-cols-2">
                @foreach ($k['isian'] as $raw)
                    @php $i = SkemaPengaturan::isian($raw); $m = 'nilai.'.Aturan::aman($i['kunci']); $v = $nilai[Aturan::aman($i['kunci'])] ?? null; @endphp
                    <div @class(['sm:col-span-2' => ($i['lebar'] ?? null) === 'penuh' || in_array($i['tipe'], ['ya_tidak', 'teks_panjang'])]) wire:key="isi-{{ $i['kunci'] }}">
                        @switch($i['tipe'])
                            @case('ya_tidak')
                                <label class="pilihan !h-auto py-2"><input type="checkbox" wire:model="{{ $m }}" class="cek">{{ $i['label'] }}</label>
                                @break
                            @case('pilihan')
                                <label class="label">{{ $i['label'] }}</label>
                                <select wire:model="{{ $m }}" class="field">@foreach (SkemaPengaturan::opsi($i) as $ok => $ol)<option value="{{ $ok }}">{{ $ol }}</option>@endforeach</select>
                                @break
                            @case('daftar')
                                <label class="label">{{ $i['label'] }}</label>
                                <textarea wire:model="{{ $m }}" rows="{{ max(3, substr_count((string) $v, "\n") + 2) }}" class="field"></textarea>
                                @break
                            @case('teks_panjang')
                                <label class="label">{{ $i['label'] }}</label>
                                <textarea wire:model="{{ $m }}" rows="{{ $i['baris'] ?? 2 }}" class="field"></textarea>
                                @break
                            @case('tanggal')
                                <label class="label">{{ $i['label'] }}</label>
                                <input wire:model="{{ $m }}" type="date" class="field">
                                @break
                            @case('waktu')
                                <label class="label">{{ $i['label'] }}</label>
                                <input wire:model="{{ $m }}" type="datetime-local" class="field">
                                @break
                            @case('angka')
                            @case('desimal')
                                <label class="label">{{ $i['label'] }}</label>
                                <input wire:model="{{ $m }}" type="number" step="{{ $i['tipe'] === 'desimal' ? '0.01' : '1' }}" class="field !w-32 font-bold text-navy">
                                @break
                            @case('teks')
                                <label class="label">{{ $i['label'] }}</label>
                                <input wire:model="{{ $m }}" class="field">
                                @break
                            @case('pengecualian')
                                <span class="label">{{ $i['label'] }}</span>
                                @if ($v)
                                    <div class="rounded-lg ring-1 ring-inset ring-slate-100 overflow-hidden mb-2">
                                        <table class="tbl">
                                            <thead><tr><th>Dosen</th><th class="w-24">PU</th><th class="w-24">PP</th><th class="w-10"></th></tr></thead>
                                            <tbody>
                                                @foreach ($v as $n => $r)
                                                    <tr wire:key="pg-{{ $r['dosen_id'] }}">
                                                        <td class="font-medium">{{ $dosen[$r['dosen_id']] ?? 'Dosen #'.$r['dosen_id'] }}</td>
                                                        <td><input wire:model="{{ $m }}.{{ $n }}.pu" type="number" min="0" class="field !h-8 !w-20" placeholder="umum"></td>
                                                        <td><input wire:model="{{ $m }}.{{ $n }}.pp" type="number" min="0" class="field !h-8 !w-20" placeholder="umum"></td>
                                                        <td><button type="button" wire:click="hapusBaris('{{ $i['kunci'] }}', {{ $n }})" class="btn btn-ghost btn-icon !h-8 !w-8 !text-rose-600" aria-label="Hapus"><x-ikon n="trash" size="15" /></button></td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                @endif
                                <div class="flex gap-2">
                                    <select wire:model="tambahDosen" class="field flex-1"><option value="">Pilih dosen…</option>@foreach ($dosen as $id => $nm)@unless (collect($v)->contains('dosen_id', (string) $id))<option value="{{ $id }}">{{ $nm }}</option>@endunless @endforeach</select>
                                    <button type="button" wire:click="tambahBaris('{{ $i['kunci'] }}')" class="btn btn-ghost"><x-ikon n="plus" size="15" />Tambah</button>
                                </div>
                                @break
                            @case('bobot_akhir')
                                <span class="label">{{ $i['label'] }}</span>
                                <div class="grid gap-2 sm:grid-cols-2">
                                    @foreach ((array) $v as $jalur => $bobot)
                                        <div class="rounded-xl ring-1 ring-inset ring-slate-200 p-3">
                                            <div class="flex items-center gap-2 mb-2"><span class="chip chip-info">{{ ucfirst($jalur) }}</span><span @class(['text-[12px] font-bold ml-auto tabular-nums', 'text-emerald-700' => array_sum(array_map('intval', $bobot)) === 100, 'text-rose-600' => array_sum(array_map('intval', $bobot)) !== 100])>{{ array_sum(array_map('intval', $bobot)) }}%</span></div>
                                            <div class="grid grid-cols-2 gap-2">
                                                @foreach ($bobot as $komp => $b)
                                                    <label class="text-[12.5px] text-slate-600">{{ ucfirst($komp) }}<input wire:model.live.debounce.400ms="{{ $m }}.{{ $jalur }}.{{ $komp }}" type="number" min="0" max="100" class="field !h-9 mt-0.5"></label>
                                                @endforeach
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                                @break
                            @case('durasi')
                                <span class="label">{{ $i['label'] }}</span>
                                <div class="flex flex-wrap gap-2 items-end">
                                    @foreach ((array) $v as $n => $r)
                                        <div class="rounded-lg ring-1 ring-inset ring-slate-200 p-2 flex items-end gap-1.5" wire:key="dur-{{ $n }}">
                                            <label class="text-[11.5px] text-slate-500">≤ bulan<input wire:model="{{ $m }}.{{ $n }}.batas" type="number" step="0.5" min="0" class="field !h-8 !w-20" placeholder="lainnya"></label>
                                            <label class="text-[11.5px] text-slate-500">Skor<input wire:model="{{ $m }}.{{ $n }}.skor" type="number" min="0" max="100" class="field !h-8 !w-20"></label>
                                            <button type="button" wire:click="hapusBaris('{{ $i['kunci'] }}', {{ $n }})" class="btn btn-ghost btn-icon !h-8 !w-8 !text-rose-600" aria-label="Hapus"><x-ikon n="trash" size="14" /></button>
                                        </div>
                                    @endforeach
                                    <button type="button" wire:click="tambahBaris('{{ $i['kunci'] }}')" class="btn btn-ghost btn-sm"><x-ikon n="plus" size="14" />Baris</button>
                                </div>
                                <p class="text-[11.5px] text-slate-500 mt-1">Baris dengan batas kosong = durasi selebihnya.</p>
                                @break
                            @case('rubrik')
                                <div class="grid gap-3 lg:grid-cols-2">
                                    @foreach ($jenisRubrik as $jenis => $judulJenis)
                                        @php $daftar = $v[$jenis] ?? []; @endphp
                                        <div class="rounded-xl ring-1 ring-inset ring-slate-200 p-3" wire:key="rb-{{ $jenis }}">
                                            <div class="flex items-center gap-2 mb-2"><span class="font-semibold text-navy text-[13px]">{{ $judulJenis }}</span><span class="text-[12px] text-slate-500 ml-auto tabular-nums">Jumlah bobot {{ array_sum(array_map(fn ($r) => (int) ($r['bobot'] ?? 0), $daftar)) }}</span></div>
                                            <div class="space-y-1.5">
                                                @foreach ($daftar as $n => $r)
                                                    <div class="flex gap-1.5 items-center" wire:key="rb-{{ $jenis }}-{{ $n }}">
                                                        <span class="text-[11.5px] text-slate-400 w-6 shrink-0">K{{ $n + 1 }}</span>
                                                        <input wire:model="{{ $m }}.{{ $jenis }}.{{ $n }}.nama" class="field !h-8 flex-1 min-w-0" aria-label="Kriteria">
                                                        <input wire:model="{{ $m }}.{{ $jenis }}.{{ $n }}.bobot" type="number" min="1" max="100" class="field !h-8 !w-16" aria-label="Bobot">
                                                        <button type="button" wire:click="hapusBaris('rubrik', {{ $n }}, '{{ $jenis }}')" class="btn btn-ghost btn-icon !h-8 !w-8 !text-rose-600" aria-label="Hapus"><x-ikon n="trash" size="14" /></button>
                                                    </div>
                                                @endforeach
                                            </div>
                                            <button type="button" wire:click="tambahBaris('rubrik', '{{ $jenis }}')" class="btn btn-ghost btn-sm mt-2"><x-ikon n="plus" size="14" />Kriteria</button>
                                        </div>
                                    @endforeach
                                </div>
                                @break
                            @case('peringkat')
                                <div class="rounded-lg ring-1 ring-inset ring-slate-100 overflow-hidden">
                                    <table class="tbl">
                                        <thead><tr><th>Peringkat</th><th class="w-28">Skor awal</th><th class="w-10"></th></tr></thead>
                                        <tbody>
                                            @foreach ((array) $v as $n => $r)
                                                <tr wire:key="pr-{{ $n }}">
                                                    <td><input wire:model="{{ $m }}.{{ $n }}.label" class="field !h-8"></td>
                                                    <td><input wire:model="{{ $m }}.{{ $n }}.skor" type="number" min="0" max="100" class="field !h-8 !w-20" placeholder="dosen"></td>
                                                    <td><button type="button" wire:click="hapusBaris('{{ $i['kunci'] }}', {{ $n }})" class="btn btn-ghost btn-icon !h-8 !w-8 !text-rose-600" aria-label="Hapus"><x-ikon n="trash" size="14" /></button></td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                                <button type="button" wire:click="tambahBaris('{{ $i['kunci'] }}')" class="btn btn-ghost btn-sm mt-2"><x-ikon n="plus" size="14" />Peringkat</button>
                                @break
                        @endswitch
                        @isset($i['bantuan'])<p class="text-[11.5px] text-slate-500 mt-1">{{ $i['bantuan'] }}</p>@endisset
                        @error($m)<p class="err">{{ $message }}</p>@enderror
                        @foreach ($errors->getMessages() as $ek => $pesan)
                            @if (str_starts_with($ek, $m.'.'))<p class="err">{{ $pesan[0] }}</p>@break @endif
                        @endforeach
                    </div>
                @endforeach
            </div>
            <div class="flex flex-wrap items-center gap-2 mt-4 pt-3 border-t border-slate-100">
                <button type="button" wire:click="kembalikan('{{ $k['kunci'] }}')" wire:confirm="Kembalikan isian kartu ini ke pengaturan bawaan?" class="btn btn-ghost btn-sm"><x-ikon n="refresh" size="14" />Kembalikan ke bawaan</button>
                <button class="btn ml-auto"><x-ikon n="check" size="16" />Simpan</button>
            </div>
        </form>
    @endforeach
</div>
