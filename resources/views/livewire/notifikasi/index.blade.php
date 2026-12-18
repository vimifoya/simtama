<div class="flex flex-col gap-3 max-w-3xl">
    <x-kepala :sub="auth()->user()->unreadNotifications()->count().' belum dibaca'">
        <button wire:click="tandaiSemua" class="btn btn-ghost btn-sm"><x-ikon n="check" size="14" />Tandai semua dibaca</button>
    </x-kepala>
    <x-tombol-push class="card !py-2.5" />
    <div class="card !p-0 overflow-hidden divide-y divide-slate-100">
        @forelse ($rows as $n)
            <a href="{{ route('notifikasi.buka', $n->id) }}" wire:key="n{{ $n->id }}" @class(['flex items-start gap-3 px-4 py-3 hover:bg-navy-50/50', 'bg-gold-50/40' => ! $n->read_at])>
                <span @class(['w-8 h-8 rounded-lg flex items-center justify-center shrink-0', 'bg-navy text-gold' => ! $n->read_at, 'bg-slate-100 text-slate-400' => $n->read_at])><x-ikon :n="$n->data['ikon'] ?? 'bell'" size="15" /></span>
                <span class="flex-1 min-w-0">
                    <span class="flex items-baseline gap-2"><span @class(['text-[13.5px] flex-1', 'font-bold text-slate-800' => ! $n->read_at, 'font-semibold text-slate-600' => $n->read_at])>{{ $n->data['judul'] ?? 'Notifikasi' }}</span><span class="text-[11px] text-slate-400 whitespace-nowrap">{{ $n->created_at->diffForHumans() }}</span></span>
                    <span class="block text-[12.5px] text-slate-500 leading-snug mt-0.5">{{ $n->data['pesan'] ?? '' }}</span>
                </span>
            </a>
        @empty
            <x-kosong ikon="bell" judul="Belum ada notifikasi" />
        @endforelse
    </div>
    {{ $rows->links() }}
</div>
