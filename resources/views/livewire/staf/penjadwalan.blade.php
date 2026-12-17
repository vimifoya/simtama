@php
    $kelas = ['hijau' => 'bg-emerald-50 ring-emerald-300 hover:bg-emerald-100 text-emerald-800', 'kuning' => 'bg-amber-50 ring-amber-300 hover:bg-amber-100 text-amber-800',
        'merah' => 'bg-rose-50 ring-rose-200 text-rose-700 cursor-not-allowed', 'abu' => 'bg-slate-100 ring-slate-200 text-slate-400 cursor-not-allowed'];
    $singkat = fn ($r) => \Illuminate\Support\Str::of($r)->replace(['Ruang ', 'Ruangan '], '')->limit(18);
@endphp
<div class="flex flex-col gap-3">
    <x-kepala sub="{{ $p ? 'Masa pelaksanaan '.$masa.'. Pilih kartu, lalu ketuk slot berwarna. Semua penempatan berupa draf sampai diterbitkan.' : 'Belum ada periode seminar.' }}">
        <div class="flex rounded-lg ring-1 ring-slate-200 bg-white p-0.5 text-[13px]">
            <button type="button" wire:click="keDaftar" class="px-3 py-1 rounded-md text-slate-500 hover:text-navy">Daftar</button>
            <span class="px-3 py-1 rounded-md bg-navy text-white font-semibold">Papan</span>
        </div>
        <select wire:model.live="periode" class="field !w-auto">
            @foreach ($daftarPeriode as $dp)<option value="{{ $dp->id }}">{{ $dp->label() }}</option>@endforeach
        </select>
        <details class="relative">
            <summary class="btn btn-ghost list-none [&::-webkit-details-marker]:hidden cursor-pointer"><x-ikon n="printer" size="15" />Cetak / ekspor</summary>
            <form method="GET" action="{{ route('kelola.jadwal.cetak') }}" target="_blank" class="absolute right-0 z-30 mt-1 w-72 card !p-3 shadow-lg flex flex-col gap-2 text-[13px]">
                <input type="hidden" name="periode" value="{{ $periode }}">
                <label class="label !mb-0">Bentuk</label>
                <select name="per" class="field"><option value="semua">Satu periode</option><option value="hari">Per hari (tempel di papan)</option><option value="dosen">Per dosen (lampiran undangan)</option></select>
                <select name="dosen" class="field"><option value="">Dosen (untuk per dosen)</option>@foreach (\App\Models\Dosen::query()->orderBy('nama')->get(['id', 'nama']) as $dd)<option value="{{ $dd->id }}">{{ $dd->nama }}</option>@endforeach</select>
                <select name="jenis" class="field"><option value="">Semua jenis</option>@foreach (\App\Enums\JenisUjian::cases() as $j)<option value="{{ $j->value }}">{{ $j->label() }}</option>@endforeach</select>
                <div class="grid grid-cols-2 gap-1.5"><input type="date" name="dari" class="field" title="Dari"><input type="date" name="sampai" class="field" title="Sampai"></div>
                <div class="flex gap-2"><button class="btn btn-sm flex-1"><x-ikon n="printer" size="14" />PDF</button><button formaction="{{ route('kelola.jadwal.ekspor') }}" class="btn btn-ghost btn-sm flex-1"><x-ikon n="download" size="14" />Excel (CSV)</button></div>
                <p class="text-[11.5px] text-slate-400">Hanya jadwal yang sudah terbit.</p>
            </form>
        </details>
        <a href="{{ route('kelola.kesediaan', ['periode' => $periode]) }}" wire:navigate class="btn btn-ghost"><x-ikon n="user-check" size="15" />Kesediaan dosen</a>
    </x-kepala>

    @error('papan')<div class="rounded-lg bg-rose-50 ring-1 ring-inset ring-rose-200 px-3 py-2 text-[13px] text-rose-800">{{ $message }}</div>@enderror
    @foreach ($errors->get('papan') as $i => $m)@if ($i > 0)<div class="rounded-lg bg-rose-50 px-3 py-1.5 text-[12.5px] text-rose-800">{{ $m }}</div>@endif @endforeach

    <div class="grid gap-3 lg:grid-cols-[280px_minmax(0,1fr)] items-start">
        {{-- Kartu siap dijadwalkan --}}
        <aside class="card !p-3 lg:sticky lg:top-3">
            <div class="flex items-center gap-2 mb-2">
                <h2 class="card-title">Siap dijadwalkan</h2>
                <span class="chip chip-navy ml-auto tabular-nums">{{ $siap->count() }}</span>
            </div>
            @if ($siap->whereNull('draf_mulai')->isNotEmpty())
                <button wire:click="susun" wire:loading.attr="disabled" class="btn btn-soft btn-sm w-full mb-2"><x-ikon n="sparkles" size="14" />Susun otomatis</button>
            @endif
            <ul class="flex flex-col gap-1.5 max-h-[60vh] overflow-auto">
                @forelse ($siap as $u)
                    @php $m = $u->skripsi->mahasiswa; @endphp
                    <li wire:key="k{{ $u->id }}" @class(['rounded-lg ring-1 ring-inset p-2 text-[12.5px] transition', 'ring-navy bg-navy-50' => $pilih === $u->id, 'ring-slate-200 bg-white' => $pilih !== $u->id])>
                        <div class="flex items-start gap-2">
                            @if ($u->draf_mulai)<input type="checkbox" value="{{ $u->id }}" wire:model.live="terbit" class="cek mt-0.5" aria-label="Pilih untuk diterbitkan">@endif
                            <button type="button" wire:click="pilihKartu({{ $u->id }})" class="min-w-0 flex-1 text-left">
                                <span class="font-semibold text-slate-800 block truncate">{{ $m->nama }}</span>
                                <span class="text-slate-500">{{ $u->jenis->singkat() }} · <span class="font-mono">{{ $m->nim }}</span>@if ($u->ditunda_at) · <span class="text-amber-700">ditunda</span>@endif</span>
                                <span class="block text-[11.5px] text-slate-400 truncate">{{ $u->dosen->map(fn ($d) => $d->dosen->nama)->implode(', ') }}</span>
                            </button>
                        </div>
                        @if ($u->draf_mulai)
                            <div class="mt-1.5 flex items-center gap-1.5 text-[11.5px]">
                                <span class="chip chip-warn">Draf · {{ $u->draf_mulai->translatedFormat('D j M H:i') }} · {{ $singkat($u->draf_ruang) }}</span>
                                <button wire:click="lepas({{ $u->id }})" class="ml-auto text-slate-400 hover:text-rose-600" aria-label="Lepas"><x-ikon n="x" size="13" /></button>
                            </div>
                        @endif
                    </li>
                @empty
                    <li><x-kosong ikon="calendar" judul="Tidak ada yang menunggu jadwal" class="!py-5" /></li>
                @endforelse
            </ul>
            @if ($jumlahDraf)
                <div class="mt-2 pt-2 border-t border-slate-100 flex flex-wrap items-center gap-2">
                    <button type="button" wire:click="pilihSemua" class="text-[12px] text-navy-500 hover:underline">{{ count($terbit) === $jumlahDraf ? 'Batal pilih' : 'Pilih semua draf' }}</button>
                    <button wire:click="terbitkan" wire:confirm="Terbitkan {{ count($terbit) }} jadwal? Mahasiswa dan dosen langsung diberi tahu." class="btn btn-gold btn-sm ml-auto" @disabled(! $terbit)><x-ikon n="send" size="14" />Terbitkan ({{ count($terbit) }})</button>
                </div>
            @endif
        </aside>

        <section class="card !p-3 min-w-0">
            <div class="flex flex-wrap items-center gap-2 mb-2">
                <button wire:click="geser(-1)" class="btn btn-ghost btn-icon" aria-label="Sebelumnya"><x-ikon n="chevron-down" size="16" class="rotate-90" /></button>
                <span class="font-semibold text-navy text-[13.5px]">{{ $hari->first()->translatedFormat('j M') }} – {{ $hari->last()->translatedFormat('j M Y') }}</span>
                <button wire:click="geser(1)" class="btn btn-ghost btn-icon" aria-label="Berikutnya"><x-ikon n="chevron-right" size="16" /></button>
                @if ($terpilih)
                    <span class="chip chip-navy ml-auto">Menempatkan: {{ $terpilih->skripsi->mahasiswa->nama }}</span>
                @endif
                <div class="w-full flex flex-wrap gap-x-3 gap-y-1 text-[11.5px] text-slate-500">
                    <span class="flex items-center gap-1"><span class="w-3 h-3 rounded bg-emerald-200"></span>Semua bisa</span>
                    <span class="flex items-center gap-1"><span class="w-3 h-3 rounded bg-amber-200"></span>Kuorum {{ pengaturan('ujian.kuorum_luring') }}/4 atau naskah mepet</span>
                    <span class="flex items-center gap-1"><span class="w-3 h-3 rounded bg-rose-200"></span>Bentrok</span>
                    <span class="flex items-center gap-1"><span class="w-3 h-3 rounded bg-slate-200"></span>Libur/lewat</span>
                    <span>Durasi {{ $durasi }} menit</span>
                </div>
            </div>

            {{-- Grid (layar lebar) --}}
            <div class="hidden md:block overflow-x-auto">
                <table class="w-full border-separate border-spacing-1 text-[12px]">
                    <thead><tr><th class="w-14"></th>@foreach ($hari as $h)<th class="font-semibold text-slate-600 text-center pb-1">{{ $h->translatedFormat('D') }}<span class="block text-[11px] font-normal text-slate-400">{{ $h->translatedFormat('j M') }}</span></th>@endforeach</tr></thead>
                    <tbody>
                    @foreach ($jamSlot as $j)
                        <tr>
                            <td class="text-right pr-1 align-top font-semibold text-slate-500 tabular-nums pt-1.5">{{ $j }}</td>
                            @foreach ($hari as $h)
                                @php $tg = $h->toDateString(); @endphp
                                <td class="align-top">
                                    <div class="flex flex-col gap-1">
                                        @foreach ($ruang as $r)
                                            @php $ada = $isi[$tg][$j][$r] ?? null; $w = $warna[$tg][$j][$r] ?? null; @endphp
                                            @if ($ada)
                                                @if ($ada['draf'])
                                                    <button type="button" wire:click="lepas({{ $ada['u']->id }})" title="Draf · klik untuk melepas" class="rounded-md px-1.5 py-1 text-left ring-1 ring-dashed ring-amber-400 bg-amber-50 text-amber-900 truncate">
                                                        <span class="font-semibold">{{ \Illuminate\Support\Str::limit($ada['u']->skripsi->mahasiswa->nama, 16) }}</span> <span class="opacity-70">{{ $ada['u']->jenis->singkat() }}</span>
                                                        <span class="block text-[10.5px] opacity-70">{{ $singkat($r) }} · draf</span>
                                                    </button>
                                                @else
                                                    <button type="button" wire:click="bukaUbah({{ $ada['u']->id }})" title="Terbit · klik untuk mengubah" class="rounded-md px-1.5 py-1 text-left bg-navy text-white truncate">
                                                        <span class="font-semibold">{{ \Illuminate\Support\Str::limit($ada['u']->skripsi->mahasiswa->nama, 16) }}</span> <span class="text-gold">{{ $ada['u']->jenis->singkat() }}</span>
                                                        <span class="block text-[10.5px] opacity-70">{{ $singkat($r) }}{{ $ada['u']->diubah_at ? ' · diubah' : '' }}</span>
                                                    </button>
                                                @endif
                                            @elseif ($w)
                                                <button type="button" @if (in_array($w['warna'], ['hijau', 'kuning'], true)) wire:click="tempatkan('{{ $tg }}', '{{ $j }}', @js($r))" @else disabled @endif
                                                    title="{{ $r }}{{ $w['alasan'] ? ': '.implode('; ', $w['alasan']) : '' }}"
                                                    class="rounded-md px-1.5 py-1 ring-1 ring-inset text-left truncate {{ $kelas[$w['warna']] }}">
                                                    {{ $singkat($r) }}<span class="block text-[10.5px] opacity-80 truncate">{{ $w['alasan'][0] ?? 'Semua bisa' }}</span>
                                                </button>
                                            @else
                                                <div class="rounded-md px-1.5 py-1 ring-1 ring-inset ring-slate-100 text-slate-300 truncate">{{ $singkat($r) }}</div>
                                            @endif
                                        @endforeach
                                    </div>
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>

            {{-- Daftar per hari (HP) --}}
            <div class="md:hidden flex flex-col gap-3">
                @foreach ($hari as $h)
                    @php $tg = $h->toDateString(); @endphp
                    <div>
                        <div class="eyebrow mb-1">{{ $h->translatedFormat('l, j M') }}</div>
                        <div class="flex flex-col gap-1">
                            @foreach ($jamSlot as $j)
                                @foreach ($ruang as $r)
                                    @php $ada = $isi[$tg][$j][$r] ?? null; $w = $warna[$tg][$j][$r] ?? null; @endphp
                                    @if ($ada || $w)
                                        <div class="flex items-center gap-2 text-[12.5px]">
                                            <span class="w-11 font-semibold tabular-nums text-slate-500">{{ $j }}</span>
                                            @if ($ada)
                                                <button type="button" wire:click="{{ $ada['draf'] ? 'lepas' : 'bukaUbah' }}({{ $ada['u']->id }})" @class(['flex-1 rounded-md px-2 py-1.5 text-left truncate', 'bg-navy text-white' => ! $ada['draf'], 'bg-amber-50 ring-1 ring-dashed ring-amber-400 text-amber-900' => $ada['draf']])>
                                                    {{ $ada['u']->skripsi->mahasiswa->nama }} · {{ $ada['u']->jenis->singkat() }} · {{ $singkat($r) }}{{ $ada['draf'] ? ' · draf' : '' }}
                                                </button>
                                            @else
                                                <button type="button" @if (in_array($w['warna'], ['hijau', 'kuning'], true)) wire:click="tempatkan('{{ $tg }}', '{{ $j }}', @js($r))" @else disabled @endif class="flex-1 rounded-md px-2 py-1.5 ring-1 ring-inset text-left truncate {{ $kelas[$w['warna']] }}">
                                                    {{ $singkat($r) }} · {{ $w['alasan'][0] ?? 'Semua bisa' }}
                                                </button>
                                            @endif
                                        </div>
                                    @endif
                                @endforeach
                            @endforeach
                            @if (! isset($isi[$tg]) && ! $terpilih)<p class="muted">Belum ada jadwal. Pilih kartu untuk melihat slot.</p>@endif
                        </div>
                    </div>
                @endforeach
            </div>
        </section>
    </div>

    {{-- Panel ubah jadwal --}}
    @if ($diubah)
        @php $m = $diubah->skripsi->mahasiswa; @endphp
        <div class="fixed inset-0 z-40 bg-navy/40 flex items-end sm:items-center justify-center p-0 sm:p-4" wire:key="ubah{{ $diubah->id }}">
            <section class="card w-full sm:max-w-2xl max-h-[92vh] overflow-auto !rounded-b-none sm:!rounded-2xl">
                <div class="flex items-start gap-2">
                    <div class="min-w-0 flex-1">
                        <h2 class="card-title">Ubah jadwal · {{ $m->nama }}</h2>
                        <p class="card-sub">{{ $diubah->jenis->label() }} · {{ $diubah->jadwal_mulai?->translatedFormat('l, j F Y H:i') }} · {{ $diubah->ruang }}</p>
                    </div>
                    <button wire:click="tutupUbah" class="btn btn-ghost btn-icon" aria-label="Tutup"><x-ikon n="x" size="16" /></button>
                </div>

                <div class="mt-3 grid gap-1.5 sm:grid-cols-2">
                    @foreach (['pindah' => ['calendar', 'Pindah waktu / ruang'], 'daring' => ['send', 'Ubah ke daring / hibrid'], 'tetap' => ['users', 'Tetap jalan, dosen berhalangan'], 'tunda' => ['clock', 'Tunda (jadwal menyusul)']] as $k => [$ik, $lbl])
                        <label class="pilihan"><input type="radio" wire:model.live="tindakan" value="{{ $k }}" class="text-navy focus:ring-navy-600"><x-ikon n="{{ $ik }}" size="14" />{{ $lbl }}</label>
                    @endforeach
                </div>
                @can('putuskan-judul')
                    <p class="mt-2 text-[12px] text-slate-500">Ganti penguji: <a href="{{ route('koord.penguji') }}" class="text-navy-500 hover:underline" wire:navigate>halaman Penetapan penguji</a> (memakai saran penguji).</p>
                @else
                    <p class="mt-2 text-[12px] text-slate-500">Ganti penguji dilakukan Koordinator Skripsi di halaman Penetapan penguji.</p>
                @endcan

                <div class="mt-3">
                    @if ($tindakan === 'pindah')
                        @if ($alternatif)
                            <div class="eyebrow mb-1">Slot hijau terdekat</div>
                            <div class="flex flex-wrap gap-1.5 mb-2">
                                @foreach ($alternatif as $a)
                                    <button type="button" wire:click="pakaiAlternatif('{{ $a['mulai']->toDateTimeString() }}', @js($a['ruang']))" class="chip chip-ok hover:ring-emerald-400">{{ $a['mulai']->translatedFormat('D j M H:i') }} · {{ $singkat($a['ruang']) }}</button>
                                @endforeach
                            </div>
                        @endif
                        <div class="grid gap-2 sm:grid-cols-2">
                            <div><label class="label">Waktu baru</label><input type="datetime-local" wire:model.live.debounce.500ms="jadwalBaru" step="900" class="field">@error('jadwalBaru')<p class="err">{{ $message }}</p>@enderror</div>
                            <div><label class="label">Ruang</label><select wire:model="ruangBaru" class="field">@foreach ($ruang as $r)<option value="{{ $r }}">{{ $r }}</option>@endforeach</select>@error('ruangBaru')<p class="err">{{ $message }}</p>@enderror</div>
                        </div>
                        @if ($lewatNaskah)
                            <div class="mt-2 rounded-lg bg-amber-50 ring-1 ring-inset ring-amber-200 px-3 py-2 text-[12.5px] text-amber-900">
                                Jadwal baru kurang dari H-{{ pengaturan('ujian.naskah_hari') }} hari kerja; naskah fisik mungkin belum sempat diserahkan.
                                <label class="flex items-center gap-2 mt-1 font-semibold"><input type="checkbox" wire:model="paksa" class="cek">Tetap lanjut (tercatat)</label>
                            </div>
                        @endif
                        @error('naskah')<p class="err">{{ $message }}</p>@enderror
                    @elseif ($tindakan === 'daring')
                        <div class="grid gap-2 sm:grid-cols-[140px_1fr]">
                            <div><label class="label">Bentuk</label><select wire:model="modeDaring" class="field"><option value="hibrid">Hibrid</option><option value="daring">Daring</option></select></div>
                            <div><label class="label">Tautan rapat</label><input wire:model="tautan" class="field" placeholder="https://">@error('tautan')<p class="err">{{ $message }}</p>@enderror</div>
                        </div>
                    @elseif ($tindakan === 'tetap')
                        <label class="label">Dosen berhalangan</label>
                        <div class="grid gap-1 sm:grid-cols-2">
                            @foreach ($diubah->dosen as $d)
                                <label class="flex items-center gap-2 text-[13px]"><input type="checkbox" value="{{ $d->dosen_id }}" wire:model="berhalangan" class="cek">{{ $d->dosen->nama }} <span class="text-slate-400 text-[11.5px]">{{ $d->peranLabel() }}</span></label>
                            @endforeach
                        </div>
                        @error('berhalangan')<p class="err">{{ $message }}</p>@enderror
                    @else
                        <p class="text-[13px] text-slate-600">Seminar kembali ke daftar "Siap dijadwalkan" tanpa tanggal; jadwal baru diterbitkan kemudian.</p>
                    @endif
                </div>

                <div class="mt-3"><label class="label">Alasan perubahan</label><textarea wire:model="alasan" rows="2" class="field" placeholder="Disampaikan ke mahasiswa dan semua dosen"></textarea>@error('alasan')<p class="err">{{ $message }}</p>@enderror</div>
                <div class="mt-3 flex flex-wrap gap-2">
                    <button wire:click="simpanUbah" wire:loading.attr="disabled" class="btn"><x-ikon n="send" size="15" />Simpan & kabari</button>
                    <button type="button" wire:click="tutupUbah" class="btn btn-ghost">Batal</button>
                </div>

                @if ($diubah->riwayatJadwal->isNotEmpty())
                    <div class="mt-4 pt-3 border-t border-slate-100">
                        <div class="eyebrow mb-1">Riwayat jadwal</div>
                        <ul class="text-[12.5px] divide-y divide-slate-100">
                            @foreach ($diubah->riwayatJadwal as $r)
                                <li class="py-1.5">
                                    <span class="font-semibold text-navy">{{ $r->label() }}</span>
                                    <span class="text-slate-500">· {{ $r->created_at->translatedFormat('j M Y H:i') }} · {{ $r->pengubah?->name }}</span>
                                    @if ($r->mulai_baru || $r->mulai_lama)<div class="text-slate-600">{{ $r->mulai_lama?->translatedFormat('D j M H:i') ?? '—' }} → {{ $r->mulai_baru?->translatedFormat('D j M H:i') ?? 'ditunda' }}</div>@endif
                                    @if ($r->alasan)<div class="text-slate-500">Alasan: {{ $r->alasan }}</div>@endif
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </section>
        </div>
    @endif
</div>
