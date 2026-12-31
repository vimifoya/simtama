@php use App\Enums\StatusUjian as S; @endphp
<div class="flex flex-col gap-3">
    <x-kepala>
        <div class="flex flex-wrap gap-2 w-full items-center">
            <select wire:model.live="periode" class="field !w-auto min-w-[170px] font-semibold text-navy" aria-label="Periode">
                @foreach ($daftarPeriode as $p)
                    <option value="{{ $p->id }}">Periode {{ $p->label() }}</option>
                @endforeach
                <option value="0">Semua periode</option>
            </select>
            <div class="field-cari flex-1 min-w-[160px] sm:max-w-xs"><x-ikon n="search" size="15" /><input type="search" wire:model.live.debounce.300ms="cari" placeholder="Cari nama / NPM" class="field"></div>
            <div class="flex rounded-lg ring-1 ring-slate-200 bg-white p-0.5 text-[13px] sm:ml-auto">
                <span class="px-3 py-1 rounded-md bg-navy text-white font-semibold">Daftar</span>
                <a href="{{ route('kelola.jadwal', ['mode' => 'papan', 'periode' => $periode ?: null]) }}" wire:navigate class="px-3 py-1 rounded-md text-slate-500 hover:text-navy">Papan</a>
            </div>
            <a href="{{ route('pengaturan.syarat') }}" wire:navigate class="btn btn-ghost"><x-ikon n="sliders" size="15" />Syarat & ruang</a>
        </div>
    </x-kepala>

    <livewire:staf.buka-darurat jenis="ujian" />

    @if ($periodeAktif)
        <p class="muted -mt-1 flex flex-wrap items-center gap-1.5"><x-ikon n="calendar" size="14" class="text-navy-300" />Pendaftaran Sempro/Semhas/Sidang {{ $periodeAktif->rentang() }}
            @if ($periodeAktif->dibuka())<span class="chip chip-ok"><span class="dot"></span>Sedang dibuka</span>@elseif (today()->gt($periodeAktif->tutup))<span class="chip chip-neutral">Ditutup · silakan jadwalkan</span>@else<span class="chip chip-warn">Belum dibuka</span>@endif
        </p>
    @endif

    <div class="flex gap-1.5 overflow-x-auto -mx-4 px-4 md:mx-0 md:px-0 pb-0.5">
        <button wire:click="$set('status', '')" @class(['tab shrink-0', 'tab-on' => $status === ''])>Semua <span class="ml-1 opacity-70 tabular-nums">{{ $hitung->sum() }}</span></button>
        @foreach (S::cases() as $s)
            @if (($hitung[$s->value] ?? 0) > 0 || in_array($s, [S::Diajukan, S::PengujiDitetapkan, S::Dijadwalkan], true))
                <button wire:click="$set('status', '{{ $s->value }}')" @class(['tab shrink-0', 'tab-on' => $status === $s->value])>{{ $s->label() }} <span class="ml-1 opacity-70 tabular-nums">{{ $hitung[$s->value] ?? 0 }}</span></button>
            @endif
        @endforeach
    </div>

    @if ($terpilih)
        @php $m = $terpilih->skripsi->mahasiswa; @endphp
        <div class="form-card" wire:key="panel-{{ $aksi }}-{{ $terpilih->id }}" x-init="$el.scrollIntoView({behavior: 'smooth', block: 'nearest'})">
            <div class="flex items-start gap-2.5 mb-3">
                <span class="card-ikon !bg-gold-50 !text-gold-700 !ring-gold/30"><x-ikon :n="$aksi === 'periksa' ? 'clipboard' : 'calendar'" size="16" /></span>
                <div class="flex-1 min-w-0">
                    <h2 class="card-title">{{ $aksi === 'periksa' ? 'Periksa berkas' : 'Jadwal' }} · {{ $m->nama }}</h2>
                    <p class="card-sub"><span class="font-mono">{{ $m->nim }}</span> · {{ $terpilih->judulLengkap() }} · {{ $terpilih->jalur->label() }} · {{ $terpilih->sks_saat_daftar }} SKS</p>
                </div>
                <button type="button" wire:click="tutup" class="btn btn-ghost btn-icon" aria-label="Tutup"><x-ikon n="x" size="16" /></button>
            </div>

            @if ($aksi === 'periksa')
                @if ($terpilih->jenis === \App\Enums\JenisUjian::Sidang)
                    @php $loaS = $terpilih->jalur === \App\Enums\Jalur::Publikasi ? app(\App\Services\LayananArtikel::class)->diterima($terpilih->skripsi)?->load('loa') : null; @endphp
                    <div class="mb-2 flex flex-wrap gap-1.5 text-[12px]">
                        <span class="chip chip-neutral">TOEFL {{ $terpilih->skor_toefl ?? '—' }}</span>
                        <span class="chip chip-neutral">Turnitin {{ $terpilih->persen_turnitin !== null ? rtrim(rtrim(number_format((float) $terpilih->persen_turnitin, 2, ',', ''), '0'), ',').'%' : '—' }}</span>
                        @if ($loaS)<span class="chip chip-ok">LoA · {{ $loaS->venue }} ({{ $loaS->peringkatLabel() }})</span>@if ($loaS->loa)<a href="{{ route('berkas.show', [$loaS->loa, 'lihat' => 1]) }}" class="link self-center">lihat LoA</a>@endif @endif
                    </div>
                @endif
                <ul class="divide-y divide-slate-100 rounded-lg ring-1 ring-slate-200">
                    @foreach ($terpilih->berkas->sortBy(fn ($b) => [$b->persyaratan->urutan, $b->persyaratan_id]) as $b)
                        <li wire:key="b{{ $b->id }}" class="px-3 py-1.5 flex flex-wrap items-center gap-x-3 gap-y-1" x-data="{ tolak: {{ $b->status === 'ditolak' || $errors->has('catatan.'.$b->id) ? 'true' : 'false' }} }">
                            <div class="min-w-0 flex-1 basis-[220px]">
                                <div class="text-[13px] font-semibold text-slate-800 flex flex-wrap items-center gap-1.5">{{ $b->persyaratan->nama }}
                                    @if ($b->persyaratan->ttd_basah)<span class="chip chip-warn !py-0">cek asli TTD basah</span>@endif</div>
                                @if ($b->berkas)
                                    <a href="{{ route('berkas.show', [$b->berkas, 'lihat' => 1]) }}" class="text-[12px] link truncate inline-block max-w-full">{{ $b->berkas->nama_asli }} · {{ $b->berkas->ukuranTerbaca() }}</a>
                                @endif
                            </div>
                            <div class="flex items-center gap-1">
                                <button wire:click="tandai({{ $b->id }}, 'valid')" x-on:click="tolak = false" @class(['btn btn-sm', 'btn-ghost' => $b->status !== 'valid', '!bg-emerald-600 !text-white' => $b->status === 'valid']) @disabled($terpilih->status !== S::Diajukan)><x-ikon n="check" size="14" />Valid</button>
                                <button type="button" x-on:click="tolak = true; $nextTick(() => $refs.c{{ $b->id }}.focus())" @class(['btn btn-sm', 'btn-ghost' => $b->status !== 'ditolak', '!bg-rose-600 !text-white' => $b->status === 'ditolak']) @disabled($terpilih->status !== S::Diajukan)><x-ikon n="x" size="14" />Tolak</button>
                            </div>
                            @if ($terpilih->status === S::Diajukan)
                                <form x-show="tolak" x-cloak wire:submit="tandai({{ $b->id }}, 'ditolak')" class="w-full flex gap-1.5">
                                    <input x-ref="c{{ $b->id }}" wire:model="catatan.{{ $b->id }}" class="field !h-8" placeholder="Alasan penolakan untuk mahasiswa">
                                    <button class="btn btn-sm !bg-rose-600 shrink-0">Simpan</button>
                                </form>
                            @elseif ($b->status === 'ditolak')
                                <p class="w-full text-[12px] text-rose-700">{{ $b->catatan }}</p>
                            @endif
                            @error('catatan.'.$b->id)<p class="err w-full">{{ $message }}</p>@enderror
                        </li>
                    @endforeach
                </ul>
                @php $sisa = $terpilih->berkas->where('status', 'menunggu')->count(); @endphp
                @error('verifikasi')<p class="err mt-2">{{ $message }}</p>@enderror
                <div class="flex flex-wrap items-center gap-2 mt-3 pt-3 border-t border-slate-100">
                    <span class="muted">{{ $sisa ? $sisa.' berkas belum diperiksa' : 'Semua berkas sudah diperiksa' }}</span>
                    @if ($sisa && $terpilih->status === S::Diajukan)<button wire:click="validSisa" class="btn btn-ghost btn-sm"><x-ikon n="check" size="14" />Tandai sisanya valid</button>@endif
                    <button wire:click="selesai" class="btn ml-auto" @disabled($sisa > 0 || $terpilih->status !== S::Diajukan)><x-ikon n="check-circle" size="15" />Selesai memeriksa</button>
                </div>
            @else
                <div class="grid gap-3 sm:grid-cols-3">
                    <div><label class="label">Waktu mulai</label><input type="datetime-local" wire:model.live.debounce.400ms="jadwal" class="field" step="900"><p class="text-[11.5px] text-slate-400 mt-1">Durasi {{ $durasi }} menit</p>@error('jadwal')<p class="err">{{ $message }}</p>@enderror</div>
                    <div><label class="label">Ruang</label>
                        <select wire:model.live="ruang" class="field">
                            <option value="">Pilih ruang</option>
                            @foreach ($ruangList as $r)<option value="{{ $r }}">{{ $r }}</option>@endforeach
                        </select>
                        @if (! $ruangList)<p class="text-[11.5px] text-amber-700 mt-1">Daftar ruang masih kosong. Isi di <a href="{{ route('pengaturan.syarat') }}" class="underline">Syarat & ruang</a>.</p>@endif
                        @error('ruang')<p class="err">{{ $message }}</p>@enderror</div>
                    <div><label class="label">Tautan daring (opsional)</label><input wire:model="tautan" class="field" placeholder="Untuk dosen yang hadir daring">@error('tautan')<p class="err">{{ $message }}</p>@enderror</div>
                </div>
                <ul class="mt-3 grid sm:grid-cols-2 gap-1.5">
                    @foreach ($terpilih->dosen as $d)
                        <li class="text-[12.5px] flex gap-2 rounded-lg bg-slate-50 ring-1 ring-inset ring-slate-100 px-2.5 py-1.5"><span class="text-slate-400 w-[118px] shrink-0">{{ $d->peranLabel() }}</span><span class="truncate font-semibold text-slate-700">{{ $d->dosen->nama_lengkap }}</span></li>
                    @endforeach
                </ul>
                @if ($cek)
                    <div class="mt-3 space-y-1">
                        @foreach ($cek['bentrok'] as $p)<p class="text-[12.5px] text-rose-700 flex gap-1.5"><x-ikon n="x-circle" size="14" class="mt-0.5 shrink-0" />{{ $p }}</p>@endforeach
                        @foreach ($cek['peringatan'] as $p)<p class="text-[12.5px] text-amber-700 flex gap-1.5"><x-ikon n="alert" size="14" class="mt-0.5 shrink-0" />{{ $p }}</p>@endforeach
                        @if (! $cek['bentrok'] && ! $cek['peringatan'])<p class="text-[12.5px] text-emerald-700 flex gap-1.5"><x-ikon n="check-circle" size="14" class="mt-0.5" />Keempat dosen dan ruang tersedia.</p>@endif
                    </div>
                @endif
                @error('peringatan')<p class="err mt-1">Ada peringatan di atas. Centang "tetap jadwalkan" bila minimal {{ pengaturan('ujian.kuorum_luring') }} dosen bisa hadir luring.</p>@enderror
                <div class="flex flex-wrap items-center gap-3 mt-3 pt-3 border-t border-slate-100">
                    @if ($cek && $cek['peringatan'])
                        <label class="flex items-center gap-2 text-[13px] text-slate-600"><input type="checkbox" wire:model="abaikan" class="cek">Tetap jadwalkan</label>
                    @endif
                    <button wire:click="simpanJadwal" class="btn ml-auto" @disabled($cek && $cek['bentrok'])><x-ikon n="send" size="15" />{{ $terpilih->status === S::Dijadwalkan ? 'Ubah & kabari' : 'Terbitkan jadwal' }}</button>
                </div>
            @endif
        </div>
    @endif

    <div class="tbl-wrap">
        <table class="tbl tbl-r">
            <thead><tr><th>Mahasiswa</th><th>Seminar</th><th>Dosen</th><th>Jadwal</th><th>Status</th><th class="text-right">Aksi</th></tr></thead>
            <tbody>
            @forelse ($rows as $u)
                @php $m = $u->skripsi->mahasiswa; $valid = $u->berkas->where('status', 'valid')->count(); @endphp
                <tr wire:key="u{{ $u->id }}">
                    <td class="td-utama"><div class="font-semibold text-slate-800">{{ $m->nama }}</div><div class="text-[12px] text-slate-400 font-mono">{{ $m->nim }}</div></td>
                    <td data-label="Seminar" class="text-[12.5px]"><div class="font-semibold text-navy">{{ $u->jenis->singkat() }}{{ $u->percobaan_ke > 1 ? ' · ke-'.$u->percobaan_ke : '' }}</div><div class="text-slate-400">{{ $u->jalur->label() }} · berkas {{ $valid }}/{{ $u->berkas->count() }}</div></td>
                    <td data-label="Dosen" class="td-lebar text-[12px] text-slate-600 hp-sembunyi">
                        @foreach ($u->dosen as $d)<div class="truncate max-w-[220px]"><span class="text-slate-400">{{ strtoupper($d->peran) }}</span> {{ $d->dosen->nama }}</div>@endforeach
                    </td>
                    <td data-label="Jadwal" class="text-[12.5px] whitespace-nowrap">@if ($u->jadwal_mulai)<div class="font-semibold">{{ $u->jadwal_mulai->translatedFormat('D, j M · H:i') }}</div><div class="text-slate-400">{{ $u->ruang }}</div>@else<span class="text-slate-300">—</span>@endif</td>
                    <td data-label="Status"><x-status-chip :status="$u->status" />@if ($u->hasil)<div class="mt-0.5"><span class="chip {{ $u->hasil->chip() }}">{{ $u->hasil->label() }}</span></div>@endif</td>
                    <td class="td-aksi text-right whitespace-nowrap">
                        @if ($u->status === S::Diajukan)
                            <button wire:click="pilih('periksa', {{ $u->id }})" class="btn btn-sm"><x-ikon n="clipboard" size="14" />Periksa</button>
                        @elseif ($u->status === S::Dijadwalkan)
                            <a href="{{ route('kelola.jadwal', ['ubah' => $u->id, 'periode' => $u->periode_id, 'mode' => 'papan']) }}" wire:navigate class="btn btn-ghost btn-sm"><x-ikon n="calendar" size="14" />Ubah</a>
                        @elseif ($u->status === S::PengujiDitetapkan)
                            <button wire:click="pilih('jadwal', {{ $u->id }})" class="btn btn-sm"><x-ikon n="calendar" size="14" />Jadwalkan</button>
                        @elseif ($u->status === S::Terverifikasi)
                            <span class="text-[12px] text-slate-400">Menunggu Koord. Skripsi</span>
                        @else
                            <button wire:click="pilih('periksa', {{ $u->id }})" class="btn btn-ghost btn-sm"><x-ikon n="eye" size="14" />Berkas</button>
                        @endif
                        @if (in_array($u->status, [S::Dijadwalkan, S::Berlangsung, S::Selesai, S::RevisiDisetujui, S::BatalKuorum], true))
                            <a href="{{ route('kelola.ujian.hari', $u) }}" wire:navigate class="btn btn-sm {{ $u->status === S::Dijadwalkan && $u->jadwal_mulai->isToday() ? 'btn-gold' : 'btn-ghost' }}"><x-ikon n="users" size="14" />Hari-H</a>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="6"><x-kosong ikon="inbox" judul="Belum ada pendaftar" pesan="Pendaftar seminar periode ini akan muncul di sini." /></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
