<div class="flex flex-col gap-4 max-w-4xl">
@php
    $ukuran = function ($b) {
        if ($b === null) return '–';
        return $b >= 1073741824 ? number_format($b / 1073741824, 1, ',', '.').' GB' : number_format($b / 1048576, 1, ',', '.').' MB';
    };
@endphp
    @if (session('status'))
        <div class="rounded-xl bg-navy-50 ring-1 ring-inset ring-navy-100 px-3.5 py-2.5 text-[13px] text-navy flex items-start gap-2"><x-ikon n="info" size="15" class="mt-0.5 shrink-0" />{{ session('status') }}</div>
    @endif
    <form wire:submit="simpan" class="card">
        <div class="card-head">
            <span class="card-ikon"><x-ikon n="cloud" size="16" /></span>
            <div><div class="card-title">Tempat menyimpan unggahan baru</div><div class="card-sub">Berkas lama tetap dibuka dari tempat asalnya.</div></div>
        </div>
        <div class="flex flex-col gap-2">
            @foreach ($disks as $nama => $d)
                <div wire:key="disk-{{ $nama }}" @class(['rounded-xl ring-1 ring-inset p-3 transition', 'ring-navy-600/50 bg-navy-50/50' => $diskAktif === $nama, 'ring-slate-200' => $diskAktif !== $nama, 'opacity-70' => ! $d['siap']])>
                    <div class="flex flex-wrap items-center gap-3">
                        <label class="flex items-center gap-3 flex-1 min-w-[220px] cursor-pointer">
                            <input type="radio" wire:model.live="diskAktif" value="{{ $nama }}" @disabled(! $d['siap']) class="text-navy focus:ring-navy-600">
                            <span @class(['w-9 h-9 rounded-lg flex items-center justify-center shrink-0', 'bg-navy text-gold' => $diskAktif === $nama, 'bg-slate-100 text-slate-500' => $diskAktif !== $nama])><x-ikon :n="$nama === 'berkas_lokal' ? 'database' : 'cloud'" size="17" /></span>
                            <span class="min-w-0">
                                <span class="block font-semibold text-[13.5px] text-slate-800">{{ $d['label'] }}</span>
                                @php
                                    $st = $nama === 'gdrive'
                                        ? ['jumlah' => array_sum($drive['berkas']), 'total' => $drive['pakai']]
                                        : (($x = $statistik[$nama] ?? null) ? ['jumlah' => $x->jumlah, 'total' => $x->total] : null);
                                @endphp
                                <span class="block text-[12px] text-slate-400">
                                    @if ($nama === 'gdrive')
                                        {{ $drive['akun']->count() }} akun · {{ $st['jumlah'] }} berkas · terpakai {{ $ukuran($drive['pakai']) }} dari {{ $ukuran($drive['batas'] ?: null) }}
                                    @elseif ($st)
                                        {{ $st['jumlah'] }} berkas · {{ $ukuran($st['total']) }}
                                    @else
                                        Belum ada berkas
                                    @endif
                                </span>
                            </span>
                        </label>
                        <span class="chip {{ $d['siap'] ? 'chip-ok' : 'chip-neutral' }}"><span class="dot"></span>{{ $d['siap'] ? 'Siap' : ($nama === 'gdrive' ? 'Belum ada akun' : 'Belum diatur') }}</span>
                        <button type="button" wire:click="uji('{{ $nama }}')" class="btn btn-ghost btn-sm" wire:loading.attr="disabled" wire:target="uji('{{ $nama }}')">
                            <x-ikon n="refresh" size="14" wire:loading.class="animate-spin" wire:target="uji('{{ $nama }}')" />Uji koneksi
                        </button>
                    </div>
                    @if ($kr = $kredensial[$nama] ?? null)
                        <div class="mt-2 flex flex-wrap items-center gap-x-3 gap-y-1.5 text-[12px] text-slate-500 sm:pl-[60px]">
                            <span class="inline-flex items-center gap-1"><x-ikon n="key" size="13" />{{ $kr['sumber'] === 'sistem' ? 'Kredensial tersimpan' : 'Kredensial bawaan server' }}</span>
                            @if ($kr['info'])<span class="font-mono truncate max-w-[260px]" title="{{ $kr['info'] }}">{{ $kr['info'] }}</span>@endif
                            @if ($d['siap'])
                                <span @class(['inline-flex items-center gap-1', 'text-emerald-700' => $kr['diuji'], 'text-amber-700' => ! $kr['diuji']])><x-ikon :n="$kr['diuji'] ? 'check-circle' : 'clock'" size="13" />{{ $kr['diuji'] ? 'Lolos uji' : 'Belum diuji' }}</span>
                            @endif
                            <span class="flex-1"></span>
                            @if ($nama === 's3' && ! $s3Terpasang)
                                <span class="text-amber-700">Belum tersedia di server ini.</span>
                            @endif
                            @if ($kr['sumber'] === 'sistem')
                                <button type="button" wire:click="hapusKredensial('{{ $nama }}')" wire:confirm="Hapus kredensial {{ $d['label'] }} dari pengaturan?" class="btn btn-ghost btn-sm !text-rose-700"><x-ikon n="trash" size="14" />Hapus</button>
                            @endif
                            <button type="button" wire:click="bukaKredensial('{{ $nama }}')" class="btn btn-ghost btn-sm"><x-ikon n="pencil" size="14" />{{ $kr['sumber'] === 'sistem' ? 'Ubah kredensial' : 'Atur kredensial' }}</button>
                        </div>
                        @if ($kr['galat'])
                            <p class="mt-2 text-[12.5px] text-rose-700 flex items-start gap-1.5"><x-ikon n="alert" size="14" class="mt-0.5" />{{ $kr['galat'] }}</p>
                        @endif
                    @endif
                    @if (isset($hasilUji[$nama]))
                        <p @class(['mt-2 text-[12.5px] flex items-start gap-1.5 animate-muncul', 'text-emerald-700' => $hasilUji[$nama]['ok'], 'text-rose-700' => ! $hasilUji[$nama]['ok']])>
                            <x-ikon :n="$hasilUji[$nama]['ok'] ? 'check-circle' : 'alert'" size="14" class="mt-0.5" />{{ $hasilUji[$nama]['pesan'] }}
                        </p>
                    @endif
                </div>
            @endforeach
            @error('diskAktif')<p class="err">{{ $message }}</p>@enderror
        </div>
        <div class="mt-4 pt-3 border-t border-slate-100 flex flex-wrap items-end gap-3">
            <div>
                <label class="label">Ukuran maksimum per berkas</label>
                <div class="flex items-center gap-2"><input wire:model="maksMb" type="number" class="field !w-24"><span class="muted">MB</span></div>
                @error('maksMb')<p class="err">{{ $message }}</p>@enderror
            </div>
            <span class="flex-1"></span>
            <button class="btn"><x-ikon n="check" size="16" />Simpan</button>
        </div>
    </form>

    @if ($ubah)
        @php $tersimpan = $kredensial[$ubah]['tersimpan']; @endphp
        <x-form-panel wire:submit="simpanKredensial" :judul="'Kredensial '.$disks[$ubah]['label']" ikon="key" tutup="$set('ubah', null)" class="animate-muncul" x-init="$el.scrollIntoView({behavior: 'smooth', block: 'nearest'})">
            <p class="text-[12.5px] text-slate-500 mb-3 flex items-start gap-1.5"><x-ikon n="lock" size="14" class="mt-0.5 shrink-0" /><span>Kolom rahasia tidak ditampilkan ulang; kosongkan untuk mempertahankan nilai lama.</span></p>
                <div class="grid sm:grid-cols-2 gap-3">
                    <div class="sm:col-span-2"><label class="label">Endpoint</label><input wire:model="isian.endpoint" class="field font-mono" placeholder="https://<akun>.r2.cloudflarestorage.com">@error('isian.endpoint')<p class="err">{{ $message }}</p>@enderror</div>
                    <div><label class="label">Region</label><input wire:model="isian.region" class="field" placeholder="auto / us-east-1">@error('isian.region')<p class="err">{{ $message }}</p>@enderror</div>
                    <div><label class="label">Bucket</label><input wire:model="isian.bucket" class="field font-mono">@error('isian.bucket')<p class="err">{{ $message }}</p>@enderror</div>
                    <div><label class="label">Access key ID</label><input wire:model="isian.key" class="field font-mono" autocomplete="off">@error('isian.key')<p class="err">{{ $message }}</p>@enderror</div>
                    <div><label class="label">Secret access key @if ($tersimpan['secret'])<span class="text-emerald-700 font-normal">· tersimpan</span>@endif</label><input wire:model="isian.secret" type="password" autocomplete="new-password" class="field" placeholder="{{ $tersimpan['secret'] ? '••••••••' : '' }}">@error('isian.secret')<p class="err">{{ $message }}</p>@enderror</div>
                    <label class="sm:col-span-2 flex items-center gap-2 text-[13px] text-slate-600"><input type="checkbox" wire:model="isian.use_path_style_endpoint" class="rounded text-navy focus:ring-navy-600">Path-style endpoint (MinIO, beberapa penyedia lokal)</label>
                </div>
            <div class="mt-4 flex flex-wrap justify-end gap-2">
                <button type="button" wire:click="$set('ubah', null)" class="btn btn-ghost">Batal</button>
                <button class="btn" wire:loading.attr="disabled" wire:target="simpanKredensial"><x-ikon n="lock" size="16" />Simpan terenkripsi</button>
            </div>
        </x-form-panel>
    @endif

    {{-- Google Drive: banyak akun, diisi bergiliran --}}
    <div class="card">
        <div class="card-head flex-wrap">
            <span class="card-ikon"><x-ikon n="cloud" size="16" /></span>
            <div class="flex-1 min-w-[200px]"><div class="card-title">Akun Google Drive</div><div class="card-sub">Unggahan masuk ke akun teratas yang belum penuh, lalu pindah otomatis ke akun berikutnya.</div></div>
            @if ($klienAda)
                <a href="{{ route('pengaturan.drive.hubungkan') }}" class="btn btn-sm w-full sm:w-auto"><x-ikon n="plus" size="14" />Hubungkan akun Google</a>
            @endif
        </div>
        @unless ($klienAda)
            <p class="text-[13px] text-amber-800 bg-amber-50 rounded-lg px-3 py-2 flex items-start gap-2"><x-ikon n="alert" size="15" class="mt-0.5 shrink-0" /><span>Isi Client Google dulu di <a href="{{ route('pengaturan.akun') }}" class="underline font-semibold">Akun &amp; login</a>, lalu kembali ke sini.</span></p>
        @endunless
        @if ($drive['batas'])
            @php $persenTotal = min(100, round($drive['pakai'] / $drive['batas'] * 100)); @endphp
            <div class="mb-3">
                <div class="flex justify-between text-[12px] text-slate-500 mb-1"><span>Total semua akun</span><span>{{ $ukuran($drive['pakai']) }} / {{ $ukuran($drive['batas']) }}</span></div>
                <div class="h-2 rounded-full bg-slate-100 overflow-hidden"><div class="h-full bg-navy" style="width: {{ $persenTotal }}%"></div></div>
            </div>
        @endif
        <div class="flex flex-col gap-2">
            @forelse ($drive['akun'] as $a)
                @php
                    $persen = $a->persen();
                    $ambang = (int) pengaturan('drive.ambang');
                    $aktif = $drive['aktif_id'] === $a->id;
                @endphp
                <div wire:key="akun-{{ $a->id }}" @class(['rounded-xl ring-1 ring-inset p-3', 'ring-navy-600/50 bg-navy-50/40' => $aktif, 'ring-slate-200' => ! $aktif, 'opacity-70' => ! $a->giliran])>
                    <div class="flex flex-wrap items-center gap-2">
                        <div class="flex flex-col -my-1">
                            <button type="button" wire:click="geser({{ $a->id }}, -1)" class="text-slate-400 hover:text-navy" title="Naikkan" @disabled($loop->first)><x-ikon n="chevron-down" size="14" class="rotate-180" /></button>
                            <button type="button" wire:click="geser({{ $a->id }}, 1)" class="text-slate-400 hover:text-navy" title="Turunkan" @disabled($loop->last)><x-ikon n="chevron-down" size="14" /></button>
                        </div>
                        <div class="min-w-0 flex-1">
                            <div class="font-semibold text-[13.5px] text-slate-800 truncate">{{ $a->email }}</div>
                            <div class="text-[12px] text-slate-400">{{ $drive['berkas'][$a->disk()] ?? 0 }} berkas @if ($a->kuota_dicek_at) · dicek {{ $a->kuota_dicek_at->diffForHumans() }} @endif</div>
                        </div>
                        @if ($a->galat)
                            <span class="chip chip-bad"><span class="dot"></span>Bermasalah</span>
                        @elseif ($aktif)
                            <span class="chip chip-ok"><span class="dot"></span>Sedang dipakai</span>
                        @elseif (! $a->giliran)
                            <span class="chip chip-neutral"><span class="dot"></span>Di luar giliran</span>
                        @elseif ($a->penuh())
                            <span class="chip chip-warn"><span class="dot"></span>Penuh</span>
                        @else
                            <span class="chip chip-neutral"><span class="dot"></span>Menunggu giliran</span>
                        @endif
                    </div>
                    <div class="mt-2 sm:pl-6">
                        <div class="flex justify-between text-[12px] text-slate-500 mb-1">
                            <span>{{ $ukuran($a->kuota_pakai) }} dari {{ $ukuran($a->kuota_batas) }}</span>
                            <span>{{ $persen !== null ? str_replace('.', ',', $persen).'%' : '' }}</span>
                        </div>
                        <div class="relative h-2 rounded-full bg-slate-100 overflow-hidden">
                            <div @class(['h-full', 'bg-rose-500' => $persen >= $ambang, 'bg-amber-400' => $persen < $ambang && $persen >= $ambang - 10, 'bg-emerald-500' => $persen < $ambang - 10]) style="width: {{ min(100, $persen ?? 0) }}%"></div>
                            <div class="absolute inset-y-0 w-px bg-slate-500/60" style="left: {{ $ambang }}%" title="Ambang pindah akun"></div>
                        </div>
                        @if ($a->galat)
                            <p class="mt-2 text-[12.5px] text-rose-700 flex items-start gap-1.5"><x-ikon n="alert" size="14" class="mt-0.5 shrink-0" />{{ $a->galat }} @if ($klienAda)<a href="{{ route('pengaturan.drive.hubungkan') }}" class="underline font-semibold ml-1">Hubungkan ulang</a>@endif</p>
                        @endif
                        @if (isset($hasilUji['akun'.$a->id]))
                            <p @class(['mt-2 text-[12.5px] flex items-start gap-1.5', 'text-emerald-700' => $hasilUji['akun'.$a->id]['ok'], 'text-rose-700' => ! $hasilUji['akun'.$a->id]['ok']])>
                                <x-ikon :n="$hasilUji['akun'.$a->id]['ok'] ? 'check-circle' : 'alert'" size="14" class="mt-0.5 shrink-0" />{{ $hasilUji['akun'.$a->id]['pesan'] }}
                            </p>
                        @endif
                        <div class="mt-2 flex flex-wrap gap-1.5 justify-end">
                            <button type="button" wire:click="cekKuota({{ $a->id }})" class="btn btn-ghost btn-sm" wire:loading.attr="disabled" wire:target="cekKuota({{ $a->id }})"><x-ikon n="gauge" size="14" />Cek kuota</button>
                            <button type="button" wire:click="ujiAkun({{ $a->id }})" class="btn btn-ghost btn-sm" wire:loading.attr="disabled" wire:target="ujiAkun({{ $a->id }})"><x-ikon n="refresh" size="14" wire:loading.class="animate-spin" wire:target="ujiAkun({{ $a->id }})" />Uji</button>
                            <button type="button" wire:click="giliran({{ $a->id }})" class="btn btn-ghost btn-sm"><x-ikon :n="$a->giliran ? 'minus' : 'plus'" size="14" />{{ $a->giliran ? 'Keluarkan dari giliran' : 'Masukkan ke giliran' }}</button>
                            @if ($bisaPutus[$a->id] ?? false)
                                <button type="button" wire:click="putuskan({{ $a->id }})" wire:confirm="Putus akun {{ $a->email }} dari SIMTAMA?" class="btn btn-ghost btn-sm !text-rose-700"><x-ikon n="trash" size="14" />Putus</button>
                            @endif
                        </div>
                    </div>
                </div>
            @empty
                <x-kosong ikon="cloud" judul="Belum ada akun Google Drive" pesan="Hubungkan satu atau beberapa akun Google. Setiap akun Gmail gratis punya 15 GB." />
            @endforelse
        </div>
    </div>

    <livewire:pengaturan.aturan halaman="penyimpanan" />

    {{-- Cadangan database --}}
    <div class="card">
        <div class="card-head flex-wrap">
            <span class="card-ikon"><x-ikon n="database" size="16" /></span>
            <div class="flex-1 min-w-[200px]"><div class="card-title">Riwayat cadangan database</div><div class="card-sub">Cadangan berbentuk zip bersandi. Sandi diperlukan untuk membukanya, jadi simpan di tempat aman.</div></div>
            @if ($admin)
                <button type="button" wire:click="cadangkan" class="btn btn-sm w-full sm:w-auto" wire:loading.attr="disabled" wire:target="cadangkan"><x-ikon n="refresh" size="14" wire:loading.class="animate-spin" wire:target="cadangkan" />Cadangkan sekarang</button>
            @endif
        </div>
        <form wire:submit="simpanSandi" class="flex flex-wrap items-end gap-2 mb-3">
            <div class="flex-1 min-w-[220px]">
                <label class="label">Sandi cadangan @if ($adaSandi)<span class="text-emerald-700 font-normal">· tersimpan</span>@else<span class="text-amber-700 font-normal">· belum diisi</span>@endif</label>
                <input wire:model="sandiCadangan" type="password" autocomplete="new-password" class="field" placeholder="{{ $adaSandi ? 'Isi untuk mengganti' : 'Minimal 8 karakter' }}">
                @error('sandiCadangan')<p class="err">{{ $message }}</p>@enderror
            </div>
            <button class="btn btn-ghost"><x-ikon n="lock" size="15" />Simpan sandi</button>
            @if ($adaSandi)
                <button type="button" wire:click="hapusSandi" wire:confirm="Cadangan berikutnya tidak akan bersandi. Lanjutkan?" class="btn btn-ghost !text-rose-700">Hapus sandi</button>
            @endif
        </form>
        @if ($cadangan->isEmpty())
            <x-kosong ikon="database" judul="Belum ada cadangan" pesan="Cadangan pertama dibuat otomatis pada jam yang diatur, atau tekan Cadangkan sekarang." />
        @else
            <div class="divide-y divide-slate-100">
                @foreach ($cadangan as $c)
                    <div wire:key="cad-{{ $c->id }}" class="py-2 flex flex-wrap items-center gap-2 text-[13px]">
                        <x-ikon :n="$c->status === 'ok' ? 'check-circle' : 'x-circle'" size="15" @class(['text-emerald-600' => $c->status === 'ok', 'text-rose-600' => $c->status !== 'ok']) />
                        <div class="min-w-0 flex-1">
                            <div class="font-medium text-slate-800">{{ $c->created_at->translatedFormat('d M Y, H.i') }} <span class="text-slate-400 font-normal">· {{ $c->otomatis ? 'otomatis' : ($c->pembuat?->name ?? 'manual') }}</span></div>
                            <div class="text-[12px] text-slate-500">
                                @if ($c->status === 'ok')
                                    {{ $ukuran($c->ukuran) }} · {{ $c->bersandi ? 'bersandi' : 'tanpa sandi' }} · {{ $c->disk ? 'server + Google Drive' : 'server saja' }}
                                @endif
                                @if ($c->pesan)<span @class(['text-rose-700' => $c->status !== 'ok', 'text-amber-700' => $c->status === 'ok'])>{{ $c->status === 'ok' ? ' · ' : '' }}{{ $c->pesan }}</span>@endif
                            </div>
                        </div>
                        @if ($admin && $c->status === 'ok')
                            <a href="{{ route('pengaturan.cadangan.unduh', $c) }}" class="btn btn-ghost btn-sm"><x-ikon n="download" size="14" />Unduh</a>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</div>
