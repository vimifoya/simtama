<div class="grid gap-4 xl:grid-cols-[minmax(0,1.6fr)_minmax(0,1fr)] items-start">
    <div class="flex flex-col gap-4 min-w-0">
        @unless ($milikSendiri)
            <div class="card !py-2.5 flex items-center gap-2 text-[13px]"><x-ikon n="user" size="15" class="text-navy-400" />Mengisikan untuk <strong>{{ $d->nama_lengkap }}</strong><a href="{{ route('master.dosen') }}" wire:navigate class="btn btn-ghost btn-sm ml-auto"><x-ikon n="arrow-left" size="14" />Data dosen</a></div>
        @endunless

        {{-- Jadwal rutin --}}
        <section class="card">
            <div class="card-head">
                <span class="card-ikon"><x-ikon n="calendar" size="16" /></span>
                <div class="flex-1"><div class="card-title">Jadwal bimbingan</div><div class="card-sub">Hari dan jam bisa ditemui mahasiswa bimbingan</div></div>
                @unless ($formJadwal)<button wire:click="jadwalBaru" class="btn btn-sm"><x-ikon n="plus" size="14" />Jadwal</button>@endunless
            </div>
            @if ($formJadwal)
                <form wire:submit="jadwalSimpan" class="rounded-xl ring-1 ring-inset ring-gold/40 bg-gold-50/40 p-3 mb-3 animate-muncul">
                    <div class="grid gap-2 grid-cols-3 sm:grid-cols-[1.2fr_1fr_1fr_2fr]">
                        <div><label class="label">Hari</label><select wire:model="jadwal.hari" class="field">@foreach (\App\Models\JadwalBimbingan::HARI as $k => $h)<option value="{{ $k }}">{{ $h }}</option>@endforeach</select></div>
                        <div><label class="label">Mulai</label><input type="time" wire:model="jadwal.mulai" class="field"></div>
                        <div><label class="label">Selesai</label><input type="time" wire:model="jadwal.selesai" class="field"></div>
                        <div class="col-span-3 sm:col-span-1"><label class="label">Tempat</label><input wire:model="jadwal.tempat" class="field" placeholder="Ruang dosen / Zoom"></div>
                    </div>
                    <div class="mt-2"><label class="label">Catatan</label><input wire:model="jadwal.catatan" class="field" placeholder="mis. bawa draf cetak"></div>
                    @foreach (['jadwal.hari', 'jadwal.mulai', 'jadwal.selesai', 'jadwal.tempat', 'jadwal.catatan'] as $f)@error($f)<p class="err">{{ $message }}</p>@enderror @endforeach
                    <div class="flex gap-2 mt-2"><button class="btn btn-sm"><x-ikon n="check" size="14" />Simpan</button><button type="button" wire:click="$set('formJadwal', false)" class="btn btn-ghost btn-sm">Batal</button></div>
                </form>
            @endif
            <ul class="divide-y divide-slate-100">
                @forelse ($d->jadwalBimbingan as $j)
                    <li class="py-2 flex items-center gap-3" wire:key="j{{ $j->id }}">
                        <span class="w-16 shrink-0 font-bold text-navy text-[13px]">{{ $j->hariLabel() }}</span>
                        <span class="tabular-nums text-[13px] text-slate-700 shrink-0">{{ $j->jam() }}</span>
                        <span class="flex-1 min-w-0 text-[12.5px] text-slate-500 truncate">{{ $j->tempat }}@if ($j->catatan) · {{ $j->catatan }}@endif</span>
                        <button wire:click="jadwalUbah({{ $j->id }})" class="btn btn-ghost btn-icon btn-sm" aria-label="Ubah"><x-ikon n="pencil" size="14" /></button>
                        <button wire:click="jadwalHapus({{ $j->id }})" wire:confirm="Hapus jadwal ini?" class="btn btn-ghost btn-icon btn-sm" aria-label="Hapus"><x-ikon n="trash" size="14" /></button>
                    </li>
                @empty
                    <li><x-kosong ikon="calendar" judul="Belum ada jadwal" class="!py-4" /></li>
                @endforelse
            </ul>
        </section>

        {{-- Pengumuman --}}
        <section class="card">
            <div class="card-head">
                <span class="card-ikon"><x-ikon n="megaphone" size="16" /></span>
                <div class="flex-1"><div class="card-title">Pengumuman untuk mahasiswa bimbingan</div><div class="card-sub">{{ $bimbingan->count() }} mahasiswa bimbingan skripsi & wali</div></div>
                @unless ($formUmum)<button wire:click="umumBaru" class="btn btn-sm" @disabled($bimbingan->isEmpty())><x-ikon n="plus" size="14" />Pengumuman</button>@endunless
            </div>
            @if ($formUmum)
                <form wire:submit="umumKirim" class="rounded-xl ring-1 ring-inset ring-gold/40 bg-gold-50/40 p-3 mb-3 animate-muncul">
                    <label class="label">Judul</label><input wire:model="umum.judul" class="field">@error('umum.judul')<p class="err">{{ $message }}</p>@enderror
                    <label class="label mt-2">Isi</label><textarea wire:model="umum.isi" rows="4" class="field"></textarea>@error('umum.isi')<p class="err">{{ $message }}</p>@enderror
                    <div class="grid gap-2 sm:grid-cols-2 mt-2">
                        <div><label class="label">Sasaran</label><select wire:model.live="umum.sasaran" class="field">@foreach (\App\Models\PengumumanDosen::SASARAN as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select>@error('umum.sasaran')<p class="err">{{ $message }}</p>@enderror</div>
                        <div><label class="label">Tayang sampai <span class="text-slate-400 font-normal">(opsional)</span></label><input type="date" wire:model="umum.tayang_sampai" class="field">@error('umum.tayang_sampai')<p class="err">{{ $message }}</p>@enderror</div>
                    </div>
                    @if (($umum['sasaran'] ?? '') === 'pilih')
                        <div class="mt-2 max-h-48 overflow-y-auto rounded-lg ring-1 ring-inset ring-slate-200 bg-white p-2 grid gap-1 sm:grid-cols-2">
                            @foreach ($bimbingan as $m)
                                <label class="flex items-center gap-2 text-[12.5px] px-1.5 py-1 rounded hover:bg-slate-50"><input type="checkbox" wire:model="pilih" value="{{ $m->id }}" class="cek"><span class="truncate">{{ $m->nama }} <span class="font-mono text-slate-400">{{ $m->nim }}</span></span></label>
                            @endforeach
                        </div>
                        @error('pilih')<p class="err">{{ $message }}</p>@enderror
                    @endif
                    <div class="grid gap-2 sm:grid-cols-[1fr_auto] items-end mt-2">
                        <div><label class="label">Lampiran <span class="text-slate-400 font-normal">(opsional, maks {{ $maksMb }} MB)</span></label><input type="file" wire:model="lampiran" class="field">@error('lampiran')<p class="err">{{ $message }}</p>@enderror</div>
                        <label class="pilihan"><input type="checkbox" wire:model="umum.disematkan" class="cek">Sematkan</label>
                    </div>
                    <div class="flex gap-2 mt-3"><button class="btn btn-sm" wire:loading.attr="disabled"><x-ikon n="send" size="14" />Kirim</button><button type="button" wire:click="$set('formUmum', false)" class="btn btn-ghost btn-sm">Batal</button></div>
                </form>
            @endif
            <ul class="divide-y divide-slate-100">
                @forelse ($daftarUmum as $p)
                    <li class="py-2.5" wire:key="p{{ $p->id }}">
                        <div class="flex items-start gap-2">
                            <div class="min-w-0 flex-1">
                                <div class="font-semibold text-slate-800 text-[13.5px]">@if ($p->disematkan)<x-ikon n="pin" size="13" class="inline text-gold-700" /> @endif{{ $p->judul }}</div>
                                <div class="text-[11.5px] text-slate-500">{{ $p->created_at->translatedFormat('j M Y') }} · {{ $p->sasaranLabel() }} · {{ $p->penerima_count }} penerima @if (! $p->tayang())· <span class="text-slate-400">tidak tayang</span>@elseif ($p->tayang_sampai)· sampai {{ $p->tayang_sampai->translatedFormat('j M') }}@endif</div>
                            </div>
                            <button wire:click="umumSemat({{ $p->id }})" class="btn btn-ghost btn-icon btn-sm" aria-label="Sematkan"><x-ikon n="pin" size="14" /></button>
                            <button wire:click="umumHapus({{ $p->id }})" wire:confirm="Hapus pengumuman ini?" class="btn btn-ghost btn-icon btn-sm" aria-label="Hapus"><x-ikon n="trash" size="14" /></button>
                        </div>
                        <p class="text-[12.5px] text-slate-600 mt-1 whitespace-pre-line line-clamp-3">{{ $p->isi }}</p>
                        @if ($p->lampiran)<a href="{{ route('berkas.show', $p->lampiran) }}" target="_blank" class="text-[12px] text-navy-500 hover:underline inline-flex items-center gap-1 mt-1"><x-ikon n="file" size="13" />{{ $p->lampiran->nama_asli ?? 'Lampiran' }}</a>@endif
                    </li>
                @empty
                    <li><x-kosong ikon="megaphone" judul="Belum ada pengumuman" class="!py-4" /></li>
                @endforelse
            </ul>
        </section>
    </div>

    <div class="flex flex-col gap-4 min-w-0">
        <form wire:submit="simpanKontak" class="card">
            <div class="card-head"><span class="card-ikon"><x-ikon n="phone" size="16" /></span><div><div class="card-title">Cara menghubungi</div><div class="card-sub">Ditampilkan ke mahasiswa bimbingan, staf, dan dosen</div></div></div>
            <div class="flex flex-wrap gap-2">
                <label class="pilihan"><input type="checkbox" wire:model.live="kontak.kontak_email" class="cek">Email</label>
                <label class="pilihan"><input type="checkbox" wire:model.live="kontak.kontak_wa" class="cek">WhatsApp</label>
            </div>
            @error('kontak.kontak_email')<p class="err">{{ $message }}</p>@enderror
            @if ($kontak['kontak_email'] ?? false)<p class="text-[12px] text-slate-500 mt-1.5">{{ $email ?? 'Email belum tercatat' }}</p>@endif
            @if ($kontak['kontak_wa'] ?? false)
                <label class="label mt-2">Nomor WA</label><input wire:model="kontak.wa" inputmode="tel" class="field" placeholder="08xxxxxxxxxx">@error('kontak.wa')<p class="err">{{ $message }}</p>@enderror
            @endif
            <label class="label mt-2">Jam boleh dihubungi <span class="text-slate-400 font-normal">(opsional)</span></label><input wire:model="kontak.kontak_jam" class="field" placeholder="mis. hari kerja 08.00–16.00">
            <label class="label mt-2">Catatan <span class="text-slate-400 font-normal">(opsional)</span></label><input wire:model="kontak.kontak_catatan" class="field" placeholder="mis. sebutkan nama & NPM di awal pesan">
            <details class="mt-3 group" @if ($kontak['templat_wa'] || $kontak['templat_email']) open @endif>
                <summary class="cursor-pointer text-[12.5px] font-semibold text-navy-500 select-none">Pesan pembuka dari mahasiswa</summary>
                <p class="text-[11.5px] text-slate-500 mt-1.5">Isian: <code>{dosen}</code> <code>{nama}</code> <code>{npm}</code> <code>{judul}</code> <code>{peran}</code>. Bagian dalam <code>[ ]</code> hilang bila isiannya kosong. Kosongkan untuk memakai pesan bawaan prodi.</p>
                @if ($kontak['kontak_wa'] ?? false)
                    <label class="label mt-2">Pesan WhatsApp</label><textarea wire:model.live.debounce.500ms="kontak.templat_wa" rows="3" class="field" placeholder="{{ $templatWa }}"></textarea>@error('kontak.templat_wa')<p class="err">{{ $message }}</p>@enderror
                    <p class="text-[11.5px] text-slate-500 mt-1 rounded-md bg-emerald-50/60 px-2 py-1.5">{{ $contoh['wa'] }}</p>
                @endif
                @if ($kontak['kontak_email'] ?? false)
                    <label class="label mt-2">Subjek email</label><input wire:model.live.debounce.500ms="kontak.templat_email" class="field" placeholder="{{ $templatEmail }}">@error('kontak.templat_email')<p class="err">{{ $message }}</p>@enderror
                    <p class="text-[11.5px] text-slate-500 mt-1 rounded-md bg-slate-50 px-2 py-1.5">{{ $contoh['email'] }}</p>
                @endif
            </details>
            <div class="flex mt-3"><button class="btn btn-sm ml-auto"><x-ikon n="check" size="14" />Simpan</button></div>
        </form>

        <form wire:submit="simpanCuti" class="card">
            <div class="card-head"><span class="card-ikon !bg-amber-50 !text-amber-700"><x-ikon n="clock" size="16" /></span><div><div class="card-title">Tidak tersedia</div><div class="card-sub">Cuti, dinas, atau studi lanjut</div></div></div>
            @if ($d->sedangCuti())<p class="mb-2"><span class="chip chip-warn">Tidak tersedia sampai {{ $d->cuti_sampai->translatedFormat('j M Y') }}</span></p>@endif
            <div class="grid grid-cols-2 gap-2">
                <div><label class="label">Dari</label><input type="date" wire:model="cuti.cuti_dari" class="field"></div>
                <div><label class="label">Sampai</label><input type="date" wire:model="cuti.cuti_sampai" class="field"></div>
            </div>
            @error('cuti.cuti_dari')<p class="err">{{ $message }}</p>@enderror @error('cuti.cuti_sampai')<p class="err">{{ $message }}</p>@enderror
            <label class="label mt-2">Keterangan</label><input wire:model="cuti.cuti_ket" class="field" placeholder="mis. dinas luar kota">
            <div class="flex gap-2 mt-3">@if ($d->cuti_sampai)<button type="button" wire:click="hapusCuti" class="btn btn-ghost btn-sm">Hapus</button>@endif<button class="btn btn-sm ml-auto"><x-ikon n="check" size="14" />Simpan</button></div>
        </form>
    </div>
</div>
