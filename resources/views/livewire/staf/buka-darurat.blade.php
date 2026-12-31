<div>
    @if (! $p)
        <div class="rounded-xl px-3 py-2.5 flex flex-wrap items-center gap-3 bg-white ring-1 ring-inset ring-slate-200 text-[13px]">
            <span class="w-8 h-8 rounded-lg flex items-center justify-center shrink-0 bg-slate-100 text-slate-500"><x-ikon n="calendar" size="16" /></span>
            <span class="flex-1 min-w-0 font-semibold text-navy">Belum ada jadwal pendaftaran</span>
            <a href="{{ route('kelola.kalender') }}" wire:navigate class="btn btn-gold btn-sm">Isi kalender</a>
        </div>
    @else
    <div @class(['rounded-xl px-3 py-2.5 flex flex-wrap items-center gap-x-3 gap-y-2 ring-1 ring-inset', 'bg-amber-50 ring-amber-200' => $aktif, 'bg-white ring-slate-200' => ! $aktif])>
        <span @class(['w-8 h-8 rounded-lg flex items-center justify-center shrink-0', 'bg-amber-100 text-amber-700' => $aktif, 'bg-slate-100 text-slate-500' => ! $aktif])><x-ikon n="alert" size="16" /></span>
        <div class="min-w-0 flex-1 text-[13px] leading-snug">
            @if ($aktif)
                <div class="font-semibold text-amber-900">Dibuka darurat sampai {{ $p->darurat_sampai->translatedFormat('l, j F Y') }}</div>
                <div class="text-amber-800/80">Alasan: {{ $p->darurat_alasan }}{{ $p->daruratOleh ? ' · oleh '.$p->daruratOleh->name : '' }}</div>
            @else
                <div class="font-semibold text-navy">Buka darurat periode {{ $p->label() }}</div>
                <div class="muted">{{ $normal ? 'Pendaftaran sedang dibuka normal ('.$p->rentang().'). Buka darurat bisa memperpanjangnya.' : 'Untuk hal mendesak di luar jadwal ('.$p->rentang().'). Wajib alasan dan batas tanggal.' }}</div>
            @endif
        </div>
        <div class="flex flex-wrap items-center gap-2 ml-auto">
            <a href="{{ route('kelola.kalender', ['bulan' => $p->buka->format('Y-m')]) }}" wire:navigate class="btn btn-ghost btn-sm"><x-ikon n="calendar" size="14" />Kalender</a>
            @if ($aktif)
                <button type="button" wire:click="bukaForm" class="btn btn-ghost btn-sm"><x-ikon n="pencil" size="14" />Ubah</button>
                <button type="button" wire:click="tutupDarurat" wire:confirm="Hentikan buka darurat sekarang?" class="btn btn-sm">Tutup darurat</button>
            @else
                {{-- Toggle --}}
                <button type="button" wire:click="{{ $form ? '$set(\'form\', false)' : 'bukaForm' }}" role="switch" aria-checked="{{ $form ? 'true' : 'false' }}" class="inline-flex items-center gap-2 text-[13px] font-semibold text-navy">
                    <span @class(['relative inline-block w-10 h-6 rounded-full transition-colors', 'bg-gold' => $form, 'bg-slate-300' => ! $form])><span @class(['absolute top-0.5 left-0.5 w-5 h-5 rounded-full bg-white shadow transition-transform', 'translate-x-4' => $form])></span></span>Buka darurat
                </button>
            @endif
        </div>
    </div>

    @if ($form)
        <form wire:submit="simpan" class="mt-2 rounded-xl bg-white ring-1 ring-inset ring-amber-200 p-3 grid gap-3 sm:grid-cols-[180px_1fr_auto] items-start">
            <div><label class="label">Dibuka sampai</label><input type="date" wire:model="sampai" min="{{ today()->toDateString() }}" max="{{ today()->addDays(30)->toDateString() }}" class="field">@error('sampai')<p class="err">{{ $message }}</p>@enderror</div>
            <div><label class="label">Alasan (tampil di catatan staf)</label><input wire:model="alasan" class="field" placeholder="mis. Wisuda dimajukan, banyak mahasiswa belum sempat mendaftar">@error('alasan')<p class="err">{{ $message }}</p>@enderror</div>
            <div class="flex gap-2 sm:pt-[22px]">
                <button type="button" wire:click="$set('form', false)" class="btn btn-ghost">Batal</button>
                <button class="btn btn-gold"><x-ikon n="check" size="15" />{{ $aktif ? 'Simpan' : 'Buka sekarang' }}</button>
            </div>
        </form>
    @endif
    @endif
</div>
