<div class="flex flex-col gap-3">
    <x-kepala sub="Judul yang ditawarkan dosen. Mahasiswa dapat menyatakan minat sebelum lulus Kompre, maksimal {{ $maks }} sekaligus.">
        <select wire:model.live="kbk" class="field !w-auto"><option value="">Semua KBK</option>@foreach (pengaturan('kbk.daftar') as $k)<option>{{ $k }}</option>@endforeach</select>
        <label class="field-cari w-full sm:w-56"><x-ikon n="search" size="15" /><input wire:model.live.debounce.300ms="cari" class="field" placeholder="Cari judul / dosen"></label>
    </x-kepala>

    @if ($terpilih)
        <section class="card !bg-emerald-50 ring-1 ring-inset ring-emerald-200 flex flex-wrap items-center gap-3">
            <x-ikon n="check-circle" size="20" class="text-emerald-600" />
            <div class="min-w-0 flex-1"><div class="font-bold text-emerald-900">Anda terpilih oleh {{ $terpilih->dosen->nama_lengkap }}</div><div class="text-[12.5px] text-emerald-800">{{ $terpilih->judul }}</div></div>
            <a href="{{ route('mahasiswa.skripsi', ['dariTawaran' => $terpilih->id]) }}" wire:navigate class="btn btn-gold btn-sm"><x-ikon n="send" size="14" />Ajukan judul</a>
        </section>
    @endif

    <div class="grid gap-3 lg:grid-cols-2">
        @forelse ($daftar as $t)
            @php($saya = $minatSaya[$t->id] ?? null)
            @php($h = $hambatan[$t->id] ?? [])
            <article class="card flex flex-col" wire:key="t{{ $t->id }}">
                <div class="flex items-start gap-2">
                    <div class="min-w-0 flex-1">
                        <h3 class="font-bold text-navy leading-snug">{{ $t->judul }}</h3>
                        <div class="text-[12px] text-slate-500 mt-0.5">{{ $t->dosen->nama_lengkap }}</div>
                    </div>
                    @if ($t->penuh())<span class="chip chip-neutral">Penuh</span>@endif
                </div>
                <div class="flex flex-wrap gap-1.5 mt-2">
                    <span class="chip chip-navy">{{ $t->kbk }}</span>
                    <span class="chip chip-info">{{ $t->jalur->label() }}</span>
                    <span class="chip chip-neutral tabular-nums">{{ $t->terisi() }}/{{ $t->kuota }} terisi</span>
                </div>
                <p class="text-[13px] text-slate-600 mt-2 whitespace-pre-line">{{ $t->deskripsi }}</p>
                @if ($t->syarat)<p class="text-[12.5px] text-slate-500 mt-1.5"><b>Syarat:</b> {{ $t->syarat }}</p>@endif
                <div class="mt-auto pt-3">
                    @if ($saya && in_array($saya->status, ['menunggu', 'dipilih', 'ditolak'], true))
                        <div class="flex items-center gap-2 pt-3 border-t border-slate-100">
                            <span class="chip {{ $saya->statusChip() }}">{{ $saya->statusLabel() }}</span>
                            @if ($saya->status === 'menunggu')<button wire:click="batal({{ $saya->id }})" wire:confirm="Batalkan minat ini?" class="btn btn-ghost btn-sm ml-auto">Batalkan</button>@endif
                        </div>
                    @elseif ($minatPada === $t->id)
                        <form wire:submit="kirimMinat" class="pt-3 border-t border-slate-100">
                            <label class="label">Alasan berminat</label>
                            <textarea wire:model="alasanMinat" rows="2" class="field" placeholder="mis. pernah membuat proyek serupa, tertarik pada bidang ini"></textarea>
                            @error('alasanMinat')<p class="err">{{ $message }}</p>@enderror
                            <div class="flex gap-2 mt-2"><button class="btn btn-sm"><x-ikon n="send" size="14" />Kirim minat</button><button type="button" wire:click="$set('minatPada', null)" class="btn btn-ghost btn-sm">Batal</button></div>
                        </form>
                    @else
                        <div class="flex flex-wrap items-center gap-2 pt-3 border-t border-slate-100">
                            <button wire:click="buka({{ $t->id }})" class="btn btn-gold btn-sm" @disabled($h)><x-ikon n="send" size="14" />Berminat</button>
                            @if ($h)<span class="text-[12px] text-slate-500">{{ $h[0] }}</span>@endif
                        </div>
                    @endif
                </div>
            </article>
        @empty
            <div class="lg:col-span-2"><x-kosong ikon="send" judul="Belum ada judul tawaran" /></div>
        @endforelse
    </div>
</div>
