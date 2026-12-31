<div class="flex flex-col gap-4">
    <livewire:pengaturan.aturan halaman="akun" />

    <section class="card">
        <div class="card-head">
            <span class="card-ikon"><x-ikon n="key" size="16" /></span>
            <div class="flex-1"><div class="card-title">Client Google</div><div class="card-sub">Dipakai untuk "Masuk dengan Google" dan penyimpanan Google Drive</div></div>
            <span @class(['chip', 'chip-ok' => $adaGoogle, 'chip-neutral' => ! $adaGoogle])>{{ $adaGoogle ? 'Siap' : 'Belum diisi' }}</span>
        </div>
        @if ($adaGoogle && ! $ubahGoogle)
            <dl class="grid gap-2 sm:grid-cols-2 text-[13px]">
                <div><dt class="eyebrow">Client ID</dt><dd class="font-mono text-[12px] break-all">{{ $clientId }}</dd></div>
                <div><dt class="eyebrow">Client secret</dt><dd class="text-slate-600">Tersimpan{{ $diSistem ? '' : ' (dari berkas .env)' }}</dd></div>
            </dl>
            <div class="flex flex-wrap justify-end gap-2 mt-3">
                @if ($diSistem)<button wire:click="hapusGoogle" wire:confirm="Hapus client Google? Tombol masuk dengan Google dan Google Drive berhenti bekerja." class="btn btn-ghost btn-sm !text-rose-700">Hapus</button>@endif
                <button wire:click="$set('ubahGoogle', true)" class="btn btn-sm"><x-ikon n="pencil" size="14" />Ubah</button>
            </div>
        @else
            <form wire:submit="simpanGoogle" class="grid gap-3 sm:grid-cols-2">
                <div><label class="label" for="cid">Client ID</label><input id="cid" wire:model="clientId" class="field font-mono text-[12.5px]" placeholder="xxxx.apps.googleusercontent.com" autocomplete="off">@error('clientId')<p class="err">{{ $message }}</p>@enderror</div>
                <div><label class="label" for="csec">Client secret</label><input id="csec" type="password" wire:model="clientSecret" class="field" placeholder="{{ $diSistem ? 'Kosongkan bila tidak diganti' : '' }}" autocomplete="new-password">@error('clientSecret')<p class="err">{{ $message }}</p>@enderror</div>
                <div class="sm:col-span-2 flex justify-end gap-2">
                    @if ($adaGoogle)<button type="button" wire:click="$set('ubahGoogle', false)" class="btn btn-ghost">Batal</button>@endif
                    <button class="btn btn-gold">Simpan</button>
                </div>
            </form>
        @endif
        <div class="mt-3 pt-3 border-t border-slate-100 text-[12.5px] text-slate-600">
            <div class="eyebrow mb-1">Authorized redirect URI di Google Cloud</div>
            <code class="block font-mono text-[12px] bg-slate-50 rounded px-2 py-1 break-all select-all">{{ $urlLogin }}</code>
            @if ($urlDrive)<code class="block font-mono text-[12px] bg-slate-50 rounded px-2 py-1 break-all select-all mt-1">{{ $urlDrive }}</code>@endif
        </div>
    </section>
</div>
