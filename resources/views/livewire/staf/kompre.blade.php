@php use App\Enums\StatusKompre as S; @endphp
<div class="flex flex-col gap-3">
    <x-kepala>
        <div class="flex flex-wrap gap-2 w-full items-center">
            <select wire:model.live="periode" class="field !w-auto min-w-[160px] font-semibold text-navy" aria-label="Periode">
                @foreach ($daftarPeriode as $p)
                    <option value="{{ $p->id }}">Kompre {{ $p->label() }}</option>
                @endforeach
                <option value="0">Semua periode</option>
            </select>
            <div class="field-cari flex-1 min-w-[160px] sm:max-w-xs"><x-ikon n="search" size="15" /><input type="search" wire:model.live.debounce.300ms="cari" placeholder="Cari nama / NIM" class="field"></div>
            <button wire:click="$toggle('formLama')" class="btn btn-ghost sm:ml-auto"><x-ikon n="database" size="15" />Catat lulus (data lama)</button>
        </div>
    </x-kepala>

    <livewire:staf.buka-darurat jenis="kompre" />

    @if ($periodeAktif)
        <p class="muted -mt-1 flex flex-wrap items-center gap-1.5"><x-ikon n="calendar" size="14" class="text-navy-300" />Pendaftaran {{ $periodeAktif->rentang() }}
            @if ($periodeAktif->dibuka())<span class="chip chip-ok"><span class="dot"></span>Sedang dibuka</span>@elseif (today()->gt($periodeAktif->tutup))<span class="chip chip-neutral">Ditutup · silakan jadwalkan</span>@else<span class="chip chip-warn">Belum dibuka</span>@endif
        </p>
    @endif

    {{-- Tab status --}}
    <div class="flex gap-1.5 overflow-x-auto -mx-4 px-4 md:mx-0 md:px-0 pb-0.5">
        <button wire:click="$set('status', '')" @class(['tab shrink-0', 'tab-on' => $status === ''])>Semua <span class="ml-1 opacity-70 tabular-nums">{{ $hitung->sum() }}</span></button>
        @foreach (S::cases() as $s)
            <button wire:click="$set('status', '{{ $s->value }}')" @class(['tab shrink-0', 'tab-on' => $status === $s->value])>{{ $s->label() }} <span class="ml-1 opacity-70 tabular-nums">{{ $hitung[$s->value] ?? 0 }}</span></button>
        @endforeach
    </div>

    @if ($formLama)
        <x-form-panel wire:submit="catatLama" judul="Catat kelulusan Kompre sebelum SIMTAMA" ikon="database" tutup="$set('formLama', false)">
            <p class="muted mb-3">Untuk mahasiswa yang lulus Kompre sebelum sistem dipakai, agar bisa langsung mengajukan judul.</p>
            <div class="grid gap-3 grid-cols-2 lg:grid-cols-4">
                <div><label class="label">NIM</label><input wire:model="lamaNim" class="field font-mono">@error('lamaNim')<p class="err">{{ $message }}</p>@enderror</div>
                <div><label class="label">Bulan lulus</label><input wire:model="lamaBulan" type="month" class="field">@error('lamaBulan')<p class="err">{{ $message }}</p>@enderror</div>
                <div><label class="label">KBK</label><select wire:model="lamaKbk" class="field"><option value="">Pilih</option>@foreach (pengaturan('kbk.daftar') as $k)<option>{{ $k }}</option>@endforeach</select>@error('lamaKbk')<p class="err">{{ $message }}</p>@enderror</div>
                <div><label class="label">Nilai akhir (opsional)</label><input wire:model="lamaNilai" type="number" step="0.01" class="field">@error('lamaNilai')<p class="err">{{ $message }}</p>@enderror</div>
            </div>
            <div class="flex gap-2 mt-4 pt-3 border-t border-slate-100"><button class="btn"><x-ikon n="check" size="16" />Catat lulus</button></div>
        </x-form-panel>
    @endif

    @if ($terpilih)
        @php $m = $terpilih->mahasiswa; @endphp
        <div class="form-card" wire:key="panel-{{ $aksi }}-{{ $terpilih->id }}">
            <div class="flex items-start gap-2.5 mb-3">
                <span class="card-ikon !bg-gold-50 !text-gold-700 !ring-gold/30"><x-ikon :n="['periksa' => 'clipboard', 'atur' => 'calendar', 'nilai' => 'award'][$aksi]" size="16" /></span>
                <div class="flex-1 min-w-0">
                    <h2 class="card-title">{{ ['periksa' => 'Periksa berkas', 'atur' => 'Penguji & jadwal', 'nilai' => 'Input nilai'][$aksi] }} · {{ $m->nama }}</h2>
                    <p class="card-sub font-mono">{{ $m->nim }} · {{ $terpilih->sks_saat_daftar }} SKS · IPK {{ $terpilih->ipk_saat_daftar ?? '-' }} · {{ $terpilih->kbk }}</p>
                </div>
                <button type="button" wire:click="tutup" class="btn btn-ghost btn-icon" aria-label="Tutup"><x-ikon n="x" size="16" /></button>
            </div>

            @if ($aksi === 'periksa')
                <ul class="grid sm:grid-cols-2 gap-1.5 mb-3 text-[13px]">
                    @foreach ([['SKS ≥ '.($sksMin = \App\Support\SyaratAlur::nilai('sks', 'kompre', \App\Support\SyaratAlur::kelompok($terpilih->mahasiswa))), $terpilih->sks_saat_daftar >= $sksMin], ['Pernyataan tanpa nilai D/E', $terpilih->pernyataan_tanpa_de], ['Disetujui Dosen PA', (bool) $terpilih->pa_at || ! $terpilih->pa_id], ['Transkrip/KHS terlampir', (bool) $terpilih->transkrip]] as [$l, $ok])
                        <li class="flex items-center gap-2 rounded-lg ring-1 ring-inset {{ $ok ? 'ring-emerald-200 bg-emerald-50/50' : 'ring-rose-200 bg-rose-50/50' }} px-2.5 py-1.5"><x-ikon :n="$ok ? 'check-circle' : 'x-circle'" size="15" class="{{ $ok ? 'text-emerald-600' : 'text-rose-600' }}" />{{ $l }}</li>
                    @endforeach
                </ul>
                <p class="text-[13px] text-slate-700 mb-3"><strong>Tema:</strong> {{ $terpilih->tema }}@if ($terpilih->fokus) <span class="text-slate-500">— {{ $terpilih->fokus }}</span>@endif</p>
                <div class="flex flex-wrap gap-2 items-start">
                    @if ($terpilih->transkrip)<a href="{{ route('berkas.show', $terpilih->transkrip) }}" class="btn btn-ghost"><x-ikon n="file" size="15" />Buka transkrip</a>@endif
                    <div class="flex-1 min-w-[220px]"><input wire:model="catatan" class="field" placeholder="Catatan bila perlu perbaikan">@error('catatan')<p class="err">{{ $message }}</p>@enderror</div>
                    <button wire:click="perbaikan" class="btn btn-danger">Perlu perbaikan</button>
                    @if ($terpilih->status === S::DisetujuiPa)<button wire:click="valid" class="btn"><x-ikon n="check" size="15" />Valid, jadikan peserta</button>@endif
                </div>
            @elseif ($aksi === 'atur')
                <form wire:submit="simpanAtur" class="grid gap-3 sm:grid-cols-4">
                    <div class="sm:col-span-2"><label class="label">Penguji Klaster 2 (KBK)</label>
                        <select wire:model="pengujiId" class="field"><option value="">Belum ditetapkan</option>
                            <optgroup label="KBK {{ $terpilih->kbk }}">@foreach ($dosen->where('kbk', $terpilih->kbk) as $d)<option value="{{ $d->id }}">{{ $d->nama_lengkap }}</option>@endforeach</optgroup>
                            <optgroup label="Dosen lain">@foreach ($dosen->where('kbk', '!=', $terpilih->kbk) as $d)<option value="{{ $d->id }}">{{ $d->nama_lengkap }}{{ $d->kbk ? ' · '.$d->kbk : '' }}</option>@endforeach</optgroup>
                        </select>@error('pengujiId')<p class="err">{{ $message }}</p>@enderror</div>
                    <div><label class="label">Jadwal</label><input wire:model="jadwal" type="datetime-local" class="field">@error('jadwal')<p class="err">{{ $message }}</p>@enderror</div>
                    <div><label class="label">Ruang</label><select wire:model="ruang" class="field"><option value="">Belum ditentukan</option>@foreach ($ruangList as $r)<option value="{{ $r }}">{{ $r }}</option>@endforeach</select>@error('ruang')<p class="err">{{ $message }}</p>@enderror</div>
                    <div class="sm:col-span-4 flex gap-2"><button class="btn"><x-ikon n="check" size="15" />Simpan & kabari</button></div>
                </form>
            @else
                <form wire:submit="simpanNilai" class="flex flex-wrap items-end gap-3" x-data="{ a: $wire.entangle('k1'), b: $wire.entangle('k2') }">
                    <div><label class="label">Klaster 1 · MK wajib</label><input x-model="a" type="number" step="0.01" class="field !w-28 !h-10 text-lg font-bold text-navy text-center">@error('k1')<p class="err">{{ $message }}</p>@enderror</div>
                    <div><label class="label">Klaster 2 · KBK</label><input x-model="b" type="number" step="0.01" class="field !w-28 !h-10 text-lg font-bold text-navy text-center">@error('k2')<p class="err">{{ $message }}</p>@enderror</div>
                    <div class="flex items-center gap-2 h-10" x-show="a !== '' && b !== ''" x-cloak>
                        <x-ikon n="arrow-right" size="16" class="text-slate-300" />
                        <span class="text-[22px] font-extrabold tabular-nums" :class="(a*0.5 + b*0.5) >= {{ $nilaiLulus }} ? 'text-emerald-600' : 'text-rose-600'" x-text="(a*0.5 + b*0.5).toFixed(2).replace('.', ',')"></span>
                        <span class="chip" :class="(a*0.5 + b*0.5) >= {{ $nilaiLulus }} ? 'chip-ok' : 'chip-bad'" x-text="(a*0.5 + b*0.5) >= {{ $nilaiLulus }} ? 'Lulus' : 'Belum lulus'"></span>
                    </div>
                    <button class="btn sm:ml-auto"><x-ikon n="check" size="15" />Simpan nilai</button>
                </form>
            @endif
        </div>
    @endif

    <div class="tbl-wrap" wire:loading.class="opacity-60" wire:target="periode,status,cari">
        <table class="tbl tbl-r">
            <thead><tr><th>Mahasiswa</th><th>KBK & tema</th><th>Status</th><th>Penguji · jadwal</th><th class="text-right">Nilai</th><th></th></tr></thead>
            <tbody>
            @forelse ($rows as $k)
                <tr wire:key="k{{ $k->id }}" @class(['bg-gold-50/40' => $pilihId === $k->id])>
                    <td class="td-utama"><div class="font-semibold text-slate-800">{{ $k->mahasiswa->nama }}</div><div class="text-[12px] text-slate-500 font-mono">{{ $k->mahasiswa->nim }}@if ($k->data_lama) · <span class="font-sans text-gold-700 font-semibold">data lama</span>@endif</div></td>
                    <td data-label="KBK & tema" class="td-lebar max-w-[260px]"><div class="text-[12px] font-semibold text-navy-600">{{ $k->kbk }}</div><div class="text-slate-600 line-clamp-1">{{ $k->tema }}</div></td>
                    <td data-label="Status"><x-status-chip :status="$k->status" />@if ($k->status === S::Diajukan && $k->pa)<div class="text-[11px] text-slate-400 mt-0.5 truncate max-w-[160px]">PA: {{ $k->pa->nama }}</div>@endif</td>
                    <td data-label="Penguji · jadwal" class="td-lebar text-[12.5px]">
                        @if ($k->penguji || $k->jadwal)<div class="font-medium text-slate-700 truncate max-w-[200px]">{{ $k->penguji?->nama_lengkap ?? 'Penguji belum' }}</div><div class="text-slate-400">{{ $k->jadwal?->translatedFormat('j M, H:i') ?? 'Jadwal belum' }}{{ $k->ruang ? ' · '.$k->ruang : '' }}</div>@else<span class="text-slate-300">-</span>@endif
                    </td>
                    <td data-label="Nilai" class="text-right tabular-nums font-bold {{ $k->status === S::Lulus ? 'text-emerald-700' : ($k->status === S::TidakLulus ? 'text-rose-700' : '') }}">{{ $k->nilai_akhir !== null ? number_format($k->nilai_akhir, 2, ',', '.') : '-' }}</td>
                    <td class="td-aksi">
                        <div class="aksi">
                            @if ($k->status === S::DisetujuiPa || ($k->status === S::Diajukan && ! $k->pa_id))
                                <button wire:click="pilih('periksa', {{ $k->id }})" class="btn btn-sm"><x-ikon n="clipboard" size="14" />Periksa</button>
                            @elseif ($k->status === S::Peserta)
                                <button wire:click="pilih('atur', {{ $k->id }})" class="btn btn-ghost btn-sm" title="Penguji & jadwal"><x-ikon n="calendar" size="14" /><span class="hidden sm:inline">Jadwal</span></button>
                                <button wire:click="pilih('nilai', {{ $k->id }})" class="btn btn-soft btn-sm" title="Input nilai"><x-ikon n="award" size="14" /><span class="hidden sm:inline">Nilai</span></button>
                            @elseif (in_array($k->status, [S::Lulus, S::TidakLulus], true) && ! $k->data_lama)
                                <button wire:click="pilih('nilai', {{ $k->id }})" class="btn btn-ghost btn-sm btn-icon" title="Ubah nilai"><x-ikon n="pencil" size="14" /></button>
                            @endif
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6"><x-kosong ikon="clipboard" judul="Belum ada pendaftar" pesan="Pendaftar periode ini akan muncul di sini." /></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
