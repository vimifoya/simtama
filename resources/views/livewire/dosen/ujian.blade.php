@php use App\Enums\StatusUjian as S; use App\Enums\HasilUjian as H; @endphp
<div class="flex flex-col gap-3">
    <div class="flex gap-1.5 overflow-x-auto">
        <button wire:click="$set('tab', 'aktif')" @class(['tab shrink-0', 'tab-on' => $tab === 'aktif'])>Berjalan</button>
        <button wire:click="$set('tab', 'riwayat')" @class(['tab shrink-0', 'tab-on' => $tab === 'riwayat'])>Riwayat</button>
        <button wire:click="$set('tab', 'ketersediaan')" @class(['tab shrink-0', 'tab-on' => $tab === 'ketersediaan'])>Tanggal tidak bisa <span class="ml-1 opacity-70 tabular-nums">{{ $tidak->count() }}</span></button>
    </div>

    @if ($tab === 'ketersediaan')
        <section class="card max-w-2xl">
            <div class="card-head">
                <span class="card-ikon"><x-ikon n="calendar" size="16" /></span>
                <div><div class="card-title">Tanggal saya tidak bisa hadir</div><div class="card-sub">Staf melihat ini saat menyusun jadwal seminar dan sidang.</div></div>
            </div>
            <form wire:submit="tambahTidak" class="grid gap-2 sm:grid-cols-[150px_170px_1fr_auto] items-start">
                <div><input type="date" wire:model="tglTidak" class="field" min="{{ today()->toDateString() }}">@error('tglTidak')<p class="err">{{ $message }}</p>@enderror</div>
                <select wire:model="sesiTidak" class="field"><option value="">Sehari penuh</option>@foreach (\App\Models\DosenTidakTersedia::SESI as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select>
                <input wire:model="ketTidak" class="field" placeholder="Keterangan (opsional)">
                <button class="btn"><x-ikon n="plus" size="15" />Tambah</button>
            </form>
            <ul class="mt-3 divide-y divide-slate-100">
                @forelse ($tidak as $t)
                    <li class="py-1.5 flex items-center gap-2 text-[13px]" wire:key="t{{ $t->id }}">
                        <span class="font-semibold text-navy w-[150px]">{{ $t->tanggal->translatedFormat('D, j M Y') }}</span>
                        <span class="text-slate-500">{{ $t->sesi ? \App\Models\DosenTidakTersedia::SESI[$t->sesi] : 'Sehari penuh' }}</span>
                        <span class="text-slate-400 truncate flex-1">{{ $t->keterangan }}</span>
                        <button wire:click="hapusTidak({{ $t->id }})" class="btn btn-ghost btn-icon !h-7 !w-7" aria-label="Hapus"><x-ikon n="x" size="13" /></button>
                    </li>
                @empty
                    <li class="muted py-3">Belum ada tanggal ditandai.</li>
                @endforelse
            </ul>
        </section>
    @else
        <div class="grid gap-3 lg:grid-cols-2 items-start">
            @forelse ($rows as $ud)
                @php $u = $ud->ujian; $m = $u->skripsi->mahasiswa; $buka = $pilihId === $ud->id; $rev = $u->revisi->first(); @endphp
                <section class="card !p-3.5" wire:key="ud{{ $ud->id }}">
                    <div class="flex items-start gap-2.5">
                        <span class="w-9 h-9 rounded-lg bg-navy text-gold text-[11px] font-extrabold flex items-center justify-center shrink-0">{{ strtoupper($ud->peran === 'anggota' ? 'AP' : ($ud->peran === 'ketua' ? 'KP' : $ud->peran)) }}</span>
                        <div class="min-w-0 flex-1">
                            <div class="font-semibold text-slate-800 text-[13.5px] truncate">{{ $m->nama }} <span class="font-mono text-slate-400 font-normal text-[12px]">{{ $m->nim }}</span></div>
                            <div class="text-[12px] text-slate-500">{{ $u->judulLengkap() }} · {{ $ud->peranLabel() }}</div>
                        </div>
                        <x-status-chip :status="$u->status" />
                    </div>
                    <p class="text-[12.5px] text-slate-600 mt-2 line-clamp-2">{{ $u->judul }}</p>
                    @if ($u->jadwal_mulai)
                        <div class="mt-2 flex flex-wrap gap-x-3 gap-y-1 text-[12.5px]">
                            <span class="font-semibold text-navy"><x-ikon n="clock" size="13" class="inline -mt-0.5" /> {{ $u->jadwal_mulai->translatedFormat('D, j M Y · H:i') }}</span>
                            <span class="text-slate-500"><x-ikon n="map-pin" size="13" class="inline -mt-0.5" /> {{ $u->ruang }}</span>
                            @if ($u->tautan_daring)<a href="{{ $u->tautan_daring }}" target="_blank" rel="noopener" class="link">tautan daring</a>@endif
                        </div>
                    @endif
                    @if ($u->hasil)
                        <div class="mt-2 flex items-center gap-2 text-[12.5px]"><span class="chip {{ $u->hasil->chip() }}">{{ $u->hasil->label() }}</span><span class="tabular-nums font-semibold">{{ number_format((float) $u->nilai, 2, ',', '.') }}</span>
                            @if ($u->batas_revisi && $u->status === S::Selesai)<span class="text-slate-400">· revisi s.d. {{ $u->batas_revisi->translatedFormat('j M') }}</span>@endif
                            <a href="{{ route('ujian.berita-acara', $u) }}" target="_blank" class="link ml-auto">Berita acara</a></div>
                    @endif

                    {{-- Aksi --}}
                    <div class="mt-3 pt-2.5 border-t border-slate-100 flex flex-wrap items-center gap-2">
                        @if ($u->status === S::Dijadwalkan)
                            <button wire:click="naskah({{ $ud->id }})" @class(['btn btn-sm', 'btn-ghost' => ! $ud->naskah_diterima_at, '!bg-emerald-600 !text-white' => $ud->naskah_diterima_at])><x-ikon :n="$ud->naskah_diterima_at ? 'check-circle' : 'book'" size="14" />{{ $ud->naskah_diterima_at ? 'Naskah diterima' : 'Konfirmasi naskah diterima' }}</button>
                            <span class="text-[11.5px] text-slate-400">batas {{ $layanan->batasNaskah($u)->translatedFormat('D, j M') }}</span>
                        @elseif ($u->status === S::Berlangsung)
                            @if (in_array($ud->kehadiran, ['luring', 'daring'], true))
                                <button wire:click="buka('nilai', {{ $ud->id }})" @class(['btn btn-sm', 'btn-gold' => ! $ud->dinilai_at, 'btn-ghost' => $ud->dinilai_at])><x-ikon n="award" size="14" />{{ $ud->dinilai_at ? 'Ubah nilai ('.number_format((float) $ud->nilai, 1, ',', '.').')' : 'Isi nilai' }}</button>
                            @else
                                <span class="text-[12px] text-slate-400">Tercatat tidak hadir</span>
                            @endif
                            @if ($ud->peran === 'ketua')<button wire:click="buka('kunci', {{ $ud->id }})" class="btn btn-sm ml-auto"><x-ikon n="lock" size="14" />Kunci keputusan</button>@endif
                        @elseif ($u->dalamRevisi())
                            @if ($ud->revisi_status === 'menunggu')
                                <button wire:click="buka('revisi', {{ $ud->id }})" class="btn btn-gold btn-sm"><x-ikon n="file" size="14" />Periksa revisi v{{ $rev?->versi }}</button>
                            @else
                                <span class="text-[12px] {{ $ud->revisi_status === 'setuju' ? 'text-emerald-700' : 'text-slate-500' }}">{{ ['setuju' => 'Anda menyetujui revisi', 'perbaiki' => 'Menunggu perbaikan mahasiswa', null => 'Menunggu mahasiswa mengunggah revisi'][$ud->revisi_status] }}</span>
                            @endif
                            <span class="text-[11.5px] text-slate-400 ml-auto">{{ $u->dosen->where('revisi_status', 'setuju')->count() }}/4 setuju</span>
                        @else
                            <span class="text-[12px] text-slate-400">{{ $u->status === S::Terverifikasi ? 'Menunggu penetapan penguji' : ($u->status === S::PengujiDitetapkan ? 'Menunggu jadwal dari staf' : '') }}</span>
                        @endif
                    </div>

                    {{-- Panel --}}
                    @if ($buka && $aksi === 'nilai')
                        <form wire:submit="simpanNilai" class="mt-3 rounded-xl bg-gold-50/50 ring-1 ring-inset ring-gold/30 p-3">
                            <div class="grid gap-1.5">
                                @foreach ($rubrik as $r)
                                    <label class="flex items-center gap-2 text-[12.5px]">
                                        <span class="flex-1">{{ $r['nama'] }} <span class="text-slate-400">({{ $r['bobot'] }}%)</span></span>
                                        <input type="number" min="1" max="100" step="0.5" wire:model="skor.{{ $r['kode'] }}" class="field !w-20 !h-8 text-right tabular-nums">
                                    </label>
                                    @error('skor.'.$r['kode'])<p class="err text-right -mt-1">{{ $message }}</p>@enderror
                                @endforeach
                            </div>
                            @if ($rubrikArtikel)
                                <div class="eyebrow mt-3 mb-1.5 flex flex-wrap items-center gap-1.5">Publikasi ilmiah (Lamp. 30)
                                    @if ($artikel)<span class="normal-case tracking-normal font-normal text-slate-500">· {{ $artikel->venue }}, {{ $artikel->peringkatLabel() }}@if ($artikel->loa) · <a href="{{ route('berkas.show', [$artikel->loa, 'lihat' => 1]) }}" target="_blank" class="link">LoA</a>@endif</span>@endif</div>
                                <div class="grid gap-1.5">
                                    @foreach ($rubrikArtikel as $r)
                                        <label class="flex items-center gap-2 text-[12.5px]">
                                            <span class="flex-1">{{ $r['nama'] }} <span class="text-slate-400">({{ $r['bobot'] }}%)</span></span>
                                            <input type="number" min="1" max="100" step="0.5" wire:model="skor.{{ $r['kode'] }}" class="field !w-20 !h-8 text-right tabular-nums">
                                        </label>
                                        @error('skor.'.$r['kode'])<p class="err text-right -mt-1">{{ $message }}</p>@enderror
                                    @endforeach
                                </div>
                            @endif
                            <textarea wire:model="catatan" rows="2" class="field mt-2" placeholder="Catatan / bagian yang perlu direvisi (opsional)"></textarea>
                            <div class="flex gap-2 mt-2 justify-end"><button type="button" wire:click="tutup" class="btn btn-ghost btn-sm">Batal</button><button class="btn btn-sm"><x-ikon n="check" size="14" />Simpan nilai</button></div>
                        </form>
                    @elseif ($buka && $aksi === 'kunci')
                        <form wire:submit="kunci" class="mt-3 rounded-xl bg-navy-50/60 ring-1 ring-inset ring-navy-100 p-3">
                            <ul class="text-[12.5px] space-y-0.5 mb-2">
                                @foreach ($u->dosen as $d)<li class="flex gap-2"><span class="text-slate-400 w-[130px] shrink-0">{{ $d->peranLabel() }}</span><span class="flex-1 truncate">{{ $d->dosen->nama }}</span><span class="tabular-nums font-semibold">{{ $d->nilai !== null ? number_format((float) $d->nilai, 1, ',', '.') : ($d->kehadiran === 'tidak' ? 'tidak hadir' : '—') }}</span></li>@endforeach
                            </ul>
                            @if ($hambatanKunci)
                                <ul class="text-[12px] text-amber-700">@foreach ($hambatanKunci as $h)<li>• {{ $h }}</li>@endforeach</ul>
                            @else
                                <div class="flex flex-wrap gap-1.5">
                                    @foreach (H::cases() as $h)<label class="pilihan"><input type="radio" wire:model="hasil" value="{{ $h->value }}" class="sr-only">{{ $h->label() }}</label>@endforeach
                                </div>
                                @error('hasil')<p class="err">{{ $message }}</p>@enderror
                                <textarea wire:model="catatan" rows="2" class="field mt-2" placeholder="Catatan berita acara (opsional)"></textarea>
                            @endif
                            <div class="flex gap-2 mt-2 justify-end"><button type="button" wire:click="tutup" class="btn btn-ghost btn-sm">Batal</button><button class="btn btn-sm" @disabled($hambatanKunci) wire:confirm="Kunci keputusan? Nilai tidak bisa diubah lagi."><x-ikon n="lock" size="14" />Kunci</button></div>
                        </form>
                    @elseif ($buka && $aksi === 'revisi')
                        <div class="mt-3 rounded-xl bg-gold-50/50 ring-1 ring-inset ring-gold/30 p-3">
                            @if ($rev)
                                <div class="text-[12.5px] flex flex-wrap items-center gap-2"><x-ikon n="file" size="14" class="text-navy" />Versi {{ $rev->versi }} · {{ $rev->created_at->translatedFormat('j M H:i') }}
                                    @if ($rev->berkas)<a href="{{ route('berkas.show', [$rev->berkas, 'lihat' => 1]) }}" target="_blank" class="link">buka naskah</a>@endif</div>
                                @if ($rev->catatan)<p class="text-[12px] text-slate-500 mt-1">“{{ $rev->catatan }}”</p>@endif
                            @endif
                            <textarea wire:model="catatan" rows="2" class="field mt-2" placeholder="Catatan (wajib bila masih perlu diperbaiki)"></textarea>
                            @error('catatan')<p class="err">{{ $message }}</p>@enderror
                            <div class="flex gap-2 mt-2 justify-end">
                                <button type="button" wire:click="putuskanRevisi(false)" class="btn btn-ghost btn-sm !text-rose-700"><x-ikon n="x" size="14" />Perlu perbaikan</button>
                                <button type="button" wire:click="putuskanRevisi(true)" class="btn btn-sm"><x-ikon n="check" size="14" />Setujui revisi</button>
                            </div>
                        </div>
                    @endif
                </section>
            @empty
                <div class="card lg:col-span-2"><x-kosong ikon="award" judul="{{ $tab === 'aktif' ? 'Tidak ada seminar berjalan' : 'Belum ada riwayat' }}" pesan="Seminar mahasiswa bimbingan dan yang Anda uji akan muncul di sini." /></div>
            @endforelse
        </div>
    @endif
</div>
