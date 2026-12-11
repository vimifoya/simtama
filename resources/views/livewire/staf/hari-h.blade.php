@php use App\Enums\StatusUjian as S; $m = $u->skripsi->mahasiswa; $bisaUbah = in_array($u->status, [S::Dijadwalkan, S::Berlangsung], true); @endphp
<div class="flex flex-col gap-4" @if ($u->qr_aktif) wire:poll.{{ $qr['detik'] }}s @endif>
    <div class="flex flex-wrap items-center gap-2">
        <a href="{{ route('kelola.ujian', ['periode' => $u->periode_id]) }}" wire:navigate class="btn btn-ghost btn-sm"><x-ikon n="arrow-left" size="14" />Kelola seminar</a>
        <x-status-chip :status="$u->status" />
        <div class="ml-auto flex flex-wrap gap-2">
            <a href="{{ route('ujian.ba-kosong', $u) }}" target="_blank" class="btn btn-ghost btn-sm"><x-ikon n="printer" size="14" />Cetak BA & lembar nilai</a>
            @if ($u->baScan)<a href="{{ route('berkas.show', [$u->baScan, 'lihat' => 1]) }}" target="_blank" class="btn btn-ghost btn-sm"><x-ikon n="file" size="14" />BA bertanda tangan</a>@endif
            @if ($u->dikunci_at)<a href="{{ route('ujian.berita-acara', $u) }}" target="_blank" class="btn btn-ghost btn-sm"><x-ikon n="file" size="14" />Rekap nilai</a>@endif
        </div>
    </div>

    <section class="card">
        <div class="flex flex-wrap items-start gap-3">
            <span class="w-10 h-10 rounded-xl bg-navy text-gold flex items-center justify-center shrink-0"><x-ikon n="award" size="19" /></span>
            <div class="min-w-0 flex-1">
                <div class="card-title">{{ $u->judulLengkap() }} · {{ $m->nama }} <span class="font-mono text-slate-400 font-normal">{{ $m->nim }}</span></div>
                <div class="card-sub">{{ $u->judul }}</div>
                <div class="text-[12.5px] text-slate-600 mt-1 flex flex-wrap gap-x-3"><span><x-ikon n="clock" size="13" class="inline -mt-0.5" /> {{ $u->jadwal_mulai?->translatedFormat('l, j F Y · H:i') }}</span><span><x-ikon n="map-pin" size="13" class="inline -mt-0.5" /> {{ $u->ruang }}</span></div>
            </div>
        </div>
    </section>

    <div class="grid gap-4 lg:grid-cols-2 items-start">
        {{-- Kehadiran dosen --}}
        <section class="card">
            <div class="card-head">
                <span class="card-ikon"><x-ikon n="user-check" size="16" /></span>
                <div><div class="card-title">Kehadiran dosen</div><div class="card-sub">Sah bila minimal 3 dari 4 hadir luring.</div></div>
                <span @class(['chip ml-auto', 'chip-ok' => $u->jumlahLuring() >= 3, 'chip-warn' => $u->jumlahLuring() < 3])>{{ $u->jumlahLuring() }}/4 luring</span>
            </div>
            <ul class="divide-y divide-slate-100">
                @foreach ($u->dosen as $d)
                    <li class="py-2 flex flex-wrap items-center gap-2" wire:key="d{{ $d->id }}">
                        <div class="min-w-0 flex-1 basis-[180px]">
                            <div class="text-[13px] font-semibold text-slate-800 truncate">{{ $d->dosen->nama_lengkap }}</div>
                            <div class="text-[11.5px] text-slate-400">{{ $d->peranLabel() }}{{ $d->naskah_diterima_at ? ' · naskah diterima' : '' }}{{ $d->dinilai_at ? ' · sudah menilai' : '' }}@if (! $d->dosen->user_id) · <span class="text-amber-600">tanpa akun</span>@endif</div>
                            @if ($d->dinilai_at)<div class="text-[11px] text-slate-500">Nilai <strong class="tabular-nums text-slate-700">{{ number_format((float) $d->nilai, 2, ',', '.') }}</strong></div>@endif
                            @if ($d->revisi_oleh)<div class="text-[11px] text-slate-500">Revisi dicatat staf atas nama dosen @if ($d->buktiRevisi)· <a href="{{ route('berkas.show', [$d->buktiRevisi, 'lihat' => 1]) }}" target="_blank" class="link">bukti</a>@endif</div>@endif
                            @if ($layanan->bolehNilaiAtasNama($d))
                                <button wire:click="bukaAtasNama('nilai', {{ $d->id }})" class="link text-[11.5px]">{{ $d->dinilai_at ? 'Ubah nilai' : 'Isi nilai' }}</button>
                            @elseif ($layanan->bolehRevisiAtasNama($d))
                                <button wire:click="bukaAtasNama('revisi', {{ $d->id }})" class="link text-[11.5px]">Catat keputusan revisi (lembar bertanda tangan)</button>
                            @endif
                        </div>
                        <div class="flex gap-1">
                            @foreach (\App\Models\UjianDosen::KEHADIRAN as $k => $l)
                                <label class="pilihan !py-0.5 !px-2 !text-[12px]"><input type="radio" wire:model="hadir.{{ $d->id }}" value="{{ $k }}" class="sr-only" @disabled(! $bisaUbah)>{{ $l }}</label>
                            @endforeach
                        </div>
                    </li>
                @endforeach
            </ul>
            @if ($terpilih)
                <form wire:submit="{{ $atasNamaAksi === 'nilai' ? 'simpanNilaiAtasNama' : 'simpanRevisiAtasNama(true)' }}" class="mt-3 rounded-xl bg-gold-50/50 ring-1 ring-inset ring-gold/30 p-3" wire:key="an{{ $terpilih->id }}">
                    <div class="text-[13px] font-bold text-navy">{{ $atasNamaAksi === 'nilai' ? 'Nilai' : 'Keputusan revisi' }} · {{ $terpilih->dosen->nama_lengkap }} <span class="font-normal text-slate-500">({{ $terpilih->peranLabel() }})</span></div>
                    <p class="text-[11.5px] text-slate-500 mb-2">{{ $atasNamaAksi === 'nilai' ? 'Salin dari lembar penilaian yang diisi dosen.' : 'Salin dari lembar persetujuan bertanda tangan, lalu unggah scan-nya.' }}</p>
                    @if ($atasNamaAksi === 'nilai')
                        <div class="grid gap-1.5">
                            @foreach (array_merge($rubrik, $rubrikArtikel) as $r)
                                <label class="flex items-center gap-2 text-[12.5px]">
                                    <span class="flex-1">{{ $r['nama'] }} <span class="text-slate-400">({{ $r['bobot'] }}%)</span></span>
                                    <input type="number" min="1" max="100" step="0.5" wire:model="skor.{{ $r['kode'] }}" class="field !w-20 !h-8 text-right tabular-nums">
                                </label>
                                @error('skor.'.$r['kode'])<p class="err text-right -mt-1">{{ $message }}</p>@enderror
                            @endforeach
                        </div>
                        <textarea wire:model="catatan" rows="2" class="field mt-2" placeholder="Catatan dosen (opsional)"></textarea>
                    @else
                        <textarea wire:model="revisiCatatan" rows="2" class="field" placeholder="Bagian yang masih perlu diperbaiki (wajib bila belum disetujui)"></textarea>
                        @error('revisiCatatan')<p class="err">{{ $message }}</p>@enderror
                    @endif
                    @if ($atasNamaAksi === 'revisi')
                    <label class="block mt-2 text-[12.5px]">
                        <span class="font-semibold text-slate-700">Scan lembar bertanda tangan</span> <span class="text-slate-400">(PDF/JPG/PNG, maks. {{ \App\Support\BatasUnggah::mb('bukti_atas_nama') }} MB)</span>
                        <input type="file" wire:model="bukti" accept=".pdf,.jpg,.jpeg,.png" class="field mt-1 !h-auto !py-1.5">
                    </label>
                    <div wire:loading wire:target="bukti" class="text-[11.5px] text-slate-400">Mengunggah…</div>
                    @error('bukti')<p class="err">{{ $message }}</p>@enderror
                    @endif
                    <div class="flex flex-wrap gap-2 mt-2 justify-end">
                        <button type="button" wire:click="tutupAtasNama" class="btn btn-ghost btn-sm">Batal</button>
                        @if ($atasNamaAksi === 'nilai')
                            <button class="btn btn-sm" wire:loading.attr="disabled" wire:target="bukti"><x-ikon n="check" size="14" />Simpan nilai</button>
                        @else
                            <button type="button" wire:click="simpanRevisiAtasNama(false)" class="btn btn-ghost btn-sm" wire:loading.attr="disabled" wire:target="bukti">Perlu perbaikan</button>
                            <button class="btn btn-sm" wire:loading.attr="disabled" wire:target="bukti"><x-ikon n="check" size="14" />Setujui revisi</button>
                        @endif
                    </div>
                </form>
            @endif
            @error('kehadiran')<p class="err">{{ $message }}</p>@enderror
            @if ($bisaUbah)
                <div class="flex justify-end mt-3 pt-3 border-t border-slate-100">
                    <button wire:click="simpanKehadiran" class="btn" @if ($u->status === S::Dijadwalkan) wire:confirm="Simpan kehadiran? Bila luring kurang dari 3, seminar batal dan mahasiswa daftar ulang." @endif><x-ikon n="check" size="15" />Simpan kehadiran</button>
                </div>
            @endif
            @if ($u->status === S::Berlangsung)
                <form wire:submit="kunciHasil" class="mt-3 rounded-xl bg-navy-50/60 ring-1 ring-inset ring-navy-100 p-3">
                    <div class="text-[13px] font-bold text-navy">Kunci hasil {{ $u->jenis->singkat() }}</div>
                    <p class="text-[11.5px] text-slate-500 mb-2">Isi nilai keempat dosen dari lembar penilaian, lalu unggah scan berita acara yang sudah ditandatangani basah.</p>
                    @if ($hambatanKunci)
                        <ul class="text-[12px] text-amber-700">@foreach ($hambatanKunci as $h)<li>• {{ $h }}</li>@endforeach</ul>
                    @else
                        <div class="text-[12.5px] mb-2">Nilai rata-rata <strong class="tabular-nums">{{ number_format((float) $u->dosen->whereNotNull('nilai')->avg('nilai'), 2, ',', '.') }}</strong></div>
                        <div class="flex flex-wrap gap-1.5">
                            @foreach (\App\Enums\HasilUjian::cases() as $h)<label class="pilihan"><input type="radio" wire:model="hasil" value="{{ $h->value }}" class="sr-only">{{ $h->label() }}</label>@endforeach
                        </div>
                        @error('hasil')<p class="err">{{ $message }}</p>@enderror
                        <textarea wire:model="catatanHasil" rows="2" class="field mt-2" placeholder="Catatan / rekomendasi sesuai berita acara (opsional)"></textarea>
                        <label class="block mt-2 text-[12.5px]">
                            <span class="font-semibold text-slate-700">Scan berita acara bertanda tangan</span> <span class="text-slate-400">(PDF/JPG/PNG, maks. {{ \App\Support\BatasUnggah::mb('bukti_atas_nama') }} MB)</span>
                            <input type="file" wire:model="ba" accept=".pdf,.jpg,.jpeg,.png" class="field mt-1 !h-auto !py-1.5">
                        </label>
                        <div wire:loading wire:target="ba" class="text-[11.5px] text-slate-400">Mengunggah…</div>
                        @error('ba')<p class="err">{{ $message }}</p>@enderror
                        <div class="flex justify-end mt-2"><button class="btn btn-sm" wire:loading.attr="disabled" wire:target="ba" wire:confirm="Kunci hasil? Nilai tidak bisa diubah lagi."><x-ikon n="lock" size="14" />Kunci hasil</button></div>
                    @endif
                </form>
            @endif
        </section>

        {{-- Audiens (Sempro & Semhas; Sidang tanpa syarat audiens) --}}
        @if ($ujian->jenis !== \App\Enums\JenisUjian::Sidang)
        <section class="card">
            <div class="card-head">
                <span class="card-ikon"><x-ikon n="users" size="16" /></span>
                <div><div class="card-title">Daftar hadir audiens</div><div class="card-sub">Min. {{ $komposisi['min'] }}: 10 belum Sempro + 5 belum Semhas, atau {{ $komposisi['min'] }} belum keduanya.</div></div>
                <span @class(['chip ml-auto', 'chip-ok' => $komposisi['memenuhi'], 'chip-warn' => ! $komposisi['memenuhi']])>{{ $komposisi['total'] }} hadir</span>
            </div>
            <div class="grid grid-cols-3 gap-2 mb-3 text-center">
                @foreach ([['Total', $komposisi['total'], $komposisi['min']], ['Belum Sempro', $komposisi['belum_sempro'], 10], ['Belum Semhas', $komposisi['belum_semhas'], 5]] as [$l, $n, $min])
                    <div @class(['rounded-lg ring-1 ring-inset py-1.5', 'bg-emerald-50 ring-emerald-100' => $n >= $min, 'bg-slate-50 ring-slate-100' => $n < $min])><div class="text-[18px] font-extrabold tabular-nums text-navy">{{ $n }}<span class="text-[11px] text-slate-400 font-semibold">/{{ $min }}</span></div><div class="text-[11px] text-slate-500">{{ $l }}</div></div>
                @endforeach
            </div>
            @if ($qr['izin'] && $bisaUbah)
                <div x-data="{ besar: false }" class="mb-3 rounded-xl ring-1 ring-inset {{ $u->qr_aktif ? 'ring-gold/40 bg-gold-50/40' : 'ring-slate-200 bg-slate-50' }} p-3">
                    <div class="flex items-center gap-2">
                        <x-ikon n="sparkles" size="15" class="text-navy" />
                        <span class="text-[13px] font-bold text-navy flex-1">Absen QR (opsional)</span>
                        @if ($u->qr_aktif)
                            <span class="chip chip-ok">{{ $qr['jumlah'] }} lewat QR</span>
                            <button wire:click="aturQr(false)" class="btn btn-ghost btn-sm">Matikan</button>
                        @else
                            <button wire:click="aturQr(true)" @disabled($qr['hambatan']) class="btn btn-soft btn-sm"><x-ikon n="power" size="14" />Nyalakan</button>
                        @endif
                    </div>
                    @if ($u->qr_aktif)
                        <div class="flex items-center gap-3 mt-2.5">
                            <button type="button" x-on:click="besar = true" class="shrink-0 rounded-lg bg-white ring-1 ring-slate-200 p-1.5 hover:ring-navy-300" aria-label="Perbesar QR"><img src="{{ $qr['gambar'] }}" alt="QR daftar hadir" class="w-28 h-28"></button>
                            <div class="text-[12px] text-slate-600 space-y-1">
                                <p>Tampilkan di layar ruangan. Audiens yang sudah masuk SIMTAMA memindai lalu menekan <strong>Saya hadir</strong>.</p>
                                <p class="text-slate-400">Kode berganti tiap {{ $qr['detik'] }} detik, jadi foto QR yang dikirim ke luar ruangan cepat kedaluwarsa.</p>
                                <button type="button" x-on:click="besar = true" class="link">Perbesar untuk proyektor</button>
                            </div>
                        </div>
                        <div x-show="besar" x-cloak x-on:keydown.escape.window="besar = false" class="fixed inset-0 z-50 bg-navy flex flex-col items-center justify-center gap-5 p-6 text-center">
                            <div class="text-gold text-[13px] font-bold uppercase tracking-widest">{{ $u->judulLengkap() }} · {{ $m->nama }}</div>
                            <div class="bg-white rounded-2xl p-4"><img src="{{ $qr['gambar'] }}" alt="QR daftar hadir" class="w-[min(70vh,80vw)] h-[min(70vh,80vw)]"></div>
                            <div class="text-white text-[18px] font-bold">Pindai, lalu tekan “Saya hadir” · <span class="text-gold tabular-nums">{{ $komposisi['total'] }}</span> audiens tercatat</div>
                            <button type="button" x-on:click="besar = false" class="btn btn-ghost !bg-white/10 !text-white !ring-white/20">Tutup</button>
                        </div>
                    @elseif ($qr['hambatan'])
                        <p class="text-[11.5px] text-slate-500 mt-1.5">{{ implode(' ', $qr['hambatan']) }}</p>
                    @endif
                    @error('qr')<p class="err">{{ $message }}</p>@enderror
                </div>
            @endif
            @if ($u->status !== S::BatalKuorum && $u->status !== S::RevisiDisetujui)
                <form wire:submit="tambah" class="flex gap-2" x-on:audiens-ditambah.window="$refs.nim.focus()">
                    <input x-ref="nim" wire:model="nim" class="field font-mono" placeholder="Ketik NPM lalu Enter" autocomplete="off" inputmode="text">
                    <button class="btn shrink-0"><x-ikon n="plus" size="15" />Catat</button>
                </form>
                @error('nim')<p class="err">{{ $message }}</p>@enderror
            @endif
            <ul class="mt-2 divide-y divide-slate-100 max-h-[360px] overflow-y-auto">
                @forelse ($audiens as $a)
                    <li class="py-1.5 flex items-center gap-2 text-[13px]" wire:key="a{{ $a->id }}">
                        <span class="font-mono text-[12px] text-slate-400 w-[92px] shrink-0">{{ $a->mahasiswa->nim }}</span>
                        <span class="truncate flex-1">{{ $a->mahasiswa->nama }}</span>
                        @if ($a->metode === 'qr')<span class="chip chip-navy !text-[10px]">QR</span>@endif
                        <span class="text-[11px] text-slate-400">{{ $a->created_at->format('H:i') }}</span>
                        @if ($bisaUbah)<button wire:click="hapus({{ $a->id }})" class="btn btn-ghost btn-icon !h-7 !w-7" aria-label="Hapus"><x-ikon n="x" size="13" /></button>@endif
                    </li>
                @empty
                    <li class="muted py-3 text-center">Belum ada audiens tercatat.</li>
                @endforelse
            </ul>
        </section>
        @endif
    </div>
</div>
