<div class="flex flex-col gap-4 max-w-4xl">
    <form wire:submit="simpan" class="card">
        <div class="card-head">
            <span class="card-ikon"><x-ikon n="cloud" size="16" /></span>
            <div><div class="card-title">Disk aktif untuk unggahan baru</div><div class="card-sub">Berkas lama tetap dibaca dari disk asalnya. Kredensial cloud diisi di sini (tersimpan terenkripsi); isian <code>.env</code> jadi cadangan.</div></div>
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
                                <span class="block text-[12px] text-slate-400 font-mono">{{ $nama }}@if ($s = $statistik[$nama] ?? null) · {{ $s->jumlah }} berkas · {{ number_format($s->total / 1048576, 1, ',', '.') }} MB @endif</span>
                            </span>
                        </label>
                        <span class="chip {{ $d['siap'] ? 'chip-ok' : 'chip-neutral' }}"><span class="dot"></span>{{ $d['siap'] ? 'Terkonfigurasi' : 'Belum dikonfigurasi' }}</span>
                        <button type="button" wire:click="uji('{{ $nama }}')" class="btn btn-ghost btn-sm" wire:loading.attr="disabled" wire:target="uji('{{ $nama }}')">
                            <x-ikon n="refresh" size="14" wire:loading.class="animate-spin" wire:target="uji('{{ $nama }}')" />Uji koneksi
                        </button>
                    </div>
                    @if ($kr = $kredensial[$nama] ?? null)
                        <div class="mt-2 flex flex-wrap items-center gap-x-3 gap-y-1.5 text-[12px] text-slate-500 sm:pl-[60px]">
                            <span class="inline-flex items-center gap-1"><x-ikon n="key" size="13" />{{ $kr['sumber'] === 'sistem' ? 'Kredensial dari pengaturan sistem' : 'Kredensial dari .env' }}</span>
                            @if ($kr['info'])<span class="font-mono truncate max-w-[260px]" title="{{ $kr['info'] }}">{{ $kr['info'] }}</span>@endif
                            @if ($d['siap'])
                                <span @class(['inline-flex items-center gap-1', 'text-emerald-700' => $kr['diuji'], 'text-amber-700' => ! $kr['diuji']])><x-ikon :n="$kr['diuji'] ? 'check-circle' : 'clock'" size="13" />{{ $kr['diuji'] ? 'Lolos uji' : 'Belum diuji' }}</span>
                            @endif
                            <span class="flex-1"></span>
                            @if ($nama === 's3' && ! $s3Terpasang)
                                <span class="text-amber-700">Butuh paket <code>league/flysystem-aws-s3-v3</code> di server.</span>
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
            <p class="text-[12px] text-slate-400 flex-1 min-w-[200px]">Pastikan <code>upload_max_filesize</code> dan <code>post_max_size</code> PHP di hosting tidak lebih kecil.</p>
            <button class="btn"><x-ikon n="check" size="16" />Simpan</button>
        </div>
    </form>

    @if ($ubah)
        @php($tersimpan = $kredensial[$ubah]['tersimpan'])
        <x-form-panel wire:submit="simpanKredensial" :judul="'Kredensial '.$disks[$ubah]['label']" ikon="key" tutup="$set('ubah', null)" class="animate-muncul" x-init="$el.scrollIntoView({behavior: 'smooth', block: 'nearest'})">
            <p class="text-[12.5px] text-slate-500 mb-3 flex items-start gap-1.5"><x-ikon n="lock" size="14" class="mt-0.5 shrink-0" /><span>Disimpan terenkripsi dengan <code>APP_KEY</code>. Kolom rahasia tidak ditampilkan ulang; kosongkan untuk mempertahankan nilai lama. Jangan ganti <code>APP_KEY</code> server, atau kredensial harus diisi ulang.</span></p>
            @if ($ubah === 'gdrive')
                <div class="grid sm:grid-cols-2 gap-3">
                    <div class="sm:col-span-2">
                        <label class="label">Berkas JSON service account @if ($tersimpan['serviceAccountJson'])<span class="chip chip-ok ml-1"><span class="dot"></span>tersimpan</span>@endif</label>
                        <input type="file" wire:model="berkasSa" accept=".json,application/json" class="field !h-auto py-1.5 file:mr-3 file:rounded-md file:border-0 file:bg-navy-50 file:px-2.5 file:py-1 file:text-[12.5px] file:font-semibold file:text-navy">
                        <p class="text-[11.5px] text-slate-400 mt-1">Google Cloud Console → IAM → Service accounts → Keys → Add key (JSON). Tambahkan email service account sebagai <b>Content manager</b> di Shared Drive.</p>
                        @error('berkasSa')<p class="err">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="label">ID Shared Drive</label>
                        <input wire:model="isian.sharedDriveId" class="field font-mono" placeholder="0AbC...xyz">
                        <p class="text-[11.5px] text-slate-400 mt-1">Bagian akhir URL Shared Drive.</p>
                        @error('isian.sharedDriveId')<p class="err">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="label">Folder induk</label>
                        <input wire:model="isian.folder" class="field" placeholder="SIMTAMA">
                        @error('isian.folder')<p class="err">{{ $message }}</p>@enderror
                    </div>
                </div>
                <details class="mt-3 rounded-lg ring-1 ring-inset ring-slate-200 p-3" @if (filled($isian['clientId'] ?? null)) open @endif>
                    <summary class="cursor-pointer text-[12.5px] font-semibold text-slate-600">Lanjutan: OAuth akun Google pribadi (tanpa Shared Drive)</summary>
                    <div class="grid sm:grid-cols-3 gap-3 mt-3">
                        <div><label class="label">Client ID</label><input wire:model="isian.clientId" class="field font-mono"></div>
                        <div><label class="label">Client secret @if ($tersimpan['clientSecret'])<span class="text-emerald-700 font-normal">· tersimpan</span>@endif</label><input wire:model="isian.clientSecret" type="password" autocomplete="new-password" class="field" placeholder="{{ $tersimpan['clientSecret'] ? '••••••••' : '' }}"></div>
                        <div><label class="label">Refresh token @if ($tersimpan['refreshToken'])<span class="text-emerald-700 font-normal">· tersimpan</span>@endif</label><input wire:model="isian.refreshToken" type="password" autocomplete="new-password" class="field" placeholder="{{ $tersimpan['refreshToken'] ? '••••••••' : '' }}"></div>
                    </div>
                </details>
            @else
                <div class="grid sm:grid-cols-2 gap-3">
                    <div class="sm:col-span-2"><label class="label">Endpoint</label><input wire:model="isian.endpoint" class="field font-mono" placeholder="https://<akun>.r2.cloudflarestorage.com">@error('isian.endpoint')<p class="err">{{ $message }}</p>@enderror</div>
                    <div><label class="label">Region</label><input wire:model="isian.region" class="field" placeholder="auto / us-east-1">@error('isian.region')<p class="err">{{ $message }}</p>@enderror</div>
                    <div><label class="label">Bucket</label><input wire:model="isian.bucket" class="field font-mono">@error('isian.bucket')<p class="err">{{ $message }}</p>@enderror</div>
                    <div><label class="label">Access key ID</label><input wire:model="isian.key" class="field font-mono" autocomplete="off">@error('isian.key')<p class="err">{{ $message }}</p>@enderror</div>
                    <div><label class="label">Secret access key @if ($tersimpan['secret'])<span class="text-emerald-700 font-normal">· tersimpan</span>@endif</label><input wire:model="isian.secret" type="password" autocomplete="new-password" class="field" placeholder="{{ $tersimpan['secret'] ? '••••••••' : '' }}">@error('isian.secret')<p class="err">{{ $message }}</p>@enderror</div>
                    <label class="sm:col-span-2 flex items-center gap-2 text-[13px] text-slate-600"><input type="checkbox" wire:model="isian.use_path_style_endpoint" class="rounded text-navy focus:ring-navy-600">Path-style endpoint (MinIO, beberapa penyedia lokal)</label>
                </div>
            @endif
            <div class="mt-4 flex flex-wrap justify-end gap-2">
                <button type="button" wire:click="$set('ubah', null)" class="btn btn-ghost">Batal</button>
                <button class="btn" wire:loading.attr="disabled" wire:target="simpanKredensial,berkasSa"><x-ikon n="lock" size="16" />Simpan terenkripsi</button>
            </div>
        </x-form-panel>
    @endif
</div>
