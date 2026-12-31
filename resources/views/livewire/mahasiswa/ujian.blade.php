@php
    use App\Enums\StatusUjian as S;
    use App\Enums\HasilUjian as H;
    $st = $kini?->status;
    $pos = match ($st) {
        null, S::Dibatalkan, S::Gugur => -1,
        S::Diajukan, S::Perbaikan => 0,
        S::Terverifikasi => 1,
        S::PengujiDitetapkan => 2,
        S::Dijadwalkan, S::BatalKuorum => 3,
        S::Berlangsung => 4,
        S::Selesai => $kini->hasil === H::Ulang ? 4 : 5,
        S::RevisiDisetujui => 6,
    };
    $k = fn ($i) => $pos > $i ? 'selesai' : ($pos === $i ? 'aktif' : 'nanti');
    $langkah = [
        ['Daftar', $pos >= 0 ? 'selesai' : 'aktif', $kini?->periode?->label()],
        ['Verifikasi', $st === S::Perbaikan ? 'gagal' : $k(0), $kini?->diverifikasi_at?->translatedFormat('j M')],
        ['Penguji', $k(1), null],
        ['Jadwal', $k(2), $kini?->jadwal_mulai?->translatedFormat('j M')],
        [$jenis->singkat(), $st === S::BatalKuorum || $kini?->hasil === H::Ulang ? 'gagal' : $k(3), $kini?->hasil?->label()],
        ['Revisi', $k(5), $kini?->revisi_selesai_at?->translatedFormat('j M')],
    ];
    $kotak = 'rounded-lg bg-slate-50 ring-1 ring-inset ring-slate-100 px-3 py-2';
