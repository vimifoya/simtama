<div class="flex flex-col gap-3">
    <x-kepala sub="Tawarkan judul atau topik. Setelah di-ACC Koordinator Skripsi, mahasiswa yang memenuhi syarat bisa menyatakan minat, lalu Anda memilih.">
        <button wire:click="baru" class="btn btn-gold" @disabled($alasanTidakBoleh) @if ($alasanTidakBoleh) title="{{ $alasanTidakBoleh }}" @endif><x-ikon n="plus" size="16" />Tawaran baru</button>
    </x-kepala>
    @if ($alasanTidakBoleh)
        <p class="text-[12.5px] text-amber-700 flex gap-1.5"><x-ikon n="info" size="14" class="mt-0.5 shrink-0" />Belum bisa membuat tawaran baru: {{ $alasanTidakBoleh }}.</p>
    @endif
    @error('pilih')<p class="err">{{ $message }}</p>@enderror

    @if ($form)
        <x-form-panel wire:submit="simpan" :judul="$ubahId ? 'Ubah tawaran' : 'Tawaran judul baru'" ikon="send">
            <div class="grid gap-3 sm:grid-cols-2">
                <div class="sm:col-span-2"><label class="label">Judul / topik</label><textarea wire:model="tawaran.judul" rows="2" class="field font-semibold"></textarea>@error('tawaran.judul')<p class="err">{{ $message }}</p>@enderror</div>
                <div class="sm:col-span-2"><label class="label">Deskripsi (latar, tujuan, gambaran metode)</label><textarea wire:model="tawaran.deskripsi" rows="4" class="field"></textarea>@error('tawaran.deskripsi')<p class="err">{{ $message }}</p>@enderror</div>
                <div><label class="label">KBK</label><select wire:model="tawaran.kbk" class="field"><option value="">Pilih KBK</option>@foreach (pengaturan('kbk.daftar') as $k)<option>{{ $k }}</option>@endforeach</select>@error('tawaran.kbk')<p class="err">{{ $message }}</p>@enderror</div>
                <div><span class="label">Jalur</span><div class="flex gap-1.5">@foreach (\App\Enums\Jalur::options() as $v => $lbl)<label class="pilihan flex-1 justify-center"><input type="radio" wire:model="tawaran.jalur" value="{{ $v }}" class="text-navy focus:ring-navy-600">{{ $lbl }}</label>@endforeach</div></div>
                <div class="sm:col-span-2"><label class="label">Syarat (opsional)</label><input wire:model="tawaran.syarat" class="field" placeholder="mis. menguasai Python, sudah lulus MK Pembelajaran Mesin">@error('tawaran.syarat')<p class="err">{{ $message }}</p>@enderror</div>
                <div><label class="label">Kuota mahasiswa</label><input type="number" min="1" max="10" wire:model="tawaran.kuota" class="field">@error('tawaran.kuota')<p class="err">{{ $message }}</p>@enderror</div>
            </div>
            @if ($statusUbah === 'tayang')<p class="mt-3 text-[12.5px] text-slate-500 flex gap-1.5"><x-ikon n="info" size="14" class="mt-0.5 shrink-0" />Perubahan judul atau KBK perlu di-ACC ulang Koordinator Skripsi; selama menunggu, tawaran tidak tampil.</p>@endif
            <div class="flex flex-wrap gap-2 mt-4 pt-3 border-t border-slate-100">
                @if (in_array($statusUbah, ['tayang', 'menunggu'], true))
                    <button class="btn"><x-ikon n="check" size="15" />Simpan</button>
                @else
                    <button class="btn"><x-ikon n="send" size="15" />Ajukan ke Koordinator Skripsi</button>
                    <button type="button" wire:click="simpanDraf" class="btn btn-ghost"><x-ikon n="file" size="15" />Simpan draf</button>
                @endif
                <button type="button" wire:click="$set('form', false)" class="btn btn-ghost">Batal</button>
            </div>
        </x-form-panel>
    @endif

    @forelse ($daftar as $t)
        <section class="card" wire:key="tw{{ $t->id }}">
            <div class="flex flex-wrap items-start gap-2">
                <div class="min-w-0 flex-1">
                    <div class="font-bold text-navy leading-snug">{{ $t->judul }}</div>
                    <div class="text-[12px] text-slate-500 mt-0.5">{{ $t->kbk }} · {{ $t->jalur->label() }} · terisi {{ $t->terisi() }}/{{ $t->kuota }}</div>
                </div>
                @if ($t->status !== 'tayang')<span class="chip {{ $t->statusChip() }}">{{ $t->statusLabel() }}</span>
                @elseif (! $t->terbuka)<span class="chip chip-neutral">Ditarik</span>@elseif ($t->penuh())<span class="chip chip-ok">Penuh</span>@else<span class="chip chip-info">Tayang</span>@endif
                <button wire:click="ubah({{ $t->id }})" class="btn btn-ghost btn-sm"><x-ikon n="pencil" size="14" />Ubah</button>
                @if (in_array($t->status, ['draf', 'dikembalikan'], true))
                    <button wire:click="ajukan({{ $t->id }})" class="btn btn-sm"><x-ikon n="send" size="14" />Ajukan</button>
                @endif
                @if ($t->status === 'tayang')<button wire:click="aturTerbuka({{ $t->id }}, {{ $t->terbuka ? 'false' : 'true' }})" @if ($t->terbuka) wire:confirm="Tarik tawaran ini? Tawaran tidak tampil lagi bagi mahasiswa." @endif class="btn btn-ghost btn-sm">{{ $t->terbuka ? 'Tarik' : 'Tampilkan lagi' }}</button>@endif
            </div>
            @if ($t->status === 'dikembalikan' && $t->catatan_acc)
                <div class="mt-2 rounded-lg bg-rose-50 ring-1 ring-inset ring-rose-200 px-3 py-2 text-[12.5px] text-rose-800 flex gap-2"><x-ikon n="alert" size="14" class="mt-0.5 shrink-0" /><div><strong>Catatan Koordinator Skripsi:</strong> {{ $t->catatan_acc }}</div></div>
            @elseif ($t->status === 'menunggu')
                <p class="mt-2 text-[12.5px] text-amber-700 flex gap-1.5"><x-ikon n="clock" size="14" class="mt-0.5 shrink-0" />Menunggu ACC Koordinator Skripsi sebelum tampil bagi mahasiswa.</p>
            @endif
            <p class="text-[13px] text-slate-600 mt-2 whitespace-pre-line line-clamp-3">{{ $t->deskripsi }}</p>
            <div class="mt-3 pt-3 border-t border-slate-100">
                <div class="text-[12px] font-bold text-slate-500 uppercase tracking-wide mb-1.5">Peminat</div>
                @forelse ($t->minat as $mi)
                    <div class="flex flex-wrap items-center gap-2.5 py-2 border-b border-slate-50 last:border-0" wire:key="mi{{ $mi->id }}">
                        <x-avatar :user="$mi->mahasiswa->user" :nama="$mi->mahasiswa->nama" :size="9" perbesar />
                        <div class="min-w-0 flex-1">
                            <div class="text-[13px] font-semibold text-slate-800">{{ $mi->mahasiswa->nama }} <span class="font-mono text-[11.5px] text-slate-400">{{ $mi->mahasiswa->nim }}</span></div>
                            <div class="text-[12.5px] text-slate-600">{{ $mi->alasan }}</div>
                        </div>
                        @if ($mi->status === 'menunggu')
                            <button wire:click="pilih({{ $mi->id }})" class="btn btn-sm" @disabled($t->penuh())><x-ikon n="check" size="14" />Pilih</button>
                            <button wire:click="tolak({{ $mi->id }})" wire:confirm="Tidak memilih {{ $mi->mahasiswa->nama }}?" class="btn btn-ghost btn-sm text-rose-600">Tidak</button>
                        @else
                            <span class="chip {{ $mi->statusChip() }}">{{ $mi->statusLabel() }}</span>
                        @endif
                    </div>
                @empty
                    <p class="text-[12.5px] text-slate-400">Belum ada peminat.</p>
                @endforelse
            </div>
        </section>
    @empty
        <x-kosong ikon="send" judul="Belum ada tawaran judul" />
    @endforelse
</div>
