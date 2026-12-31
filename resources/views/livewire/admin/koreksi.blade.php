@php
    use App\Enums\{HasilUjian, Jalur, StatusKompre, StatusUjian, TahapSkripsi};
    $formulir = function (string $kunci) { return $this->buka === $kunci; };
@endphp
<div class="flex flex-col gap-3">
    <div class="rounded-xl bg-amber-50 ring-1 ring-inset ring-amber-200 px-3 py-2.5 text-[13px] text-amber-900 flex gap-2">
        <x-ikon n="alert" size="16" class="mt-0.5 shrink-0" />
        <span>Koreksi melewati alur normal (tanpa notifikasi dan tanpa syarat). Pakai hanya untuk membetulkan data yang salah. Setiap perubahan wajib beralasan dan tercatat di <a href="{{ route('admin.log-sistem', ['modul' => 'admin']) }}" wire:navigate class="underline font-semibold">log sistem</a>.</span>
    </div>

    <section class="card">
        <div class="flex flex-wrap gap-2 items-center">
            <div class="field-cari flex-1 min-w-[220px]"><x-ikon n="search" size="15" /><input type="search" wire:model.live.debounce.300ms="cari" wire:keydown="$set('mahasiswaId', null)" placeholder="Cari mahasiswa (nama / NPM)" class="field"></div>
            @if ($m)<button wire:click="$set('mahasiswaId', null)" class="btn btn-ghost"><x-ikon n="x" size="15" />Ganti mahasiswa</button>@endif
        </div>
        @if ($hasil->isNotEmpty())
            <div class="mt-2 divide-y divide-slate-100 rounded-lg ring-1 ring-inset ring-slate-100">
                @foreach ($hasil as $h)
                    <button wire:click="pilih({{ $h->id }})" class="w-full text-left px-3 py-2 hover:bg-slate-50 flex items-center gap-3">
                        <span class="font-mono text-[12px] text-slate-500 w-28 shrink-0">{{ $h->nim }}</span><span class="font-semibold text-navy flex-1 truncate">{{ $h->nama }}</span><span class="chip chip-neutral">{{ $h->status }}</span>
                    </button>
                @endforeach
            </div>
        @elseif ($cari !== '' && ! $m)
            <p class="muted mt-2">Tidak ada mahasiswa yang cocok.</p>
        @endif
    </section>

    @if ($m)
        <div class="flex items-center gap-2 flex-wrap">
            <h2 class="text-lg font-extrabold text-navy">{{ $m->nama }}</h2><span class="font-mono text-[12px] text-slate-500">{{ $m->nim }}</span>
            <span class="chip chip-neutral">{{ $m->status }}</span><span class="muted">· {{ $m->sks_lulus }} SKS</span>
            <a href="{{ route('master.mahasiswa', ['q' => $m->nim]) }}" wire:navigate class="btn btn-ghost btn-sm ml-auto"><x-ikon n="pencil" size="14" />Data master</a>
        </div>

        {{-- Skripsi --}}
        <section class="card">
            <div class="card-head"><span class="card-ikon"><x-ikon n="book" size="16" /></span><div><div class="card-title">Skripsi</div><div class="card-sub">Tahap, jalur, judul</div></div></div>
            @forelse ($m->skripsi as $s)
                <div class="py-2.5 {{ ! $loop->first ? 'border-t border-slate-100' : '' }}">
                    <div class="flex flex-wrap items-start gap-2">
                        <div class="min-w-0 flex-1">
                            <div class="font-semibold text-navy leading-snug">{{ $s->judul }}</div>
                            <div class="text-[12.5px] text-slate-500 mt-0.5 flex flex-wrap gap-x-2">
                                <span class="chip {{ $s->aktif ? 'chip-ok' : 'chip-neutral' }}">{{ $s->aktif ? 'Aktif' : 'Tidak aktif' }}</span>
                                <span>{{ $s->jalur->label() }}</span><span>· Tahap {{ $s->tahap->label() }}</span>
                                <span>· {{ $s->pembimbingAktif->map(fn ($p) => strtoupper($p->peran).' '.$p->dosen->nama)->join(', ') }}</span>
                            </div>
                        </div>
                        <button wire:click="ubah('skripsi', {{ $s->id }})" class="btn btn-ghost btn-sm"><x-ikon n="pencil" size="14" />Koreksi</button>
                    </div>
                    @if ($formulir("skripsi:{$s->id}"))
                        <form wire:submit="simpan" class="mt-2 rounded-lg bg-slate-50 ring-1 ring-inset ring-slate-200 p-3 grid gap-3 sm:grid-cols-3">
                            <div class="sm:col-span-3"><label class="label">Judul</label><textarea wire:model="isian.judul" rows="2" class="field"></textarea>@error('isian.judul')<p class="err">{{ $message }}</p>@enderror</div>
                            <div><label class="label">Jalur</label><select wire:model="isian.jalur" class="field">@foreach (Jalur::cases() as $c)<option value="{{ $c->value }}">{{ $c->label() }}</option>@endforeach</select></div>
                            <div><label class="label">Tahap</label><select wire:model="isian.tahap" class="field">@foreach (TahapSkripsi::cases() as $c)<option value="{{ $c->value }}">{{ $c->label() }}</option>@endforeach</select></div>
                            <label class="flex items-center gap-2 sm:pt-6 text-[13px]"><input type="checkbox" wire:model="isian.aktif" class="cek">Skripsi aktif</label>
                            @include('livewire.admin.partials.alasan')
                        </form>
                    @endif

                    {{-- Ujian skripsi ini --}}
                    @if ($s->ujian->isNotEmpty())
                        <div class="mt-2 rounded-lg ring-1 ring-inset ring-slate-100 overflow-hidden">
                            <table class="tbl tbl-r">
                                <thead><tr><th>Ujian</th><th>Periode</th><th>Jadwal</th><th>Status</th><th>Hasil</th><th></th></tr></thead>
                                <tbody>
                                @foreach ($s->ujian->sortByDesc('id') as $u)
                                    <tr>
                                        <td data-label="Ujian" class="font-semibold">{{ $u->judulLengkap() }}</td>
                                        <td data-label="Periode">{{ $u->periode?->label() ?? '-' }}</td>
                                        <td data-label="Jadwal" class="whitespace-nowrap">{{ $u->jadwal_mulai?->translatedFormat('j M Y H.i') ?? '-' }}</td>
                                        <td data-label="Status"><span class="chip chip-neutral">{{ $u->status->label() }}</span></td>
                                        <td data-label="Hasil">{{ $u->hasil?->label() ?? '-' }}</td>
                                        <td class="td-aksi"><button wire:click="ubah('ujian', {{ $u->id }})" class="btn btn-ghost btn-sm"><x-ikon n="pencil" size="14" />Koreksi</button></td>
                                    </tr>
                                    @if ($formulir("ujian:{$u->id}"))
                                        <tr><td colspan="6" class="!p-0">
                                            <form wire:submit="simpan" class="bg-slate-50 p-3 grid gap-3 sm:grid-cols-4">
                                                <div><label class="label">Status</label><select wire:model="isian.status" class="field">@foreach (StatusUjian::cases() as $c)<option value="{{ $c->value }}">{{ $c->label() }}</option>@endforeach</select></div>
                                                <div><label class="label">Hasil</label><select wire:model="isian.hasil" class="field"><option value="">Belum ada</option>@foreach (HasilUjian::cases() as $c)<option value="{{ $c->value }}">{{ $c->label() }}</option>@endforeach</select></div>
                                                <div><label class="label">Jadwal</label><input type="datetime-local" wire:model="isian.jadwal" class="field"></div>
                                                <div><label class="label">Ruang</label><input wire:model="isian.ruang" class="field"></div>
                                                <p class="sm:col-span-4 text-[12px] text-slate-500">Contoh: buka kunci hasil = status Berlangsung + hasil kosong; batalkan gugur = status Diajukan.</p>
                                                @include('livewire.admin.partials.alasan', ['kolom' => 'sm:col-span-4'])
                                            </form>
                                        </td></tr>
                                    @endif
                                @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            @empty
                <p class="muted">Belum ada skripsi.</p>
            @endforelse
        </section>

        {{-- Kompre --}}
        <section class="card">
            <div class="card-head"><span class="card-ikon"><x-ikon n="clipboard" size="16" /></span><div><div class="card-title">Ujian Kompre</div><div class="card-sub">Status dan nilai</div></div></div>
            @if ($m->kompre->isNotEmpty())
                <table class="tbl tbl-r">
                    <thead><tr><th>Periode</th><th>Status</th><th>Klaster 1</th><th>Klaster 2</th><th>Akhir</th><th></th></tr></thead>
                    <tbody>
                    @foreach ($m->kompre->sortByDesc('id') as $k)
                        <tr>
                            <td data-label="Periode" class="font-semibold">{{ $k->periode?->label() ?? '-' }}</td>
                            <td data-label="Status"><span class="chip chip-neutral">{{ $k->status->label() }}</span></td>
                            <td data-label="Klaster 1" class="tabular-nums">{{ $k->nilai_klaster1 ?? '-' }}</td>
                            <td data-label="Klaster 2" class="tabular-nums">{{ $k->nilai_klaster2 ?? '-' }}</td>
                            <td data-label="Akhir" class="tabular-nums font-semibold">{{ $k->nilai_akhir ?? '-' }}</td>
                            <td class="td-aksi"><button wire:click="ubah('kompre', {{ $k->id }})" class="btn btn-ghost btn-sm"><x-ikon n="pencil" size="14" />Koreksi</button></td>
                        </tr>
                        @if ($formulir("kompre:{$k->id}"))
                            <tr><td colspan="6" class="!p-0">
                                <form wire:submit="simpan" class="bg-slate-50 p-3 grid gap-3 sm:grid-cols-4">
                                    <div><label class="label">Status</label><select wire:model="isian.status" class="field">@foreach (StatusKompre::cases() as $c)<option value="{{ $c->value }}">{{ $c->label() }}</option>@endforeach</select></div>
                                    @foreach (['nilai_klaster1' => 'Klaster 1', 'nilai_klaster2' => 'Klaster 2', 'nilai_akhir' => 'Nilai akhir'] as $f => $l)
                                        <div><label class="label">{{ $l }}</label><input type="number" step="0.01" min="0" max="100" wire:model="isian.{{ $f }}" class="field">@error("isian.$f")<p class="err">{{ $message }}</p>@enderror</div>
                                    @endforeach
                                    @include('livewire.admin.partials.alasan', ['kolom' => 'sm:col-span-4'])
                                </form>
                            </td></tr>
                        @endif
                    @endforeach
                    </tbody>
                </table>
            @else
                <p class="muted">Belum pernah mendaftar Kompre.</p>
            @endif
        </section>

        @if ($log->isNotEmpty())
            <section class="card">
                <div class="card-head"><span class="card-ikon"><x-ikon n="clock" size="16" /></span><div><div class="card-title">Riwayat koreksi mahasiswa ini</div></div></div>
                @include('livewire.admin.partials.daftar-log', ['log' => $log])
            </section>
        @endif
    @endif
</div>
