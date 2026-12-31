<div class="flex flex-col gap-3">
    <x-kepala sub="Tawaran judul dosen tampil bagi mahasiswa setelah Anda setujui.">
        <select wire:model.live="status" class="field !w-auto">
            <option value="menunggu">Menunggu ACC{{ $jumlah ? ' ('.$jumlah.')' : '' }}</option>
            <option value="tayang">Tayang</option><option value="dikembalikan">Dikembalikan</option><option value="semua">Semua</option>
        </select>
    </x-kepala>

    @forelse ($daftar as $t)
        <section class="card" wire:key="t{{ $t->id }}">
            <div class="flex flex-wrap items-start gap-2">
                <div class="min-w-0 flex-1">
                    <div class="font-bold text-navy leading-snug">{{ $t->judul }}</div>
                    <div class="text-[12px] text-slate-500 mt-0.5">{{ $t->dosen?->nama_lengkap }} · {{ $t->kbk }} · {{ $t->jalur->label() }} · kuota {{ $t->kuota }}</div>
                </div>
                <span class="chip {{ $t->statusChip() }}">{{ $t->statusLabel() }}</span>
            </div>
            <p class="text-[13px] text-slate-600 mt-2 whitespace-pre-line">{{ $t->deskripsi }}</p>
            @if ($t->syarat)<p class="text-[12.5px] text-slate-500 mt-1"><strong>Syarat:</strong> {{ $t->syarat }}</p>@endif
            @if ($t->status === 'menunggu')<x-judul-mirip :mirip="$mirip[$t->id] ?? collect()" nama />@endif
            @if ($t->catatan_acc)<p class="mt-2 text-[12.5px] text-rose-700"><strong>Catatan:</strong> {{ $t->catatan_acc }}</p>@endif
            <div class="mt-3 pt-3 border-t border-slate-100 flex flex-wrap items-center gap-2">
                <span class="text-[12px] text-slate-500">
                    @if ($t->diajukan_at)Diajukan {{ $t->diajukan_at->translatedFormat('j M Y, H:i') }}@endif
                    @if ($t->diacc_at && $t->status !== 'menunggu') · {{ $t->status === 'tayang' ? 'ACC' : 'Dikembalikan' }} {{ $t->pengacc?->name }}, {{ $t->diacc_at->translatedFormat('j M Y') }}@endif
                </span>
                @if ($t->status === 'menunggu')
                    @if ($kembalikanId === $t->id)
                        <form wire:submit="kirimKembalikan" class="w-full animate-muncul">
                            <textarea wire:model="catatan" rows="2" class="field" placeholder="Apa yang perlu diperbaiki dosen?" autofocus></textarea>
                            @error('catatan')<p class="err">{{ $message }}</p>@enderror
                            <div class="flex gap-2 mt-2"><button class="btn btn-danger btn-sm"><x-ikon n="send" size="14" />Kembalikan</button><button type="button" wire:click="$set('kembalikanId', null)" class="btn btn-ghost btn-sm">Batal</button></div>
                        </form>
                    @else
                        <button wire:click="kembalikan({{ $t->id }})" class="btn btn-ghost btn-sm ml-auto">Kembalikan</button>
                        <button wire:click="acc({{ $t->id }})" wire:confirm="Setujui dan tayangkan tawaran ini?" class="btn btn-sm"><x-ikon n="check" size="14" />ACC & tayangkan</button>
                    @endif
                @endif
            </div>
        </section>
    @empty
        <x-kosong ikon="sparkles" judul="Tidak ada tawaran" pesan="Tawaran judul yang diajukan dosen akan muncul di sini." />
    @endforelse
</div>
