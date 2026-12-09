<div class="flex flex-col gap-4">
    <section>
        <x-kepala judul="Menunggu persetujuan Anda sebagai Dosen PA" :sub="$menunggu->count().' pendaftar'" class="mb-2" />
        <div class="grid gap-3 md:grid-cols-2">
            @forelse ($menunggu as $k)
                <article wire:key="m{{ $k->id }}" class="card">
                    <div class="flex items-start gap-3">
                        <span class="w-9 h-9 rounded-full bg-navy-50 text-navy text-[12px] font-bold flex items-center justify-center shrink-0">{{ \Illuminate\Support\Str::of($k->mahasiswa->nama)->explode(' ')->take(2)->map(fn ($w) => mb_substr($w, 0, 1))->join('') }}</span>
                        <div class="min-w-0 flex-1">
                            <div class="font-bold text-slate-800 leading-tight">{{ $k->mahasiswa->nama }}</div>
                            <div class="text-[12px] text-slate-500 font-mono">{{ $k->mahasiswa->nim }}</div>
                        </div>
                        <span class="chip chip-neutral">{{ $k->periode->label() }}</span>
                    </div>
                    <dl class="mt-3 grid grid-cols-3 gap-2 text-center">
                        <div class="rounded-lg bg-slate-50 py-1.5"><dt class="text-[10.5px] text-slate-400 font-bold uppercase">SKS</dt><dd class="font-bold text-navy tabular-nums">{{ $k->sks_saat_daftar }}</dd></div>
                        <div class="rounded-lg bg-slate-50 py-1.5"><dt class="text-[10.5px] text-slate-400 font-bold uppercase">IPK</dt><dd class="font-bold text-navy tabular-nums">{{ $k->ipk_saat_daftar ?? '-' }}</dd></div>
                        <div class="rounded-lg bg-slate-50 py-1.5"><dt class="text-[10.5px] text-slate-400 font-bold uppercase">Tanpa D/E</dt><dd class="font-bold {{ $k->pernyataan_tanpa_de ? 'text-emerald-600' : 'text-rose-600' }}">{{ $k->pernyataan_tanpa_de ? 'Ya' : 'Tidak' }}</dd></div>
                    </dl>
                    <p class="mt-3 text-[13px] text-slate-700"><span class="chip chip-info mr-1">{{ $k->kbk }}</span>{{ $k->tema }}</p>
                    @if ($k->fokus)<p class="text-[12.5px] text-slate-500 mt-1">{{ $k->fokus }}</p>@endif
                    @if ($kembalikanId === $k->id)
                        <form wire:submit="kembalikan" class="mt-3 animate-muncul">
                            <textarea wire:model="catatan" rows="2" class="field" placeholder="Apa yang perlu diperbaiki?" autofocus></textarea>
                            @error('catatan')<p class="err">{{ $message }}</p>@enderror
                            <div class="flex gap-2 mt-2"><button class="btn btn-danger btn-sm"><x-ikon n="send" size="14" />Kembalikan</button><button type="button" wire:click="$set('kembalikanId', null)" class="btn btn-ghost btn-sm">Batal</button></div>
                        </form>
                    @else
                        <div class="flex flex-wrap gap-2 mt-3 pt-3 border-t border-slate-100">
                            @if ($k->transkrip)<a href="{{ route('berkas.show', $k->transkrip) }}" target="_blank" class="btn btn-ghost btn-sm"><x-ikon n="file" size="14" />Transkrip</a>@endif
                            <button wire:click="$set('kembalikanId', {{ $k->id }})" class="btn btn-ghost btn-sm ml-auto">Perlu perbaikan</button>
                            <button wire:click="setujui({{ $k->id }})" class="btn btn-sm"><x-ikon n="check" size="14" />Setujui</button>
                        </div>
                    @endif
                </article>
            @empty
                <div class="card md:col-span-2"><x-kosong ikon="check-circle" judul="Tidak ada yang menunggu" pesan="Pendaftaran Kompre mahasiswa PA Anda akan muncul di sini." class="!py-5" /></div>
            @endforelse
        </div>
    </section>

    <div class="grid gap-4 xl:grid-cols-2 items-start">
        <div class="tbl-wrap">
            <div class="px-4 pt-3 pb-2 flex items-center gap-2"><x-ikon n="award" size="16" class="text-navy" /><span class="card-title">Jadwal saya sebagai penguji KBK</span></div>
            <table class="tbl tbl-r">
                <thead><tr><th>Mahasiswa</th><th>Jadwal</th><th>KBK</th><th class="text-right">Nilai</th></tr></thead>
                <tbody>
                @forelse ($menguji as $k)
                    <tr wire:key="u{{ $k->id }}">
                        <td class="td-utama"><div class="font-semibold text-slate-800">{{ $k->mahasiswa->nama }}</div><div class="text-[12px] text-slate-500 line-clamp-1">{{ $k->tema }}</div></td>
                        <td data-label="Jadwal" class="whitespace-nowrap">{{ $k->jadwal?->translatedFormat('j M Y, H:i') ?? '-' }}@if ($k->ruang)<div class="text-[12px] text-slate-400">{{ $k->ruang }}</div>@endif</td>
                        <td data-label="KBK" class="text-slate-600">{{ $k->kbk }}</td>
                        <td data-label="Nilai" class="text-right tabular-nums">{{ $k->nilai_klaster2 !== null ? number_format($k->nilai_klaster2, 1, ',', '.') : '-' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4"><x-kosong ikon="calendar" judul="Belum ada jadwal menguji" class="!py-5" /></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>

        <div class="tbl-wrap">
            <div class="px-4 pt-3 pb-2 flex items-center gap-2"><x-ikon n="graduation" size="16" class="text-navy" /><span class="card-title">Riwayat mahasiswa PA</span></div>
            <table class="tbl tbl-r">
                <thead><tr><th>Mahasiswa</th><th>Periode</th><th>Status</th></tr></thead>
                <tbody>
                @forelse ($pa as $k)
                    <tr wire:key="p{{ $k->id }}">
                        <td class="td-utama font-semibold text-slate-800">{{ $k->mahasiswa->nama }}</td>
                        <td data-label="Periode">{{ $k->periode->label() }}</td>
                        <td data-label="Status"><x-status-chip :status="$k->status" /></td>
                    </tr>
                @empty
                    <tr><td colspan="3"><x-kosong ikon="inbox" judul="Belum ada riwayat" class="!py-5" /></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
