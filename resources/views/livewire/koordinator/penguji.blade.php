<div class="flex flex-col gap-3">
    <div class="flex gap-1.5">
        <button wire:click="$set('tab', 'perlu')" @class(['tab', 'tab-on' => $tab === 'perlu'])>Perlu penguji <span class="ml-1 opacity-70 tabular-nums">{{ $jumlahPerlu }}</span></button>
        <button wire:click="$set('tab', 'sudah')" @class(['tab', 'tab-on' => $tab === 'sudah'])>Sudah ditetapkan</button>
    </div>

    @if ($terpilih)
        @php $m = $terpilih->skripsi->mahasiswa; @endphp
        <x-form-panel wire:submit="simpan" :judul="'Penguji · '.$m->nama" ikon="award" tutup="$set('pilihId', null)" x-init="$el.scrollIntoView({behavior: 'smooth', block: 'nearest'})">
            <p class="card-sub -mt-2 mb-3">{{ $terpilih->judulLengkap() }} · {{ $terpilih->skripsi->kbk }} · {{ $terpilih->judul }}</p>
            <div class="flex flex-wrap gap-2 mb-3 text-[12.5px]">
                @foreach ($terpilih->dosen->whereIn('peran', ['pu', 'pp']) as $d)<span class="chip chip-neutral">{{ strtoupper($d->peran) }} · {{ $d->dosen->nama }}</span>@endforeach
            </div>
            <div class="grid gap-3 sm:grid-cols-2">
                @foreach (['ketuaId' => ['Ketua penguji', $opsiKetua, 'Homebase, min. Lektor atau AA bergelar S3'], 'anggotaId' => ['Anggota penguji', $opsiAnggota, 'Min. Asisten Ahli; boleh dari luar prodi']] as $prop => [$label, $opsi, $bantu])
                    <div>
                        <label class="label">{{ $label }}</label>
                        <select wire:model="{{ $prop }}" class="field">
                            <option value="">Pilih dosen</option>
                            @foreach ($opsi as $o)
                                <option value="{{ $o['d']->id }}" @disabled($o['alasan'])>{{ $o['d']->nama }}{{ $o['d']->homebase ? '' : ' (luar)' }} · {{ $o['beban'] }} menguji{{ $o['alasan'] ? ' — '.$o['alasan'] : '' }}</option>
                            @endforeach
                        </select>
                        <p class="text-[11.5px] text-slate-400 mt-1">{{ $bantu }}</p>
                        @error($prop)<p class="err">{{ $message }}</p>@enderror
                        <x-saran-dosen :saran="$saran[$prop === 'ketuaId' ? 'ketua' : 'anggota']" :prop="$prop" :pilih="$this->{$prop}" />
                    </div>
                @endforeach
            </div>
            <div class="flex gap-2 mt-4 pt-3 border-t border-slate-100"><button class="btn"><x-ikon n="check" size="16" />Tetapkan & kabari</button></div>
        </x-form-panel>
    @endif

    <div class="tbl-wrap">
        <table class="tbl tbl-r">
            <thead><tr><th>Mahasiswa</th><th>Judul</th><th>Pembimbing</th><th>Penguji</th><th class="text-right">Aksi</th></tr></thead>
            <tbody>
            @forelse ($rows as $u)
                @php $m = $u->skripsi->mahasiswa; @endphp
                <tr wire:key="u{{ $u->id }}">
                    <td class="td-utama"><div class="font-semibold text-slate-800">{{ $m->nama }}</div><div class="text-[12px] text-slate-400"><span class="font-mono">{{ $m->nim }}</span> · {{ $u->jenis->singkat() }} {{ $u->periode->label() }}</div></td>
                    <td data-label="Judul" class="td-lebar text-[12.5px] text-slate-600"><div class="line-clamp-2 max-w-[340px]">{{ $u->judul }}</div><div class="text-slate-400">{{ $u->skripsi->kbk }}</div></td>
                    <td data-label="Pembimbing" class="text-[12px] text-slate-600 hp-sembunyi">@foreach ($u->dosen->whereIn('peran', ['pu', 'pp']) as $d)<div class="truncate max-w-[200px]">{{ $d->dosen->nama }}</div>@endforeach</td>
                    <td data-label="Penguji" class="text-[12px] text-slate-600">@forelse ($u->dosen->whereIn('peran', ['ketua', 'anggota']) as $d)<div class="truncate max-w-[200px]"><span class="text-slate-400">{{ $d->peran === 'ketua' ? 'K' : 'A' }}</span> {{ $d->dosen->nama }}</div>@empty<span class="text-slate-300">—</span>@endforelse</td>
                    <td class="td-aksi text-right"><button wire:click="pilih({{ $u->id }})" @class(['btn btn-sm', 'btn-ghost' => $tab !== 'perlu'])><x-ikon n="{{ $tab === 'perlu' ? 'user-check' : 'pencil' }}" size="14" />{{ $tab === 'perlu' ? 'Tetapkan' : 'Ubah' }}</button></td>
                </tr>
            @empty
                <tr><td colspan="5"><x-kosong ikon="award" judul="{{ $tab === 'perlu' ? 'Tidak ada yang menunggu penguji' : 'Belum ada' }}" pesan="Pendaftar yang lolos verifikasi berkas staf muncul di sini." /></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
