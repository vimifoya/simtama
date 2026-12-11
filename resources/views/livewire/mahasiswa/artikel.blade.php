@php
    $acc = $accArtikel?->status === 'disetujui';
    $adaSubmit = $daftar->isNotEmpty();
    $k = fn (bool $selesai, bool $aktif) => $selesai ? 'selesai' : ($aktif ? 'aktif' : 'nanti');
    $langkah = [
        ['Persetujuan PU & PP', $k($acc, true), $accArtikel?->selesai_at?->translatedFormat('j M')],
        ['Submit', $k($adaSubmit, $acc), $daftar->last()?->tgl_submit?->translatedFormat('j M')],
        ['Review', $k((bool) $loa, $adaSubmit), null],
        ['LoA', $k((bool) $loa, false), $loa?->tgl_diterima?->translatedFormat('j M')],
        ['Sidang', $k(false, (bool) $loa), null],
    ];
@endphp
<div class="grid gap-4 xl:grid-cols-[minmax(0,1.65fr)_minmax(0,1fr)] items-start">
    <div class="flex flex-col gap-4 min-w-0">
        <section class="card">
            <div class="flex flex-wrap items-start gap-3 mb-4">
                <span class="w-10 h-10 rounded-xl bg-navy text-gold flex items-center justify-center shrink-0"><x-ikon n="file" size="19" /></span>
                <div class="min-w-0 flex-1">
                    <div class="card-title">Publikasi artikel ilmiah</div>
                    <div class="card-sub line-clamp-2">{{ $s->judul }}</div>
                </div>
                @if ($loa)<span class="chip chip-ok">LoA · {{ $loa->venue }}</span>@endif
            </div>
            <x-langkah :langkah="$langkah" />

            @if (! $acc)
                <div class="mt-4 rounded-lg bg-gold-50 ring-1 ring-inset ring-gold/30 px-3 py-2.5 text-[13px] text-navy flex flex-wrap items-center gap-2">
                    <x-ikon n="info" size="15" class="shrink-0" />
                    <span class="flex-1 min-w-[200px]">{{ $accArtikel?->status === 'menunggu' ? 'Persetujuan submit artikel sedang diproses PU dan PP.' : 'Sebelum submit, artikel harus disetujui PU dan PP (min. '.pengaturan('bimbingan.min_log').' log bimbingan artikel).' }}</span>
                    <a href="{{ route('mahasiswa.bimbingan') }}" wire:navigate class="btn btn-gold btn-sm">Ke Bimbingan</a>
                </div>
            @elseif (! $hambatan && ! $form)
                <div class="mt-4 pt-3 border-t border-slate-100 flex flex-wrap items-center gap-2">
                    <span class="muted">{{ $adaSubmit ? 'Artikel sebelumnya ditolak? Kirim ke jurnal/prosiding lain.' : 'Artikel sudah disetujui PU & PP untuk disubmit.' }}</span>
                    <button wire:click="baru" class="btn btn-gold ml-auto"><x-ikon n="plus" size="16" />Catat pengiriman</button>
                </div>
            @endif
        </section>

        @if ($form)
            <x-form-panel wire:submit="simpan" judul="Catat pengiriman artikel" ikon="send">
                @error('artikel')<p class="err mb-2">{{ $message }}</p>@enderror
                <div class="grid gap-3 grid-cols-2">
                    <div class="col-span-2"><label class="label">Judul artikel</label><input wire:model="judul" class="field">@error('judul')<p class="err">{{ $message }}</p>@enderror</div>
                    <div class="col-span-2 sm:col-span-1"><label class="label">Nama jurnal / prosiding</label><input wire:model="venue" class="field" placeholder="mis. Jurnal Rekursif">@error('venue')<p class="err">{{ $message }}</p>@enderror</div>
                    <div class="col-span-2 sm:col-span-1"><label class="label">Jenis</label>
                        <div class="flex gap-1.5">@foreach (\App\Models\Artikel::JENIS as $kj => $vj)<label class="pilihan flex-1"><input type="radio" wire:model.live="jenis" value="{{ $kj }}" class="text-navy focus:ring-navy-600">{{ $kj === 'jurnal' ? 'Jurnal' : 'Prosiding int.' }}</label>@endforeach</div></div>
                    <div class="col-span-2 sm:col-span-1"><label class="label">Peringkat</label>
                        <select wire:model="peringkat" class="field"><option value="">Pilih…</option>
                            @foreach ($peringkatList as $kp => [$lp])
                                @continue($jenis === 'jurnal' && ! str_starts_with($kp, 'sinta') || $jenis === 'prosiding' && str_starts_with($kp, 'sinta'))
                                <option value="{{ $kp }}">{{ $lp }}</option>
                            @endforeach
                        </select>@error('peringkat')<p class="err">{{ $message }}</p>@enderror</div>
                    <div class="col-span-2 sm:col-span-1"><label class="label">Tanggal submit</label><input wire:model="tglSubmit" type="date" max="{{ today()->toDateString() }}" class="field">@error('tglSubmit')<p class="err">{{ $message }}</p>@enderror</div>
                    <div class="col-span-2"><label class="label">Tautan jurnal / halaman submission (opsional)</label><input wire:model="url" class="field" placeholder="https://">@error('url')<p class="err">{{ $message }}</p>@enderror</div>
                    <div class="col-span-2">
                        <label class="flex items-center gap-3 rounded-xl border-2 border-dashed border-slate-300 bg-slate-50 px-3 py-2.5 cursor-pointer hover:border-navy-300">
                            <span class="w-8 h-8 rounded-lg bg-white ring-1 ring-slate-200 text-navy-300 flex items-center justify-center"><x-ikon n="upload" size="16" /></span>
                            <span class="min-w-0"><span class="block text-[13px] font-semibold text-navy truncate">{{ $naskah ? $naskah->getClientOriginalName() : 'Naskah artikel yang disubmit' }}</span><span class="block text-[11.5px] text-slate-400">PDF/Word · maks {{ $maksMb }} MB</span></span>
                            <input type="file" wire:model="naskah" class="sr-only" accept=".pdf,.doc,.docx">
                        </label>@error('naskah')<p class="err">{{ $message }}</p>@enderror
                    </div>
                </div>
                <div class="flex gap-2 mt-4 pt-3 border-t border-slate-100">
                    <button class="btn" wire:loading.attr="disabled" wire:target="naskah,simpan"><x-ikon n="check" size="15" />Simpan</button>
                    <button type="button" wire:click="$set('form', false)" class="btn btn-ghost">Batal</button>
                </div>
            </x-form-panel>
        @endif

        @foreach ($daftar as $a)
            @php [$lbl, $chip] = \App\Models\Artikel::STATUS[$a->status]; $bisa = $a->berjalan() || $a->status === 'diterima'; @endphp
            <article class="card" wire:key="a{{ $a->id }}">
                <div class="flex items-start gap-3">
                    <div class="min-w-0 flex-1">
                        <div class="font-bold text-navy leading-snug">{{ $a->venue }}</div>
                        <div class="text-[12px] text-slate-500">{{ \App\Models\Artikel::JENIS[$a->jenis] }} · {{ $a->peringkatLabel() }} · submit {{ $a->tgl_submit->translatedFormat('j M Y') }}
                            @if ($a->url) · <a href="{{ $a->url }}" target="_blank" rel="noopener" class="link">tautan</a>@endif</div>
                        <div class="text-[12.5px] text-slate-600 mt-0.5 line-clamp-2">{{ $a->judul }}</div>
                    </div>
                    <span class="chip {{ $chip }} shrink-0">{{ $lbl }}</span>
                </div>

                <ol class="mt-3 relative border-l-2 border-slate-100 ml-1.5 space-y-2">
                    @foreach ($a->riwayat as $r)
                        <li class="pl-4 relative text-[12.5px]">
                            <span @class(['absolute -left-[7px] top-1 w-3 h-3 rounded-full ring-2 ring-white', 'bg-emerald-500' => in_array($r->status, ['diterima', 'terbit']), 'bg-rose-500' => $r->status === 'ditolak', 'bg-gold' => in_array($r->status, ['review', 'revisi']), 'bg-slate-300' => $r->status === 'disubmit'])></span>
                            <span class="font-semibold text-slate-700">{{ \App\Models\Artikel::STATUS[$r->status][0] }}</span> <span class="text-slate-400">· {{ $r->tanggal->translatedFormat('j M Y') }}</span>
                            @if ($r->berkas)· <a href="{{ route('berkas.show', [$r->berkas, 'lihat' => 1]) }}" target="_blank" class="link">{{ $r->status === 'diterima' ? 'LoA' : 'berkas' }}</a>@endif
                            @if ($r->catatan)<div class="text-slate-500">{{ $r->catatan }}</div>@endif
                        </li>
                    @endforeach
                </ol>

                @if ($bisa)
                    @if ($pilihId === $a->id)
                        <form wire:submit="perbarui" class="mt-3 rounded-xl bg-slate-50 ring-1 ring-inset ring-slate-200 p-3 grid gap-2 sm:grid-cols-2 animate-muncul">
                            <div class="sm:col-span-2 flex flex-wrap gap-1.5">
                                @foreach ($a->status === 'diterima' ? ['terbit'] : ['review', 'revisi', 'diterima', 'ditolak'] as $st)
                                    <label class="pilihan"><input type="radio" wire:model.live="status" value="{{ $st }}" class="text-navy focus:ring-navy-600">{{ \App\Models\Artikel::STATUS[$st][0] }}</label>
                                @endforeach
                            </div>
                            <div><label class="label">Tanggal</label><input wire:model="tanggal" type="date" max="{{ today()->toDateString() }}" class="field">@error('tanggal')<p class="err">{{ $message }}</p>@enderror</div>
                            <div>
                                <label class="label">{{ $status === 'diterima' ? 'Letter of Acceptance (wajib)' : 'Bukti (opsional)' }} <span class="font-normal text-slate-400">· maks {{ $maksRiwayat }} MB</span></label>
                                <label class="btn btn-ghost w-full cursor-pointer justify-start">
                                    <x-ikon n="upload" size="14" /><span class="truncate">{{ $berkas ? $berkas->getClientOriginalName() : 'Pilih berkas' }}</span>
                                    <input type="file" wire:model="berkas" class="sr-only">
                                </label>@error('berkas')<p class="err">{{ $message }}</p>@enderror
                            </div>
                            <div class="sm:col-span-2"><input wire:model="catatan" class="field" placeholder="{{ in_array($status, ['revisi', 'ditolak']) ? 'Ringkasan keputusan/masukan dari jurnal (wajib)' : 'Catatan (opsional)' }}">@error('catatan')<p class="err">{{ $message }}</p>@enderror</div>
                            <div class="sm:col-span-2 flex gap-2 justify-end"><button type="button" wire:click="$set('pilihId', null)" class="btn btn-ghost btn-sm">Batal</button><button class="btn btn-sm" wire:loading.attr="disabled" wire:target="berkas,perbarui"><x-ikon n="check" size="14" />Simpan</button></div>
                        </form>
                    @else
                        <div class="flex flex-wrap gap-2 mt-3 pt-3 border-t border-slate-100">
                            @if ($a->naskah)<a href="{{ route('berkas.show', [$a->naskah, 'lihat' => 1]) }}" target="_blank" class="btn btn-ghost btn-sm"><x-ikon n="file" size="14" />Naskah</a>@endif
                            <button wire:click="pilih({{ $a->id }})" class="btn btn-sm ml-auto"><x-ikon n="pencil" size="14" />{{ $a->status === 'diterima' ? 'Tandai terbit' : 'Perbarui status' }}</button>
                        </div>
                    @endif
                @endif
            </article>
        @endforeach
        @if (! $adaSubmit && $acc && ! $form)
            <div class="card"><x-kosong ikon="send" judul="Belum ada artikel yang disubmit" pesan="Catat setiap pengiriman ke jurnal/prosiding beserta perkembangannya sampai LoA." class="!py-5" /></div>
        @endif
    </div>

    <aside class="flex flex-col gap-4 min-w-0">
        <section class="card">
            <div class="card-title mb-2">Ketentuan publikasi</div>
            <ul class="space-y-1.5 text-[12.5px] text-slate-600">
                <li class="flex gap-2"><x-ikon n="check" size="14" class="text-navy-300 mt-0.5 shrink-0" />Jurnal terakreditasi Sinta 1–4 atau prosiding konferensi internasional.</li>
                <li class="flex gap-2"><x-ikon n="check" size="14" class="text-navy-300 mt-0.5 shrink-0" />Penulis pertama mahasiswa, pembimbing penulis kedua & korespondensi. Penulis lain perlu pernyataan kontribusi.</li>
                <li class="flex gap-2"><x-ikon n="check" size="14" class="text-navy-300 mt-0.5 shrink-0" />Simpan korespondensi dan bukti bayar: keduanya syarat sidang.</li>
                <li class="flex gap-2"><x-ikon n="check" size="14" class="text-navy-300 mt-0.5 shrink-0" />Sidang paling cepat {{ pengaturan('sidang.publikasi_min_bulan') }} bulan dan paling lambat {{ pengaturan('sidang.publikasi_maks_bulan') }} bulan setelah Sempro (lewat → surat keterangan PU & PP).</li>
            </ul>
        </section>
        @if ($loa)
            <section class="card !py-3 bg-emerald-50/60 ring-emerald-200">
                <p class="text-[13px] text-emerald-800 flex gap-2"><x-ikon n="check-circle" size="16" class="mt-0.5 shrink-0" />LoA tercatat. Minta rekomendasi sidang di menu Bimbingan, lalu daftar di menu Seminar & sidang.</p>
            </section>
        @endif
    </aside>
</div>