@endphp
<div class="grid gap-4 xl:grid-cols-[minmax(0,1.65fr)_minmax(0,1fr)] items-start">
    <div class="flex flex-col gap-4 min-w-0">
        <section class="card">
            <div class="flex flex-wrap items-start gap-3 mb-4">
                <span class="w-10 h-10 rounded-xl bg-navy text-gold flex items-center justify-center shrink-0"><x-ikon n="award" size="19" /></span>
                <div class="min-w-0 flex-1">
                    <div class="card-title">{{ $kini ? $kini->judulLengkap().' · '.$kini->periode->label() : $jenis->label() }}</div>
                    <div class="card-sub line-clamp-2">{{ $s?->judul ?? 'Ajukan judul dan dapatkan ACC proposal terlebih dahulu.' }}</div>
                </div>
                @if ($kini)<x-status-chip :status="$kini->status" />@endif
            </div>
            <x-langkah :langkah="$langkah" />

            {{-- Berkas terkirim --}}
            @if ($kini && $kini->berkas->isNotEmpty() && ! $form && $st !== S::Dibatalkan)
                @php $nValid = $kini->berkas->where('status', 'valid')->count(); @endphp
                <details class="mt-4 rounded-lg ring-1 ring-inset ring-slate-200 group" @if ($st === S::Perbaikan) open @endif>
                    <summary class="cursor-pointer px-3 py-2 text-[12.5px] font-semibold text-slate-600 flex items-center gap-2 list-none">
                        <x-ikon n="file" size="14" class="text-navy-300" />Berkas terkirim
                        <span class="chip {{ $nValid === $kini->berkas->count() ? 'chip-ok' : 'chip-neutral' }}">{{ $nValid }}/{{ $kini->berkas->count() }} valid</span>
                        <x-ikon n="chevron-down" size="14" class="ml-auto transition group-open:rotate-180" />
                    </summary>
                    <ul class="divide-y divide-slate-100 border-t border-slate-100">
                        @foreach ($kini->berkas->sortBy(fn ($b) => [$b->persyaratan->urutan, $b->persyaratan_id]) as $b)
                            <li class="px-3 py-1.5 flex items-center gap-2 text-[12.5px]">
                                <span class="flex-1 min-w-0 truncate">{{ $b->persyaratan->nama }}</span>
                                @if ($b->berkas)<a href="{{ route('berkas.show', [$b->berkas, 'lihat' => 1]) }}" class="link shrink-0">lihat</a>@endif
                                <span class="chip {{ \App\Models\UjianBerkas::STATUS[$b->status][1] }} shrink-0">{{ \App\Models\UjianBerkas::STATUS[$b->status][0] }}</span>
                            </li>
                        @endforeach
                    </ul>
                </details>
            @endif

            {{-- Perbaikan berkas --}}
            @if ($st === S::Perbaikan)
                <div class="mt-4 rounded-lg bg-rose-50 ring-1 ring-inset ring-rose-200 px-3 py-2.5 text-[13px] text-rose-800">
                    <div class="font-semibold flex items-center gap-1.5"><x-ikon n="alert" size="15" />Berkas perlu diperbaiki</div>
                    <ul class="mt-1 space-y-0.5">
                        @foreach ($kini->berkas->where('status', 'ditolak') as $b)<li>• <strong>{{ $b->persyaratan->nama }}</strong>: {{ $b->catatan }}</li>@endforeach
                    </ul>
                    @unless ($bisaPerbaiki)<div class="text-[12px] mt-1 text-rose-700">Perbaikan hanya bisa dikirim saat periode masih dibuka.</div>@endunless
                </div>
            @endif

            {{-- Jadwal & naskah fisik --}}
            @if ($kini && in_array($st, [S::Dijadwalkan, S::Berlangsung, S::Selesai, S::RevisiDisetujui, S::BatalKuorum], true) && $kini->jadwal_mulai)
                @if ($kini->diubah_at || $kini->mode)
                    <div class="mt-4 flex flex-wrap gap-1.5">
                        @if ($kini->diubah_at)<span class="chip chip-warn">Jadwal diubah {{ $kini->diubah_at->translatedFormat('j M') }}</span>@endif
                        @if ($kini->mode)<span class="chip chip-info">{{ $kini->mode === 'daring' ? 'Daring' : 'Hibrid (luring + daring)' }}</span>@endif
                    </div>
                @endif
                <dl class="mt-3 grid grid-cols-2 sm:grid-cols-3 gap-2">
                    <div class="{{ $kotak }}"><dt class="eyebrow">Waktu</dt><dd class="font-semibold text-navy text-[13.5px]">{{ $kini->jadwal_mulai->translatedFormat('D, j M Y · H:i') }}</dd></div>
                    <div class="{{ $kotak }}"><dt class="eyebrow">Ruang</dt><dd class="font-semibold text-navy text-[13.5px]">{{ $kini->mode === 'daring' ? 'Daring' : $kini->ruang }}</dd></div>
                    @if ($st === S::Dijadwalkan)
                        <div class="col-span-2 sm:col-span-1 {{ $kotak }} {{ $kini->naskah_diserahkan_at ? '' : '!bg-gold-50 !ring-gold/30' }}"><dt class="eyebrow">Naskah fisik (4 rangkap)</dt><dd class="font-semibold text-navy text-[13.5px]">{{ $kini->naskah_diserahkan_at ? 'Diserahkan '.$kini->naskah_diserahkan_at->translatedFormat('j M') : 'Paling lambat '.$batasNaskah->translatedFormat('D, j M') }}</dd></div>
                    @endif
                </dl>
                @if ($kini->tautan_daring)<p class="mt-2 text-[12.5px] text-slate-500">Tautan daring (dosen): <a href="{{ $kini->tautan_daring }}" target="_blank" rel="noopener" class="link">{{ $kini->tautan_daring }}</a></p>@endif
                <ul class="mt-3 grid sm:grid-cols-2 gap-1.5">
                    @foreach ($kini->dosen as $d)
                        <li class="flex items-center gap-2 text-[13px] min-w-0">
                            <span class="w-6 h-6 rounded-md bg-navy-50 text-navy text-[10px] font-bold flex items-center justify-center shrink-0">{{ strtoupper(substr($d->peran, 0, 2)) }}</span>
                            <span class="truncate flex-1"><span class="text-slate-400">{{ $d->peranLabel() }} ·</span> {{ $d->dosen->nama_lengkap }}</span>
                            @if ($st === S::Dijadwalkan)
                                <x-ikon :n="$d->naskah_diterima_at ? 'check-circle' : 'clock'" size="14" :class="$d->naskah_diterima_at ? 'text-emerald-600' : 'text-slate-300'" title="{{ $d->naskah_diterima_at ? 'Naskah diterima' : 'Naskah belum dikonfirmasi' }}" />
                            @endif
                        </li>
                    @endforeach
                </ul>
                @if ($st === S::Dijadwalkan && ! $kini->naskah_diserahkan_at)
                    <div class="mt-3 flex justify-end"><button wire:click="tandaiNaskah" class="btn btn-gold btn-sm"><x-ikon n="check" size="14" />Naskah sudah saya serahkan</button></div>
                @endif
                @if ($st === S::Dijadwalkan)
                    @php $waProdi = \App\Support\KontakProdi::wa(); @endphp
                    <p class="mt-3 text-[12.5px] text-slate-500">Perlu mengubah jadwal? Hubungi Staf Prodi{!! $waProdi ? ' lewat <a href="https://wa.me/'.e($waProdi).'" target="_blank" rel="noopener" class="link">WhatsApp</a>' : '' !!}.</p>
                @endif
            @endif

            @if ($st === S::BatalKuorum)
                <p class="mt-4 rounded-lg bg-amber-50 ring-1 ring-inset ring-amber-200 px-3 py-2.5 text-[13px] text-amber-900">Seminar tidak dapat dilaksanakan karena dosen yang hadir luring kurang dari 3. Daftar ulang pada periode berikutnya; berkas yang sudah valid dan penguji yang sama dipakai kembali.</p>
            @endif

            {{-- Hasil --}}
            @if ($kini?->hasil)
                <div @class(['mt-4 rounded-xl ring-1 ring-inset px-3 py-3 flex flex-wrap items-center gap-x-4 gap-y-2', 'bg-emerald-50 ring-emerald-200' => $kini->hasil !== H::Ulang, 'bg-rose-50 ring-rose-200' => $kini->hasil === H::Ulang])>
                    <span class="text-[26px] font-extrabold tabular-nums text-navy">{{ number_format((float) $kini->nilai, 2, ',', '.') }}</span>
                    <span class="text-[12.5px] text-slate-600 leading-snug"><span class="chip {{ $kini->hasil->chip() }}">{{ $kini->hasil->label() }}</span>
                        @if ($kini->batas_revisi && $st === S::Selesai)<br>Batas revisi <strong>{{ $kini->batas_revisi->translatedFormat('j F Y') }}</strong>@endif</span>
                    <a href="{{ route('ujian.berita-acara', $kini) }}" target="_blank" class="btn btn-ghost btn-sm sm:ml-auto"><x-ikon n="file" size="14" />Berita acara</a>
                    @if ($kini->catatan)<p class="w-full text-[12.5px] text-slate-600"><strong>Catatan:</strong> {{ $kini->catatan }}</p>@endif
                </div>
            @endif

            @if ($bisaDaftar && ! $form)
                <div class="mt-4 pt-3 border-t border-slate-100 flex flex-wrap items-center gap-2">
                    <span class="chip chip-ok"><span class="dot"></span>Dibuka sampai {{ $dibuka->tutup->translatedFormat('j M') }}</span>
                    @if ($st === S::Diajukan)<button wire:click="batalkan" wire:confirm="Batalkan pendaftaran {{ $jenis->label() }}?" class="btn btn-ghost btn-sm !text-rose-700">Batalkan</button>@endif
                    <button wire:click="buka" class="btn btn-gold ml-auto"><x-ikon n="{{ $kini && in_array($st, [S::Diajukan, S::Perbaikan]) ? 'pencil' : 'plus' }}" size="16" />{{ $bisaPerbaiki ? 'Perbaiki berkas' : ($st === S::Diajukan ? 'Ubah berkas' : 'Daftar '.$jenis->label()) }}</button>
                </div>
            @elseif (! $kini?->status?->berjalan() && ! $kini?->dalamRevisi() && $hambatan && $st !== S::RevisiDisetujui)
                <ul class="mt-4 pt-3 border-t border-slate-100 space-y-1">
                    @foreach ($hambatan as $h)<li class="text-[12.5px] text-slate-600 flex gap-1.5"><x-ikon n="info" size="14" class="text-navy-300 mt-0.5" />{{ $h }}</li>@endforeach
                </ul>
                @if (collect($hambatan)->contains(fn ($h) => str_starts_with($h, 'SKS lulus') || str_starts_with($h, 'IPK')) && app(\App\Services\LayananAkademik::class)->bisaPerbarui($m))
                    <a href="{{ route('mahasiswa.akademik') }}" wire:navigate class="btn btn-ghost btn-sm mt-2"><x-ikon n="refresh" size="14" />Perbarui data akademik</a>
                @endif
            @endif
        </section>

        {{-- Formulir syarat --}}
        @if ($form)
            <x-form-panel wire:submit="kirim" :judul="'Berkas pendaftaran '.$jenis->label()" ikon="upload">
                @error('form')<p class="err mb-2">{{ $message }}</p>@enderror
                @if ($batasWaktu && $batasWaktu['lewat'])
                    <p class="mb-2 rounded-lg bg-amber-50 ring-1 ring-inset ring-amber-200 px-3 py-2 text-[12.5px] text-amber-900">Melewati batas {{ $batasWaktu['batas']->translatedFormat('j M Y') }} sejak {{ $batasWaktu['dari'] }}: surat keterangan PU & PP wajib dilampirkan.</p>
                @endif
                @if ($jenis === \App\Enums\JenisUjian::Sidang)
                    <div class="grid grid-cols-2 gap-3 mb-2">
                        <div><label class="label">Skor TOEFL</label><input wire:model="toefl" type="number" class="field" placeholder="{{ $toeflMin ? 'min. '.$toeflMin : 'boleh kosong' }}">@error('toefl')<p class="err">{{ $message }}</p>@enderror</div>
                        <div><label class="label">Similaritas Turnitin (%)</label><input wire:model="turnitin" type="number" step="0.01" class="field" placeholder="{{ $turnitinMaks !== null ? 'maks. '.$turnitinMaks : 'boleh kosong' }}">@error('turnitin')<p class="err">{{ $message }}</p>@enderror</div>
                    </div>
                @endif
                @php $ada = $kini && in_array($st, [S::Diajukan, S::Perbaikan]) ? $kini->berkas->keyBy('persyaratan_id') : collect(); @endphp
                <ul class="divide-y divide-slate-100 -mx-1">
                    @foreach ($syarat as $p)
                        @php $b = $ada[$p->id] ?? null; @endphp
                        <li wire:key="s{{ $p->id }}" class="px-1 py-2.5 flex flex-wrap items-center gap-x-3 gap-y-1.5">
                            <div class="min-w-0 flex-1 basis-[240px]">
                                <div class="text-[13.5px] font-semibold text-slate-800 flex flex-wrap items-center gap-1.5">
                                    {{ $p->nama }}
                                    @unless ($p->wajib)<span class="chip chip-neutral">opsional</span>@endunless
                                    @if ($p->ttd_basah)<span class="chip chip-warn" title="Bawa dokumen asli bertanda tangan basah ke staf prodi">TTD basah</span>@endif
                                    @if ($b)<span class="chip {{ \App\Models\UjianBerkas::STATUS[$b->status][1] }}">{{ \App\Models\UjianBerkas::STATUS[$b->status][0] }}</span>@endif
                                </div>
                                <div class="text-[11.5px] text-slate-400">{{ strtoupper(str_replace(',', ', ', $p->tipe)) }} · maks {{ $p->maks_mb ?: pengaturan('penyimpanan.maks_mb') }} MB{{ $p->keterangan ? ' · '.$p->keterangan : '' }}
                                    @if ($p->template)· <a href="{{ route('berkas.show', $p->template) }}" class="link">unduh templat</a>@endif
                                </div>
                                @if ($b?->status === 'ditolak')<div class="text-[12px] text-rose-700">{{ $b->catatan }}</div>@endif
                                @error('berkas.'.$p->id)<p class="err">{{ $message }}</p>@enderror
                            </div>
                            @php $t = $b ? null : ($tersimpan[$p->id] ?? null); @endphp
                            @if ($t)
                                <span class="flex items-center gap-1.5 shrink-0">
                                    <a href="{{ route('berkas.show', [$t->berkas, 'lihat' => 1]) }}" class="btn btn-ghost btn-sm"><x-ikon n="eye" size="14" />Lihat</a>
                                    <span class="btn btn-ghost btn-sm opacity-50 cursor-not-allowed" title="Sudah diunggah saat {{ $t->ujian->jenis->singkat() }}"><x-ikon n="check-circle" size="14" class="text-emerald-600" />Dari {{ $t->ujian->jenis->singkat() }}</span>
                                </span>
                            @elseif ($b?->status === 'valid')
                                <span class="flex items-center gap-1.5 shrink-0">
                                    @if ($b->berkas)<a href="{{ route('berkas.show', [$b->berkas, 'lihat' => 1]) }}" class="btn btn-ghost btn-sm"><x-ikon n="eye" size="14" />Lihat</a>@endif
                                    <span class="btn btn-ghost btn-sm opacity-50 cursor-not-allowed"><x-ikon n="check-circle" size="14" class="text-emerald-600" />Sudah valid</span>
                                </span>
                            @else
                                <label class="btn btn-ghost btn-sm cursor-pointer max-w-full">
                                    <x-ikon n="upload" size="14" wire:loading.class="animate-pulse" wire:target="berkas.{{ $p->id }}" />
                                    <span class="truncate max-w-[180px]">{{ isset($berkas[$p->id]) && $berkas[$p->id] ? $berkas[$p->id]->getClientOriginalName() : ($b?->berkas ? 'Ganti berkas' : 'Pilih berkas') }}</span>
                                    <input type="file" wire:model="berkas.{{ $p->id }}" class="sr-only" accept="{{ collect($p->ekstensi())->map(fn ($e) => '.'.$e)->implode(',') }}">
                                </label>
                            @endif
                        </li>
                    @endforeach
                </ul>
                <p class="text-[12px] text-slate-500 mt-2 flex gap-1.5"><x-ikon n="info" size="14" class="mt-0.5 shrink-0" />Surat rekomendasi/ACC, kartu bimbingan, dan berita acara seminar sebelumnya tidak perlu diunggah: sudah tercatat di SIMTAMA. Dokumen bertanda <strong>TTD basah</strong> tetap dibawa aslinya ke staf prodi.</p>
                <div class="flex gap-2 mt-4 pt-3 border-t border-slate-100">
                    <button class="btn" wire:loading.attr="disabled" wire:target="berkas,kirim"><x-ikon n="send" size="15" />Kirim ke staf prodi</button>
                    <button type="button" wire:click="$set('form', false)" class="btn btn-ghost">Batal</button>
                </div>
            </x-form-panel>
        @endif

        @if ($tahapAkhir)
            @include('livewire.mahasiswa.partials.kelulusan')
        @endif

        {{-- Revisi --}}
        @if ($kini?->dalamRevisi() || ($st === S::RevisiDisetujui))
            <section class="card">
                <div class="card-head">
                    <span class="card-ikon"><x-ikon n="file" size="16" /></span>
                    <div><div class="card-title">Revisi</div><div class="card-sub">Disetujui oleh PU, PP, dan 2 penguji. Persetujuan yang sudah diberikan tetap berlaku untuk versi berikutnya.</div></div>
                </div>
                <ul class="grid sm:grid-cols-2 gap-2">
                    @foreach ($kini->dosen as $d)
                        @php [$lbl, $chip] = match ($d->revisi_status) { 'setuju' => ['Setuju', 'chip-ok'], 'perbaiki' => ['Perlu perbaikan', 'chip-bad'], 'menunggu' => ['Menunggu', 'chip-warn'], default => ['Belum ada revisi', 'chip-neutral'] }; @endphp
                        <li class="{{ $kotak }}">
                            <div class="flex items-center gap-2"><span class="text-[12.5px] font-semibold text-slate-700 flex-1 truncate">{{ $d->dosen->nama_lengkap }}</span><span class="chip {{ $chip }}">{{ $lbl }}</span></div>
                            <div class="text-[11.5px] text-slate-400">{{ $d->peranLabel() }}</div>
                            @if ($d->revisi_status === 'perbaiki' && $d->revisi_catatan)<div class="text-[12px] text-rose-700 mt-1">{{ $d->revisi_catatan }}</div>@endif
                        </li>
                    @endforeach
                </ul>
                @if ($kini->dalamRevisi())
                    <form wire:submit="kirimRevisi" class="mt-3 pt-3 border-t border-slate-100 grid gap-2 sm:grid-cols-[1fr_auto] items-start">
                        <div class="grid gap-2">
                            <label class="flex items-center gap-3 rounded-xl border-2 border-dashed border-slate-300 bg-slate-50 px-3 py-2.5 cursor-pointer hover:border-navy-300">
                                <x-ikon n="upload" size="17" class="text-navy-300" />
                                <span class="text-[13px] font-semibold text-navy truncate">{{ $revisiFile ? $revisiFile->getClientOriginalName() : 'Naskah revisi (PDF)' }} <span class="font-normal text-[11.5px] text-slate-400">· maks {{ \App\Support\BatasUnggah::mb('revisi_ujian') }} MB</span></span>
                                <input type="file" wire:model="revisiFile" accept="application/pdf" class="sr-only">
                            </label>
                            @error('revisiFile')<p class="err">{{ $message }}</p>@enderror
                            <input wire:model="revisiCatatan" class="field" placeholder="Catatan perubahan (opsional)">
                        </div>
                        <button class="btn" wire:loading.attr="disabled" wire:target="revisiFile,kirimRevisi"><x-ikon n="send" size="15" />Kirim revisi</button>
                    </form>
                @endif
                @if ($kini->revisi->isNotEmpty())
                    <ul class="mt-3 space-y-1">
                        @foreach ($kini->revisi as $r)
                            <li class="text-[12.5px] text-slate-600 flex items-center gap-2"><x-ikon n="file" size="13" class="text-slate-400" />Versi {{ $r->versi }} · {{ $r->created_at->translatedFormat('j M Y H:i') }}
                                @if ($r->berkas)<a href="{{ route('berkas.show', $r->berkas) }}" class="link">unduh</a>@endif
                                @if ($r->catatan)<span class="text-slate-400 truncate">— {{ $r->catatan }}</span>@endif</li>
                        @endforeach
                    </ul>
                @endif
            </section>
        @endif
    </div>

    <aside class="flex flex-col gap-4 min-w-0">
        <section class="card">
            <div class="card-title mb-2">Syarat otomatis</div>
            <ul class="space-y-1.5">
                @forelse ($cek as [$label, $ok, $ket])
                    <li class="flex items-start gap-2 text-[13px]"><x-ikon :n="$ok ? 'check-circle' : 'x-circle'" size="16" :class="$ok ? 'text-emerald-600 mt-0.5' : 'text-rose-500 mt-0.5'" /><span class="flex-1">{{ $label }}</span>@if ($ket)<span class="text-slate-400 text-[12px]">{{ $ket }}</span>@endif</li>
                @empty
                    <li class="muted">Belum ada skripsi aktif.</li>
                @endforelse
            </ul>
            @if ($batasWaktu)
                <div @class(['mt-3 rounded-lg px-2.5 py-2 text-[12.5px] ring-1 ring-inset', 'bg-amber-50 ring-amber-200 text-amber-900' => $batasWaktu['lewat'], 'bg-slate-50 ring-slate-100 text-slate-600' => ! $batasWaktu['lewat']])>
                    <span class="font-semibold">Batas waktu:</span> {{ $batasWaktu['batas']->translatedFormat('j M Y') }} ({{ $batasWaktu['dari'] }} {{ $batasWaktu['tanggal']->translatedFormat('j M Y') }}).
                    {{ $batasWaktu['lewat'] ? 'Sudah lewat: wajib surat keterangan PU & PP.' : '' }}
                </div>
            @endif
            @unless ($tahapAkhir)
            <div class="mt-3 pt-3 border-t border-slate-100 text-[12.5px] text-slate-600">
                <div class="eyebrow">Periode pendaftaran</div>
                @if ($berikutnya)
                    <div class="font-semibold text-navy">{{ $berikutnya->label() }} · {{ $berikutnya->rentang() }}</div>
                    <div class="text-slate-400">{{ $dibuka ? 'Sedang dibuka' : 'Belum dibuka' }}. Jadwal disusun staf setelah periode ditutup.</div>
                @endif
            </div>
            @endunless
        </section>
        @if ($riwayat->count() > 1 || $riwayat->pluck('jenis')->unique()->count() > 1)
            <section class="card">
                <div class="card-title mb-2">Riwayat</div>
                <ul class="space-y-1.5">
                    @foreach ($riwayat as $r)
                        <li class="flex items-center gap-2 text-[12.5px]"><span class="flex-1"><strong class="text-slate-700">{{ $r->jenis->singkat() }}</strong> · {{ $r->periode->label() }}{{ $r->percobaan_ke > 1 ? ' · ke-'.$r->percobaan_ke : '' }}@if ($r->nilai !== null) · {{ number_format((float) $r->nilai, 1, ',', '.') }}@endif</span><x-status-chip :status="$r->status" /></li>
                    @endforeach
                </ul>
            </section>
        @endif
    </aside>
</div>
