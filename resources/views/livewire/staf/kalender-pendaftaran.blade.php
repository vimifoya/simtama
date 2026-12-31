@php
    $pilihan = \App\Livewire\Staf\KalenderPendaftaran::PILIHAN;
    $bolehPilih = fn ($k) => in_array(in_array($k, ['judul', 'kompre'], true) ? $k : 'ujian', $jenisBoleh, true);
    $jumlah = fn ($p) => $p->ujian_count + $p->kompre_count + $p->pengajuan_judul_count;
@endphp
<div class="flex flex-col gap-4">
    @if ($kosong)
        <div class="rounded-xl px-3 py-2.5 flex items-center gap-3 bg-amber-50 ring-1 ring-inset ring-amber-200 text-[13px] text-amber-900" role="status">
            <x-ikon n="alert" size="16" class="shrink-0" />
            <span><b>{{ implode(', ', $kosong) }}</b> belum punya jadwal pendaftaran untuk dua minggu ke depan dan seterusnya.</span>
        </div>
    @endif

    <section class="card !p-0 overflow-hidden" x-data="{
            a: null, b: null, seret: null,
            kena(t) { if (! this.a) return false; const [x, y] = this.a <= this.b ? [this.a, this.b] : [this.b, this.a]; return t >= x && t <= y },
            mulai(t, e) { if (e.pointerType !== 'mouse' || e.button) return; this.a = this.b = t },
            selesai() { if (this.a && ! this.seret) $wire.tambah(this.a, this.b); this.a = this.b = null },
            geserHari(t, n) { const d = new Date(t + 'T12:00:00Z'); d.setUTCDate(d.getUTCDate() - n); return d.toISOString().slice(0, 10) },
            jatuh(t) { if (this.seret) { const s = this.seret; this.seret = null; $wire.pindah(s.id, this.geserHari(t, s.n)) } },
        }" x-on:pointerup.window="selesai()">
        <div class="flex flex-wrap items-center gap-2 px-3 sm:px-4 py-3 border-b border-slate-100">
            <div class="flex items-center gap-1">
                <button type="button" wire:click="geserBulan(-1)" class="btn btn-ghost btn-icon" aria-label="Bulan sebelumnya"><x-ikon n="chevron-right" size="15" class="rotate-180" /></button>
                <h2 class="card-title min-w-[132px] text-center">{{ $awal->translatedFormat('F Y') }}</h2>
                <button type="button" wire:click="geserBulan(1)" class="btn btn-ghost btn-icon" aria-label="Bulan berikutnya"><x-ikon n="chevron-right" size="15" /></button>
                @unless ($awal->isSameMonth(today()))<button type="button" wire:click="hariIni" class="btn btn-ghost btn-sm">Bulan ini</button>@endunless
            </div>
            <div class="flex flex-wrap gap-2 sm:ml-auto w-full sm:w-auto">
                <button type="button" wire:click="salin" class="btn btn-ghost btn-sm"><x-ikon n="layers" size="14" />Salin bulan lalu</button>
                <button type="button" wire:click="bukaIsi" class="btn btn-ghost btn-sm"><x-ikon n="refresh" size="14" />Isi otomatis</button>
                <button type="button" wire:click="tambah" class="btn btn-gold btn-sm"><x-ikon n="plus" size="14" />Buka pendaftaran</button>
            </div>
        </div>

        <div class="grid grid-cols-7 text-center text-[11.5px] font-semibold text-slate-500 bg-slate-50 border-b border-slate-100" aria-hidden="true">
            @foreach (['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'] as $h)<div class="py-1.5">{{ $h }}</div>@endforeach
        </div>
        <div class="select-none">
            @foreach ($minggu as $m)
                <div class="relative border-b border-slate-100 last:border-0" wire:key="m{{ $m['hari'][0]->toDateString() }}">
                    <div class="grid grid-cols-7" style="min-height: {{ max(64, 34 + $m['jalur'] * 25) }}px">
                        @foreach ($m['hari'] as $h)
                            @php($t = $h->toDateString())
                            @php($off = isset($libur[$t]) || ! in_array($h->dayOfWeekIso, $hariStaf, true))
                            <button type="button" x-on:pointerdown="mulai('{{ $t }}', $event)" x-on:pointerenter="if (a) b = '{{ $t }}'" x-on:click="if ($event.pointerType !== 'mouse') $wire.tambah('{{ $t }}')"
                                x-on:dragover.prevent x-on:drop.prevent="jatuh('{{ $t }}')" x-bind:class="kena('{{ $t }}') && '!bg-gold/30'"
                                aria-label="Buka pendaftaran mulai {{ $h->translatedFormat('j F Y') }}" @isset($libur[$t]) title="{{ $libur[$t] }}" @endisset
                                @class(['relative flex items-start justify-end p-1.5 border-r border-slate-100 last:border-0 hover:bg-gold/10 focus-visible:z-10', 'bg-slate-50/80' => $off])>
                                <span @class(['w-6 h-6 rounded-full flex items-center justify-center text-[12px] tabular-nums', 'bg-gold text-navy font-bold' => $h->isToday(), 'text-slate-300' => ! $h->isSameMonth($awal) && ! $h->isToday(), 'text-red-500' => isset($libur[$t]) && $h->isSameMonth($awal), 'text-slate-600' => $h->isSameMonth($awal) && ! isset($libur[$t]) && ! $h->isToday()])>{{ $h->day }}</span>
                            </button>
                        @endforeach
                    </div>
                    <div class="absolute inset-x-0 top-[33px] grid grid-cols-7 gap-y-[3px] pointer-events-none" style="grid-auto-rows: 22px">
                        @foreach ($m['batang'] as $b)
                            @php($p = $b['p'])
                            @php($bisa = in_array($p->jenis, $jenisBoleh, true))
                            <button type="button" wire:key="b{{ $p->id }}-{{ $m['hari'][0]->toDateString() }}" @if ($bisa) wire:click="ubah({{ $p->id }})" draggable="true"
                                x-on:dragstart="a = null; $event.dataTransfer.effectAllowed = 'move'; $event.dataTransfer.setData('text/plain', ''); const l = $el.offsetWidth / {{ $b['b'] - $b['a'] + 1 }}; const n = Math.floor($event.offsetX / l) + {{ (int) $p->buka->diffInDays($m['hari'][$b['a']]) }}; setTimeout(() => seret = { id: {{ $p->id }}, n }, 0)"
                                x-on:dragend="setTimeout(() => seret = null, 50)" @else disabled @endif
                                x-bind:class="seret ? 'pointer-events-none opacity-60' : 'pointer-events-auto'"
                                style="grid-column: {{ $b['a'] + 1 }} / {{ $b['b'] + 2 }}; grid-row: {{ $b['baris'] + 1 }}"
                                title="{{ $p->jenisLabel() }} · {{ $p->rentang() }}"
                                @class(['px-1.5 text-left text-[11.5px] font-semibold leading-[22px] truncate ring-1 ring-inset', \App\Livewire\Staf\KalenderPendaftaran::warna($p), 'rounded-l-md ml-1' => $b['awal'], 'rounded-r-md mr-1' => $b['akhir'], 'cursor-grab' => $bisa])>{{ $p->jenisLabel() }}</button>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>
        <p class="px-4 py-2.5 bg-slate-50/80 border-t border-slate-100 text-[12px] text-slate-500 hidden sm:block">Klik atau tarik tanggal untuk membuka pendaftaran. Seret batang untuk memindah, klik untuk mengubah.</p>
    </section>

    <div class="grid gap-4 lg:grid-cols-[minmax(0,1.6fr)_minmax(0,1fr)] items-start">
        <section class="card">
            <h2 class="card-title mb-1">Jadwal {{ $awal->translatedFormat('F Y') }}</h2>
            <ul class="divide-y divide-slate-100">
                @forelse ($daftar as $p)
                    <li class="py-2.5 flex items-center gap-3 text-[13px]" wire:key="d{{ $p->id }}">
                        <span class="w-1.5 self-stretch rounded-full ring-1 ring-inset {{ \App\Livewire\Staf\KalenderPendaftaran::warna($p) }}"></span>
                        <div class="min-w-0 flex-1 leading-snug">
                            <div class="font-semibold text-navy">{{ $p->jenisLabel() }}{{ $p->nama && ! $p->namaBuatan() ? ' · '.$p->nama : '' }}</div>
                            <div class="text-slate-600">{{ $p->rentang() }}@if ($p->batas_proses) · berkas sampai {{ $p->batas_proses->translatedFormat('j M') }}@endif</div>
                            @if ($r = $masa($p))<div class="text-slate-500 text-[12px]">Pelaksanaan {{ $r }}</div>@endif
                            @if ($p->catatan)<div class="text-slate-500 text-[12px]">{{ $p->catatan }}</div>@endif
                        </div>
                        @if ($p->dibuka())<span class="chip chip-ok">Dibuka</span>@endif
                        @if ($jumlah($p))<span class="chip chip-neutral tabular-nums">{{ $jumlah($p) }} pendaftar</span>@endif
                        @if (in_array($p->jenis, $jenisBoleh, true))<button type="button" wire:click="ubah({{ $p->id }})" class="btn btn-ghost btn-icon" aria-label="Ubah"><x-ikon n="pencil" size="14" /></button>@endif
                    </li>
                @empty
                    <li><x-kosong ikon="calendar" judul="Belum ada jadwal bulan ini" pesan="Selama kosong, pendaftaran tutup." /></li>
                @endforelse
            </ul>
        </section>
        @if (in_array('judul', $jenisBoleh, true))
            <section class="card flex items-center gap-3">
                <div class="min-w-0 flex-1"><div class="font-semibold text-[13.5px] text-navy">Pengajuan judul mengikuti kalender</div><div class="card-sub">{{ $judulBerperiode ? 'Hanya bisa diajukan pada tanggal yang dibuka.' : 'Saat ini bisa diajukan kapan saja.' }}</div></div>
                <button type="button" wire:click="ubahJudulBerperiode" role="switch" aria-checked="{{ $judulBerperiode ? 'true' : 'false' }}" aria-label="Pengajuan judul mengikuti kalender" @class(['relative w-10 h-6 rounded-full transition-colors shrink-0', 'bg-gold' => $judulBerperiode, 'bg-slate-300' => ! $judulBerperiode])><span @class(['absolute top-0.5 left-0.5 w-5 h-5 rounded-full bg-white shadow transition-transform', 'translate-x-4' => $judulBerperiode])></span></button>
            </section>
        @endif
    </div>

    @if ($form || $isi)
        <div class="fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-navy-900/50 sm:p-4" x-data x-on:keydown.escape.window="$wire.tutupForm()" x-on:click.self="$wire.tutupForm()">
            <div class="bg-white w-full sm:max-w-lg rounded-t-2xl sm:rounded-2xl shadow-2xl max-h-[92vh] overflow-y-auto pb-aman" role="dialog" aria-modal="true"><div class="p-4">
                <div class="flex items-center gap-2 mb-3">
                    <h2 class="card-title flex-1">{{ $isi ? 'Isi otomatis' : ($ubahId ? 'Ubah jadwal pendaftaran' : 'Buka pendaftaran') }}</h2>
                    <button type="button" wire:click="tutupForm" class="btn btn-ghost btn-icon" aria-label="Tutup"><x-ikon n="x" size="15" /></button>
                </div>
                @if ($form)
                    <form wire:submit="simpan" class="space-y-3">
                        <fieldset>
                            <legend class="label">Pendaftaran</legend>
                            <div class="grid grid-cols-2 sm:grid-cols-3 gap-1.5">
                                @foreach ($pilihan as $k => $label)
                                    @continue(! $bolehPilih($k) || ($edit && $edit->jenis !== (in_array($k, ['judul', 'kompre'], true) ? $k : 'ujian')))
                                    <label class="pilihan"><input type="checkbox" wire:model="pilih" value="{{ $k }}" class="sr-only" @disabled($edit && $edit->jenis !== 'ujian')>{{ $label }}</label>
                                @endforeach
                            </div>
                            @error('pilih')<p class="err">{{ $message }}</p>@enderror
                        </fieldset>
                        <div class="grid grid-cols-2 gap-3">
                            <div><label class="label" for="kp-buka">Dibuka</label><input id="kp-buka" type="date" wire:model="buka" class="field"></div>
                            <div><label class="label" for="kp-tutup">Ditutup</label><input id="kp-tutup" type="date" wire:model="tutup" class="field"></div>
                        </div>
                        @error('buka')<p class="err">{{ $message }}</p>@enderror @error('tutup')<p class="err">{{ $message }}</p>@enderror
                        <details class="rounded-lg ring-1 ring-inset ring-slate-200 px-3 py-2" @if ($batas || $dari || $nama || $catatan || $errors->hasAny(['batas', 'dari', 'sampai', 'nama', 'catatan'])) open @endif>
                            <summary class="cursor-pointer text-[13px] font-semibold text-navy">Isian tambahan (boleh kosong)</summary>
                            <div class="mt-3 space-y-3">
                                <div><label class="label" for="kp-batas">Batas melengkapi berkas</label><input id="kp-batas" type="date" wire:model="batas" class="field">@error('batas')<p class="err">{{ $message }}</p>@enderror</div>
                                @if (! $edit || $edit->jenis === 'ujian')
                                    <div class="grid grid-cols-2 gap-3">
                                        <div><label class="label" for="kp-dari">Seminar/sidang mulai</label><input id="kp-dari" type="date" wire:model="dari" class="field"></div>
                                        <div><label class="label" for="kp-sampai">Sampai</label><input id="kp-sampai" type="date" wire:model="sampai" class="field"></div>
                                    </div>
                                    @error('dari')<p class="err">{{ $message }}</p>@enderror @error('sampai')<p class="err">{{ $message }}</p>@enderror
                                @endif
                                <div><label class="label" for="kp-nama">Nama periode</label><input id="kp-nama" wire:model="nama" class="field" placeholder="mis. Gelombang wisuda Maret">@error('nama')<p class="err">{{ $message }}</p>@enderror</div>
                                <div><label class="label" for="kp-catatan">Catatan</label><input id="kp-catatan" wire:model="catatan" class="field">@error('catatan')<p class="err">{{ $message }}</p>@enderror</div>
                            </div>
                        </details>
                        <div class="flex gap-2 pt-1">
                            @if ($ubahId)<button type="button" wire:click="hapus" wire:confirm="Hapus jadwal pendaftaran ini?" class="btn btn-danger"><x-ikon n="trash" size="15" />Hapus</button>@endif
                            <button type="button" wire:click="tutupForm" class="btn btn-ghost ml-auto">Batal</button>
                            <button class="btn btn-gold"><x-ikon n="check" size="15" />Simpan</button>
                        </div>
                    </form>
                @else
                    <form wire:submit="jalankanIsi" class="space-y-3">
                        <div class="flex items-center gap-2 text-[13px]"><label for="kp-n">Mulai {{ $awal->translatedFormat('F Y') }}, isi</label><input id="kp-n" type="number" min="1" max="24" wire:model="jumlahBulan" class="field !w-20"><span>bulan</span></div>
                        @error('jumlahBulan')<p class="err">{{ $message }}</p>@enderror
                        @foreach ($pola as $j => $x)
                            <div class="flex flex-wrap items-center gap-2 rounded-lg ring-1 ring-inset ring-slate-200 p-2.5 text-[13px]" wire:key="pola{{ $j }}">
                                <label class="flex items-center gap-2 font-semibold text-navy w-full"><input type="checkbox" wire:model="pola.{{ $j }}.aktif" class="rounded border-slate-300 text-navy">{{ ['judul' => 'Pengajuan judul', 'kompre' => 'Kompre', 'ujian' => 'Sempro, Semhas, Sidang'][$j] }}</label>
                                <input type="number" min="1" max="23" wire:model="pola.{{ $j }}.hari" class="field !w-20" aria-label="Jumlah hari kerja"><span>hari kerja</span>
                                <select wire:model="pola.{{ $j }}.posisi" class="field !w-auto" aria-label="Posisi"><option value="awal">pertama tiap bulan</option><option value="akhir">terakhir tiap bulan</option></select>
                                @error("pola.$j.hari")<p class="err w-full">{{ $message }}</p>@enderror
                            </div>
                        @endforeach
                        @can('kelola-pengaturan')
                            <label class="flex items-start gap-2 text-[13px]"><input type="checkbox" wire:model="otomatis" class="mt-0.5 rounded border-slate-300 text-navy"><span>Bila suatu bulan lupa diisi, buka pendaftaran sendiri dengan pola ini</span></label>
                        @endcan
                        <div class="flex gap-2 pt-1"><button type="button" wire:click="tutupForm" class="btn btn-ghost ml-auto">Batal</button><button class="btn btn-gold"><x-ikon n="check" size="15" />Isi kalender</button></div>
                    </form>
                @endif
            </div></div>
        </div>
    @endif
</div>
