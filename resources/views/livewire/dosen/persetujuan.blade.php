<div class="flex flex-col gap-4">
    @if ($detail)
        <section class="card flex flex-wrap items-center gap-3">
            <a href="{{ route('dosen.persetujuan') }}" wire:navigate class="btn btn-ghost btn-icon" aria-label="Semua mahasiswa"><x-ikon n="arrow-left" size="16" /></a>
            <div class="min-w-0 flex-1">
                <div class="font-bold text-slate-800">{{ $detail->mahasiswa->nama }} <span class="font-mono text-[12px] text-slate-400">{{ $detail->mahasiswa->nim }}</span></div>
                <div class="text-[12.5px] text-slate-600 line-clamp-1">{{ $detail->judul }}</div>
            </div>
            <span class="chip chip-navy">{{ $detail->tahap->label() }}</span>
        </section>
    @endif

    @if ($accMenunggu->isNotEmpty())
        <section>
            <x-kepala judul="Permohonan persetujuan" :sub="$accMenunggu->count().' menunggu Anda'" class="mb-2" />
            <div class="grid gap-3 lg:grid-cols-2">
                @foreach ($accMenunggu as $ps)
                    @php $p = $ps->permohonan; $s = $p->skripsi; @endphp
                    <article class="card border-t-[3px] border-gold" wire:key="acc{{ $ps->id }}">
                        <div class="flex items-start gap-2.5">
                            <span class="w-9 h-9 rounded-lg bg-navy text-gold flex items-center justify-center shrink-0 text-[12px] font-extrabold">{{ strtoupper($ps->peran) }}</span>
                            <div class="min-w-0 flex-1">
                                <div class="font-bold text-slate-800 leading-tight">{{ $s->mahasiswa->nama }} <span class="chip chip-navy ml-1 align-middle">{{ $p->aturan()['judul'] }}</span></div>
                                <div class="text-[12.5px] text-slate-600 leading-snug mt-0.5 line-clamp-2">{{ $s->judul }}</div>
                            </div>
                        </div>
                        @if ($p->perubahan())<x-isi-perubahan :p="$p" class="mt-2" />@elseif ($p->catatan)<p class="text-[12.5px] text-slate-500 mt-2">“{{ $p->catatan }}”</p>@endif
                        <x-acc-status :p="$p" class="mt-3" />
                        @if ($accId === $ps->id)
                            <div class="mt-3 animate-muncul"><textarea wire:model="catatan" rows="2" class="field" placeholder="Apa yang perlu diperbaiki?"></textarea>@error('catatan')<p class="err">{{ $message }}</p>@enderror
                                <div class="flex gap-2 mt-2"><button wire:click="putuskanAcc({{ $ps->id }}, false)" class="btn btn-danger btn-sm">Kembalikan</button><button wire:click="$set('accId', null)" class="btn btn-ghost btn-sm">Batal</button></div></div>
                        @else
                            <div class="flex flex-wrap gap-2 mt-3 pt-3 border-t border-slate-100">
                                @if ($p->berkas)<a href="{{ route('berkas.show', $p->berkas) }}" target="_blank" class="btn btn-ghost btn-sm"><x-ikon n="file" size="14" />{{ $p->perubahan() ? 'Lampiran' : 'Naskah' }}</a>@endif
                                <button wire:click="$set('accId', {{ $ps->id }})" class="btn btn-ghost btn-sm ml-auto">Perlu perbaikan</button>
                                <button wire:click="putuskanAcc({{ $ps->id }}, true)" wire:confirm="Setujui {{ lcfirst($p->aturan()['judul']) }} ini?" class="btn btn-sm"><x-ikon n="check" size="14" />Setujui</button>
                            </div>
                        @endif
                    </article>
                @endforeach
            </div>
        </section>
    @endif

    <section>
        <x-kepala judul="Log bimbingan menunggu" :sub="$logMenunggu->count().' log'" class="mb-2">
            @if ($logMenunggu->count() > 1)<button wire:click="setujuiSemua" wire:confirm="Setujui semua log yang tampil?" class="btn btn-soft btn-sm"><x-ikon n="check" size="14" />Setujui semua</button>@endif
        </x-kepala>
        <div class="card !p-0 overflow-hidden divide-y divide-slate-100">
            @forelse ($logMenunggu as $log)
                <div class="px-4 py-3 flex flex-col sm:flex-row gap-3" wire:key="lm{{ $log->id }}">
                    <div class="min-w-0 flex-1">
                        <div class="text-[12px] text-slate-500"><span class="font-semibold text-slate-700">{{ $log->skripsi->mahasiswa->nama }}</span> · {{ $log->tanggal->translatedFormat('D, j M Y') }} · {{ $log->fase->label() }}</div>
                        <div class="font-semibold text-slate-800 text-[13.5px] leading-snug">{{ $log->topik }}</div>
                        @if ($log->uraian)<p class="text-[12.5px] text-slate-600 mt-0.5 line-clamp-3">{{ $log->uraian }}</p>@endif
                        @if ($log->berkas)<a href="{{ route('berkas.show', $log->berkas) }}" target="_blank" class="inline-flex items-center gap-1 text-[12px] text-navy-600 hover:underline mt-1"><x-ikon n="file" size="12" />{{ \Illuminate\Support\Str::limit($log->berkas->nama_asli, 36) }}</a>@endif
                        <input wire:model="tanggapan.{{ $log->id }}" class="field !h-8 mt-2 text-[12.5px]" placeholder="Tanggapan / saran (opsional)">
                    </div>
                    <div class="flex sm:flex-col gap-1.5 sm:w-28 shrink-0">
                        <button wire:click="putuskanLog({{ $log->id }}, true)" class="btn btn-sm flex-1"><x-ikon n="check" size="14" />Setujui</button>
                        <button wire:click="putuskanLog({{ $log->id }}, false)" class="btn btn-danger btn-sm flex-1">Tolak</button>
                    </div>
                </div>
            @empty
                <x-kosong ikon="check-circle" judul="Semua log sudah ditanggapi" class="!py-6" />
            @endforelse
        </div>
    </section>

    @if ($artikel->isNotEmpty())
        <section>
            <x-kepala judul="Publikasi artikel" :sub="$artikel->count().' pengiriman'" class="mb-2" />
            <div class="grid gap-2 lg:grid-cols-2">
                @foreach ($artikel as $a)
                    <article class="card !py-3" wire:key="ar{{ $a->id }}">
                        <div class="flex items-start gap-2">
                            <div class="min-w-0 flex-1"><div class="font-semibold text-navy text-[13.5px]">{{ $a->venue }}</div><div class="text-[12px] text-slate-500">{{ $a->peringkatLabel() }} · submit {{ $a->tgl_submit->translatedFormat('j M Y') }}</div></div>
                            <span class="chip {{ \App\Models\Artikel::STATUS[$a->status][1] }}">{{ \App\Models\Artikel::STATUS[$a->status][0] }}</span>
                        </div>
                        @if ($r = $a->riwayat->first())<p class="text-[12px] text-slate-500 mt-1">{{ $r->tanggal->translatedFormat('j M') }}: {{ $r->catatan ?? \App\Models\Artikel::STATUS[$r->status][0] }}</p>@endif
                        <div class="flex gap-2 mt-2">
                            @if ($a->naskah)<a href="{{ route('berkas.show', [$a->naskah, 'lihat' => 1]) }}" target="_blank" class="link text-[12px]">naskah</a>@endif
                            @if ($a->loa)<a href="{{ route('berkas.show', [$a->loa, 'lihat' => 1]) }}" target="_blank" class="link text-[12px]">LoA</a>@endif
                        </div>
                    </article>
                @endforeach
            </div>
        </section>
    @endif

    @if ($detail)
        <section>
            <x-kepala judul="Riwayat bimbingan" :sub="$detail->log->where('status', 'disetujui')->count().' disetujui (PU & PP)'" class="mb-2" />
            <div class="tbl-wrap">
                <table class="tbl tbl-r">
                    <thead><tr><th>Topik</th><th>Tanggal</th><th>Fase</th><th>Dengan</th><th>Status</th></tr></thead>
                    <tbody>
                    @forelse ($detail->log as $log)
                        @php [$lbl, $chip] = \App\Models\BimbinganLog::STATUS[$log->status]; @endphp
                        <tr wire:key="h{{ $log->id }}">
                            <td class="td-utama"><div class="font-semibold text-slate-800">{{ $log->topik }}</div>@if ($log->tanggapan)<div class="text-[12px] text-slate-500 line-clamp-1">↳ {{ $log->tanggapan }}</div>@endif</td>
                            <td data-label="Tanggal" class="whitespace-nowrap">{{ $log->tanggal->translatedFormat('j M Y') }}</td>
                            <td data-label="Fase">{{ $log->fase->label() }}</td>
                            <td data-label="Dengan">{{ strtoupper($detail->peranDosen($log->dosen) ?? '') }} {{ $log->dosen->nama }}</td>
                            <td data-label="Status"><span class="chip {{ $chip }}">{{ $lbl }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="5"><x-kosong ikon="book" judul="Belum ada log" class="!py-5" /></td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    @endif
</div>
