@php use App\Models\ReviewJudul as R; @endphp
<div class="flex flex-col gap-3">
    <x-kepala>
        <div class="flex gap-1.5">
            <button wire:click="$set('tab', 'menunggu')" @class(['tab', 'tab-on' => $tab === 'menunggu'])>Menunggu <span class="ml-1 opacity-70 tabular-nums">{{ $menunggu->count() }}</span></button>
            <button wire:click="$set('tab', 'riwayat')" @class(['tab', 'tab-on' => $tab === 'riwayat'])>Riwayat</button>
        </div>
    </x-kepala>

    @if ($tab === 'menunggu')
        @forelse ($menunggu as $r)
            @php $p = $r->pengajuan; $m = $p->mahasiswa; @endphp
            <section class="card" wire:key="r{{ $r->id }}">
                <div class="flex flex-wrap items-start gap-x-3 gap-y-2">
                    <x-avatar :user="$m->user" :nama="$m->nama" :size="10" />
                    <div class="min-w-0 flex-1">
                        <div class="text-[12.5px] text-slate-500"><span class="font-semibold text-slate-700">{{ $m->nama }}</span> · <span class="font-mono">{{ $m->nim }}</span></div>
                        <div class="font-bold text-navy leading-snug mt-0.5">{{ $p->judul }}</div>
                        <div class="flex flex-wrap gap-1 mt-1.5">
                            <span class="chip chip-navy">{{ R::PERAN[$r->peran_calon] }}</span>
                            <span class="chip chip-info">{{ $p->kbk }}</span>
                            <span class="chip chip-neutral">Jalur {{ $p->jalur->label() }}</span>
                            @if ($r->putaran > 1)<span class="chip chip-neutral">Kiriman ke-{{ $r->putaran }}</span>@endif
                            <span class="chip {{ $r->chip() }}"><x-ikon n="clock" size="12" />{{ $r->lewatTenggat() ? 'Lewat tenggat' : 'Tenggat' }} {{ $r->tenggat?->translatedFormat('j M') }}</span>
                        </div>
                    </div>
                    <button wire:click="buka({{ $r->id }})" @class(['btn btn-sm', 'btn-ghost' => $bukaId === $r->id])><x-ikon :n="$bukaId === $r->id ? 'x' : 'clipboard'" size="14" />{{ $bukaId === $r->id ? 'Tutup' : 'Review' }}</button>
                </div>

                @if ($buka && $buka->id === $r->id)
                    <div class="mt-3 pt-3 border-t border-slate-100">
                        <p class="text-[13px] text-slate-600 whitespace-pre-line">{{ $p->ringkasan }}</p>
                        <div class="flex flex-wrap gap-2 mt-2.5 items-center">
                            @if ($p->proposal)<a href="{{ route('berkas.show', $p->proposal) }}" target="_blank" class="btn btn-soft btn-sm"><x-ikon n="file" size="14" />Draf proposal</a>@endif
                            <span class="chip chip-neutral">{{ $m->sks_lulus }} SKS · IPK {{ $m->ipk ?? '-' }}</span>
                            @if ($p->alasan_usulan)<span class="text-[12.5px] text-slate-500"><strong>Alasan usulan:</strong> {{ $p->alasan_usulan }}</span>@endif
                        </div>
                        <x-judul-mirip :mirip="$mirip" />
                        @foreach ($lalu as $l)
                            <div class="mt-2 text-[12.5px] rounded-lg bg-slate-50 ring-1 ring-inset ring-slate-200 px-3 py-2"><strong>Review Anda kiriman ke-{{ $l->putaran }}:</strong> {{ $l->labelKeputusan() }}@if ($l->catatan) · {{ $l->catatan }}@endif</div>
                        @endforeach

                        <form wire:submit="kirim" class="mt-3 flex flex-col gap-3">
                            <div>
                                <span class="label">Keputusan</span>
                                <div class="flex flex-wrap gap-1.5">
                                    @foreach (R::KEPUTUSAN as $k => [$label])
                                        <label class="pilihan"><input type="radio" wire:model.live="keputusan" value="{{ $k }}" class="cek"> {{ $label }}</label>
                                    @endforeach
                                </div>
                                @error('keputusan')<p class="err">{{ $message }}</p>@enderror
                            </div>
                            @if ($keputusan)
                                <div>
                                    <label class="label">{{ $keputusan === 'tidak_bersedia' ? 'Alasan' : ($keputusan === 'revisi' ? 'Catatan revisi' : 'Catatan (opsional)') }}</label>
                                    <textarea wire:model="catatan" rows="3" class="field"></textarea>
                                    @error('catatan')<p class="err">{{ $message }}</p>@enderror
                                </div>
                                @if ($keputusan === 'revisi')
                                    <div>
                                        <label class="label">Berkas coretan (opsional, maks {{ $maksMb }} MB)</label>
                                        <input type="file" wire:model="berkas" class="field">
                                        @error('berkas')<p class="err">{{ $message }}</p>@enderror
                                    </div>
                                @endif
                                <div><button class="btn" wire:loading.attr="disabled"><x-ikon n="send" size="15" />Kirim ke Koordinator Skripsi</button></div>
                            @endif
                        </form>
                    </div>
                @endif
            </section>
        @empty
            <x-kosong ikon="clipboard" judul="Tidak ada judul yang perlu direview" pesan="Judul yang diserahkan Koordinator Skripsi kepada Anda akan muncul di sini." />
        @endforelse
    @else
        <div class="tbl-wrap">
            <table class="tbl tbl-r">
                <thead><tr><th>Mahasiswa & judul</th><th>Sebagai</th><th>Keputusan Anda</th><th>Status judul</th></tr></thead>
                <tbody>
                @forelse ($riwayat as $r)
                    <tr wire:key="h{{ $r->id }}">
                        <td class="td-utama max-w-[420px]"><div class="text-[12px] text-slate-500"><span class="font-semibold text-slate-700">{{ $r->pengajuan->mahasiswa->nama }}</span> · {{ $r->diputuskan_at?->translatedFormat('j M Y') }}</div><div class="font-semibold text-slate-800 leading-snug line-clamp-2">{{ $r->pengajuan->judul }}</div></td>
                        <td data-label="Sebagai" class="text-[12.5px]">{{ R::PERAN[$r->peran_calon] }}</td>
                        <td data-label="Keputusan"><span class="chip {{ $r->chip() }}">{{ $r->labelKeputusan() }}</span>@if ($r->catatan)<div class="text-[12px] text-slate-500 mt-1 line-clamp-2">{{ $r->catatan }}</div>@endif</td>
                        <td data-label="Status judul"><x-status-chip :status="$r->pengajuan->status" /></td>
                    </tr>
                @empty
                    <tr><td colspan="4"><x-kosong ikon="clipboard" judul="Belum ada riwayat review" /></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    @endif
</div>
