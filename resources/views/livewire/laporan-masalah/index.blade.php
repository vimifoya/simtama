@php use App\Models\LaporanMasalah as L; $wa = \App\Support\KontakProdi::wa(); $emailProdi = pengaturan('prodi.email'); @endphp
<div class="flex flex-col gap-3 max-w-3xl" x-data x-init="$wire.perangkat = { layar: screen.width + '×' + screen.height, jendela: innerWidth + '×' + innerHeight, pwa: matchMedia('(display-mode: standalone)').matches || navigator.standalone === true ? 'ya' : 'tidak', bahasa: navigator.language, koneksi: navigator.connection?.effectiveType || '' }">
    <x-kepala sub="Untuk masalah sistem: error, tombol tidak jalan, tampilan rusak, atau lambat.">
        @if ($aktif && ! $baru)
            <button wire:click="$set('baru', true)" class="btn"><x-ikon n="plus" size="15" />Laporkan masalah</button>
        @endif
    </x-kepala>

    @if ($baru)
        @if (! $aktif)
            <section class="card"><x-kosong ikon="alert" judul="Laporan masalah sedang tidak dibuka" class="!py-5" /></section>
        @else
            <form wire:submit="kirim" class="card flex flex-col gap-3"
                  x-data="{ tempel(e) { const f = [...(e.clipboardData?.files || [])].filter(x => x.type.startsWith('image/')); if (f.length) { e.preventDefault(); $wire.uploadMultiple('unggahan', f) } } }"
                  x-on:paste="tempel($event)">
                <div class="flex items-start gap-3 rounded-xl bg-amber-50 ring-1 ring-inset ring-amber-200 px-3 py-2.5 text-[12.5px] text-amber-900">
                    <x-ikon n="info" size="16" class="mt-0.5 shrink-0" />
                    <div>
                        <strong>Masalah berkas, nilai, jadwal, atau data?</strong> Hubungi staf prodi, bukan lewat sini.
                        <span class="flex flex-wrap gap-x-3 mt-0.5">
                            @if ($wa)<a href="https://wa.me/{{ $wa }}" target="_blank" rel="noopener" class="link">WhatsApp prodi</a>@endif
                            @if ($emailProdi)<a href="mailto:{{ $emailProdi }}" class="link">{{ $emailProdi }}</a>@endif
                        </span>
                    </div>
                </div>

                <div>
                    <span class="label">Jenis masalah</span>
                    <div class="flex flex-wrap gap-1.5">
                        @foreach ($daftarJenis as $j)
                            <label class="pilihan"><input type="radio" wire:model="jenis" value="{{ $j }}" class="cek"> {{ $j }}</label>
                        @endforeach
                    </div>
                    @error('jenis')<p class="err">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="label" for="isi-masalah">Apa yang terjadi?</label>
                    <textarea id="isi-masalah" wire:model="isi" rows="4" class="field" placeholder="Contoh: setelah menekan Simpan di halaman Bimbingan, muncul halaman error."></textarea>
                    @error('isi')<p class="err">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="label" for="langkah-masalah">Apa yang dilakukan sebelum itu? <span class="font-normal text-slate-400">(opsional)</span></label>
                    <textarea id="langkah-masalah" wire:model="langkah" rows="2" class="field" placeholder="Langkah yang ditempuh, berkas yang diunggah, dsb."></textarea>
                    @error('langkah')<p class="err">{{ $message }}</p>@enderror
                </div>
                <div>
                    <span class="label">Tangkapan layar <span class="font-normal text-slate-400">(opsional, maks. {{ \App\Services\LayananLaporanMasalah::MAKS_LAMPIRAN }}; bisa ditempel dengan Ctrl+V)</span></span>
                    <div class="flex flex-wrap items-center gap-2">
                        @foreach ($tangkapan as $i => $t)
                            <div class="relative" wire:key="tk{{ $i }}">
                                <img src="{{ $t->temporaryUrl() }}" alt="Tangkapan layar {{ $i + 1 }}" class="h-20 w-28 object-cover rounded-lg ring-1 ring-slate-200">
                                <button type="button" wire:click="hapusTangkapan({{ $i }})" class="absolute -top-1.5 -right-1.5 w-6 h-6 rounded-full bg-white ring-1 ring-slate-300 flex items-center justify-center text-slate-500 hover:text-rose-600" aria-label="Hapus"><x-ikon n="x" size="12" /></button>
                            </div>
                        @endforeach
                        @if (count($tangkapan) < \App\Services\LayananLaporanMasalah::MAKS_LAMPIRAN)
                            <label class="h-20 w-28 rounded-lg ring-1 ring-dashed ring-slate-300 hover:ring-navy-300 flex flex-col items-center justify-center gap-1 text-[11.5px] text-slate-500 cursor-pointer">
                                <x-ikon n="plus" size="16" />Tambah gambar
                                <input type="file" wire:model="unggahan" accept="image/*" multiple class="sr-only">
                            </label>
                        @endif
                        <span wire:loading wire:target="unggahan" class="text-[11.5px] text-slate-400">Mengunggah…</span>
                    </div>
                    @error('unggahan.*')<p class="err">{{ $message }}</p>@enderror
                    @error('tangkapan')<p class="err">{{ $message }}</p>@enderror
                    @error('tangkapan.*')<p class="err">{{ $message }}</p>@enderror
                </div>
                <div class="flex flex-wrap items-center gap-2 pt-1">
                    @if ($sisa < 1)<span class="text-[12px] text-amber-700">Batas laporan hari ini sudah tercapai.</span>@endif
                    @if ($daftar->isNotEmpty())<button type="button" wire:click="$set('baru', false)" class="btn btn-ghost ml-auto">Batal</button>@endif
                    <button class="btn {{ $daftar->isEmpty() ? 'ml-auto' : '' }}" wire:loading.attr="disabled" wire:target="kirim,unggahan" @disabled($sisa < 1)><x-ikon n="send" size="15" />Kirim ke admin</button>
                </div>
            </form>
        @endif
    @endif

    @if ($daftar->isNotEmpty())
        <section class="card !p-0 overflow-hidden">
            <div class="px-4 pt-3 pb-2 card-title">Laporanku</div>
            <ul class="divide-y divide-slate-100">
                @foreach ($daftar as $l)
                    @php $st = $l->statusTampil(); @endphp
                    <li wire:key="l{{ $l->id }}">
                        <button type="button" wire:click="bukaLaporan({{ $l->id }})" class="w-full text-left px-4 py-2.5 flex flex-wrap items-center gap-x-2 gap-y-1 hover:bg-slate-50">
                            <span class="font-mono text-[12px] text-slate-500">{{ $l->label() }}</span>
                            <span class="chip {{ $st->chipStatus() }}">{{ $st->labelStatus() }}</span>
                            <span class="text-[13px] text-slate-700 truncate flex-1 min-w-[160px]">{{ \Illuminate\Support\Str::limit($l->isi, 90) }}</span>
                            <span class="text-[11.5px] text-slate-400">{{ $l->created_at->translatedFormat('j M Y H:i') }}</span>
                        </button>
                        @if ($terbuka && $terbuka->id === $l->id)
                            <div class="px-4 pb-4 pt-1 bg-slate-50/60">
                                <div class="text-[12.5px] text-slate-500 mb-1">{{ $l->jenis }}</div>
                                <p class="text-[13px] text-slate-700 whitespace-pre-line">{{ $l->isi }}</p>
                                @if ($l->langkah)<p class="text-[12.5px] text-slate-500 whitespace-pre-line mt-1"><strong>Sebelumnya:</strong> {{ $l->langkah }}</p>@endif
                                @if ($l->lampiran)
                                    <div class="flex flex-wrap gap-2 mt-2">
                                        @foreach ($l->berkasLampiran() as $b)
                                            <a href="{{ route('berkas.show', [$b, 'lihat' => 1]) }}" target="_blank"><img src="{{ route('berkas.show', [$b, 'tampil' => 1]) }}" alt="Tangkapan layar" class="h-16 w-24 object-cover rounded-md ring-1 ring-slate-200"></a>
                                        @endforeach
                                    </div>
                                @endif
                                @if ($l->induk)
                                    <div class="mt-2 rounded-lg bg-sky-50 ring-1 ring-inset ring-sky-200 px-3 py-2 text-[12.5px] text-sky-900">Digabung dengan laporan {{ $l->induk->label() }} yang membahas masalah yang sama. Status mengikuti laporan itu.</div>
                                @endif

                                @php $tanggapan = $terbuka->tanggapan->merge($terbuka->induk?->tanggapan->where('dari_admin', true) ?? collect())->sortBy('created_at'); @endphp
                                @if ($tanggapan->isNotEmpty())
                                    <ol class="mt-3 flex flex-col gap-2">
                                        @foreach ($tanggapan as $t)
                                            <li @class(['rounded-lg px-3 py-2 text-[13px] ring-1 ring-inset', 'bg-white ring-slate-200 mr-6' => $t->dari_admin, 'bg-navy-50 ring-navy-100 ml-6' => ! $t->dari_admin])>
                                                <div class="text-[11.5px] text-slate-500 mb-0.5"><strong class="text-slate-700">{{ $t->dari_admin ? 'Admin' : 'Kamu' }}</strong> · {{ $t->created_at->translatedFormat('j M H:i') }}@if ($t->status) · <span class="chip {{ L::STATUS[$t->status][1] ?? 'chip-neutral' }} !text-[10.5px]">{{ L::STATUS[$t->status][0] ?? $t->status }}</span>@endif</div>
                                                @if ($t->isi)<div class="whitespace-pre-line text-slate-700">{{ $t->isi }}</div>@endif
                                            </li>
                                        @endforeach
                                    </ol>
                                @endif

                                @if ($st->status === 'selesai' && $l->status !== 'ditutup')
                                    <div class="mt-3 rounded-xl bg-emerald-50 ring-1 ring-inset ring-emerald-200 p-3">
                                        <div class="text-[13px] font-bold text-emerald-900">Sudah beres?</div>
                                        @if ($belum)
                                            <textarea wire:model="catatan" rows="2" class="field mt-2" placeholder="Apa yang masih bermasalah?"></textarea>
                                            @error('catatan')<p class="err">{{ $message }}</p>@enderror
                                        @endif
                                        <div class="flex flex-wrap gap-2 mt-2">
                                            <button wire:click="konfirmasi(true)" class="btn btn-sm"><x-ikon n="check" size="14" />Ya, sudah beres</button>
                                            @if ($belum)
                                                <button wire:click="konfirmasi(false)" class="btn btn-ghost btn-sm">Kirim, buka lagi</button>
                                            @else
                                                <button wire:click="$set('belum', true)" class="btn btn-ghost btn-sm">Belum</button>
                                            @endif
                                        </div>
                                    </div>
                                @elseif (! in_array($st->status, ['ditutup', 'tidak_bisa_diulang'], true) && $l->status !== 'ditutup')
                                    <form wire:submit="balas" class="mt-3 flex flex-col gap-2">
                                        @if ($st->status === 'menunggu_info')<div class="text-[12.5px] font-semibold text-amber-800">Admin menunggu informasi darimu.</div>@endif
                                        <textarea wire:model="balasan" rows="2" class="field" placeholder="Tambahkan informasi untuk admin"></textarea>
                                        @error('balasan')<p class="err">{{ $message }}</p>@enderror
                                        <div class="flex justify-end"><button class="btn btn-sm"><x-ikon n="send" size="14" />Kirim</button></div>
                                    </form>
                                @endif
                            </div>
                        @endif
                    </li>
                @endforeach
            </ul>
        </section>
    @endif
</div>
