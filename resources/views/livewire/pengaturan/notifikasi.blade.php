<div class="grid gap-4 xl:grid-cols-[minmax(0,1fr)_minmax(0,420px)] items-start">
    <section class="card !p-0 overflow-hidden">
        <div class="card-head px-4 pt-4 !mb-2"><span class="card-ikon"><x-ikon n="bell" size="16" /></span><div><div class="card-title">Templat pemberitahuan</div><div class="card-sub">Dipakai di lonceng, email, dan notifikasi perangkat</div></div></div>
        <ul class="divide-y divide-slate-100">
            @foreach ($daftar as $kode => $t)
                <li wire:key="t-{{ $kode }}">
                    <button type="button" wire:click="buka('{{ $kode }}')" @class(['w-full text-left px-4 py-2.5 flex items-center gap-3 hover:bg-slate-50', 'bg-navy-50/60' => $pilih === $kode])>
                        <span class="min-w-0 flex-1">
                            <span class="block font-semibold text-slate-800 text-[13.5px]">{{ $t['label'] }}</span>
                            <span class="block text-[12px] text-slate-500 truncate">{{ \App\Support\TemplatPesan::teks($kode)['judul'] }}</span>
                        </span>
                        <span class="chip chip-neutral">{{ $t['penerima'] }}</span>
                        @if (\App\Support\TemplatPesan::diubah($kode))<span class="chip chip-navy">Diubah</span>@endif
                        <x-ikon n="chevron-right" size="15" class="text-slate-300" />
                    </button>
                </li>
            @endforeach
        </ul>
    </section>

    <div class="flex flex-col gap-4">
        @if ($pilih)
            <section class="card animate-muncul">
                <div class="card-head"><span class="card-ikon"><x-ikon n="pencil" size="16" /></span><div class="flex-1"><div class="card-title">{{ $daftar[$pilih]['label'] }}</div><div class="card-sub">Penerima: {{ $daftar[$pilih]['penerima'] }}</div></div>
                    <button wire:click="$set('pilih', null)" class="btn btn-ghost btn-icon" aria-label="Tutup"><x-ikon n="x" size="16" /></button></div>
                <form wire:submit="simpan" class="space-y-3">
                    <div><label class="label" for="tj">Judul</label><input id="tj" wire:model.live.debounce.400ms="judul" class="field">@error('judul')<p class="err">{{ $message }}</p>@enderror</div>
                    <div><label class="label" for="ti">Isi</label><textarea id="ti" wire:model.live.debounce.400ms="isi" rows="4" class="field"></textarea>@error('isi')<p class="err">{{ $message }}</p>@enderror</div>
                    <div class="flex flex-wrap gap-1">
                        @foreach (array_merge(['nama'], array_keys($daftar[$pilih]['var']), ['prodi']) as $v)<span class="chip chip-neutral font-mono">{{ '{'.$v.'}' }}</span>@endforeach
                    </div>
                    <div class="rounded-lg bg-slate-50 ring-1 ring-inset ring-slate-100 px-3 py-2.5">
                        <div class="eyebrow mb-1">Pratinjau</div>
                        <div class="font-semibold text-navy text-[13.5px]">{{ $pratinjau[0] }}</div>
                        <div class="text-[13px] text-slate-600 whitespace-pre-line">{{ $pratinjau[1] }}</div>
                    </div>
                    <div class="flex justify-end gap-2">
                        <button type="button" wire:click="kembalikan" class="btn btn-ghost">Kembalikan ke bawaan</button>
                        <button class="btn btn-gold">Simpan</button>
                    </div>
                </form>
            </section>
        @endif

        <section class="card">
            <div class="card-head"><span class="card-ikon"><x-ikon n="mail" size="16" /></span><div><div class="card-title">Bagian email</div><div class="card-sub">Pembuka dan penutup semua email SIMTAMA</div></div></div>
            <form wire:submit="simpanEmail" class="space-y-3">
                <div><label class="label" for="es">Salam pembuka</label><input id="es" wire:model.live.debounce.400ms="email.salam" class="field">@error('email.salam')<p class="err">{{ $message }}</p>@enderror</div>
                <div><label class="label" for="ep">Penutup</label><textarea id="ep" wire:model.live.debounce.400ms="email.penutup" rows="2" class="field"></textarea>@error('email.penutup')<p class="err">{{ $message }}</p>@enderror</div>
                <div><label class="label" for="ek">Catatan kaki</label><input id="ek" wire:model.live.debounce.400ms="email.kaki" class="field">@error('email.kaki')<p class="err">{{ $message }}</p>@enderror</div>
                <div class="rounded-lg bg-slate-50 ring-1 ring-inset ring-slate-100 px-3 py-2.5 text-[13px] text-slate-700">
                    <div class="eyebrow mb-1">Pratinjau</div>
                    <p class="font-semibold">{{ $pratinjauEmail[0] }}</p>
                    <p class="text-slate-400 my-1">… isi pemberitahuan …</p>
                    <p class="whitespace-pre-line">{{ $pratinjauEmail[1] }}</p>
                    @if ($pratinjauEmail[2])<p class="text-[11.5px] text-slate-400 mt-1">{{ $pratinjauEmail[2] }}</p>@endif
                </div>
                <div class="flex justify-end"><button class="btn btn-gold">Simpan</button></div>
            </form>
        </section>
    </div>
</div>
