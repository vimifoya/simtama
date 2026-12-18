<div class="flex flex-col gap-3">
    <x-kepala sub="{{ $cadangan ? 'Dosen PA mengesahkan lebih dulu. Setelah batas waktu PA lewat, Anda juga dapat mengesahkan.' : 'Data akademik mahasiswa PA Anda. Cocokkan dengan transkrip terlampir.' }}">
        <select wire:model.live="status" class="field !w-auto">
            <option value="menunggu">Menunggu</option><option value="sah">Sah</option><option value="ditolak">Dikembalikan</option><option value="semua">Semua</option>
        </select>
        <label class="field-cari w-full sm:w-56"><x-ikon n="search" size="15" /><input wire:model.live.debounce.300ms="cari" class="field" placeholder="Cari nama / NPM"></label>
    </x-kepala>

    <div class="grid gap-3 md:grid-cols-2">
        @forelse ($daftar as $d)
            @php($peran = $d->status === 'menunggu' ? $layanan->peranPengesah(auth()->user(), $d) : null)
            <article class="card" wire:key="d{{ $d->id }}">
                <div class="flex items-start gap-3">
                    <x-avatar :user="$d->mahasiswa->user" :nama="$d->mahasiswa->nama" size="9" />
                    <div class="min-w-0 flex-1">
                        <div class="font-bold text-slate-800 leading-tight">{{ $d->mahasiswa->nama }}</div>
                        <div class="text-[12px] text-slate-500"><span class="font-mono">{{ $d->mahasiswa->nim }}</span> · PA {{ $d->mahasiswa->dosenPa?->nama_lengkap ?? 'belum ada' }}</div>
                    </div>
                    <span class="chip {{ $d->statusChip() }}">{{ $d->statusLabel() }}</span>
                </div>
                <dl class="mt-3 grid grid-cols-3 gap-2 text-center">
                    <div class="rounded-lg bg-slate-50 py-1.5"><dt class="text-[10.5px] text-slate-400 font-bold uppercase">SKS</dt><dd class="font-bold text-navy tabular-nums">{{ $d->sks_lulus }}</dd></div>
                    <div class="rounded-lg bg-slate-50 py-1.5"><dt class="text-[10.5px] text-slate-400 font-bold uppercase">IPK</dt><dd class="font-bold text-navy tabular-nums">{{ number_format((float) $d->ipk, 2) }}</dd></div>
                    <div class="rounded-lg bg-slate-50 py-1.5"><dt class="text-[10.5px] text-slate-400 font-bold uppercase">Nilai D/E</dt><dd class="font-bold {{ $d->ada_de ? 'text-rose-600' : 'text-emerald-600' }}">{{ $d->ada_de ? 'Ada' : 'Tidak' }}</dd></div>
                </dl>
                <div class="mt-2 text-[12px] text-slate-500">
                    Dikirim {{ $d->created_at->translatedFormat('j M Y') }}
                    @if ($d->status === 'menunggu' && $d->mahasiswa->dosen_pa_id) · batas PA {{ $layanan->batasPa($d)->translatedFormat('j M') }}@endif
                    @if ($d->diputuskan_at) · {{ $d->peranLabel() }} {{ $d->pemutus?->name }}, {{ $d->diputuskan_at->translatedFormat('j M Y') }}@endif
                    @if ($d->isian_awal) · isian mahasiswa {{ $d->isian_awal['sks_lulus'] }} SKS / {{ $d->isian_awal['ipk'] }}@endif
                </div>
                @if ($d->mk_pilihan)
                    <details class="mt-2 text-[12.5px]">
                        <summary class="cursor-pointer text-navy-500 font-semibold">{{ count($d->mk_pilihan) }} MK pilihan</summary>
                        <ul class="mt-1.5 grid gap-1">
                            @foreach ($d->mk_pilihan as $e)
                                <li class="flex items-center gap-2 rounded-md bg-slate-50 px-2 py-1"><span class="font-mono text-[11px] text-slate-400">{{ $e['kode'] }}</span><span class="truncate flex-1">{{ $e['nama'] }}</span><strong class="text-navy">{{ $e['nilai'] }}</strong></li>
                            @endforeach
                        </ul>
                    </details>
                @endif
                @if ($d->catatan)<p class="mt-1 text-[12.5px] text-rose-700">{{ $d->catatan }}</p>@endif

                @if ($betulkanId === $d->id)
                    <form wire:submit="simpanBetulkan" class="mt-3 pt-3 border-t border-slate-100 animate-muncul">
                        <div class="grid grid-cols-3 gap-2">
                            <div><label class="label">SKS</label><input type="number" wire:model="sks_lulus" class="field tabular-nums"></div>
                            <div><label class="label">IPK</label><input inputmode="decimal" wire:model="ipk" class="field tabular-nums"></div>
                            <div><label class="label">D/E</label><select wire:model="ada_de" class="field"><option value="0">Tidak</option><option value="1">Ada</option></select></div>
                        </div>
                        @error('sks_lulus')<p class="err">{{ $message }}</p>@enderror @error('ipk')<p class="err">{{ $message }}</p>@enderror
                        <div class="flex gap-2 mt-2"><button class="btn btn-sm"><x-ikon n="check" size="14" />Simpan & sahkan</button><button type="button" wire:click="$set('betulkanId', null)" class="btn btn-ghost btn-sm">Batal</button></div>
                    </form>
                @elseif ($tolakId === $d->id)
                    <form wire:submit="kirimTolak" class="mt-3 pt-3 border-t border-slate-100 animate-muncul">
                        <textarea wire:model="catatan" rows="2" class="field" placeholder="Apa yang perlu diperbaiki?" autofocus></textarea>
                        @error('catatan')<p class="err">{{ $message }}</p>@enderror
                        <div class="flex gap-2 mt-2"><button class="btn btn-danger btn-sm"><x-ikon n="send" size="14" />Kembalikan</button><button type="button" wire:click="$set('tolakId', null)" class="btn btn-ghost btn-sm">Batal</button></div>
                    </form>
                @else
                    <div class="flex flex-wrap items-center gap-2 mt-3 pt-3 border-t border-slate-100">
                        @if ($d->transkrip)<a href="{{ route('berkas.show', $d->transkrip) }}" target="_blank" class="btn btn-ghost btn-sm"><x-ikon n="file" size="14" />Transkrip</a>@endif
                        @if ($peran)
                            <button wire:click="tolak({{ $d->id }})" class="btn btn-ghost btn-sm ml-auto">Kembalikan</button>
                            <button wire:click="betulkan({{ $d->id }})" class="btn btn-ghost btn-sm"><x-ikon n="pencil" size="14" />Betulkan</button>
                            <button wire:click="sahkan({{ $d->id }})" wire:confirm="Sahkan data akademik ini?" class="btn btn-sm"><x-ikon n="check" size="14" />Sah</button>
                        @elseif ($d->status === 'menunggu')
                            <span class="ml-auto text-[12px] text-slate-500">Menunggu Dosen PA sampai {{ $layanan->batasPa($d)->translatedFormat('j M') }}</span>
                        @endif
                    </div>
                @endif
            </article>
        @empty
            <div class="card md:col-span-2"><x-kosong ikon="graduation" judul="Tidak ada data" pesan="Data akademik yang dikirim mahasiswa akan muncul di sini." class="!py-5" /></div>
        @endforelse
    </div>
    {{ $daftar->links() }}
</div>
