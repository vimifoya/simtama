<div class="flex flex-col gap-3">
    <x-sandi-baru :daftar="$sandiBaru" />

    <div class="flex flex-wrap gap-2 items-center">
        <input type="search" wire:model.live.debounce.300ms="cari" placeholder="Cari nama, NIP, NIDN" class="field !w-56">
        <select wire:model.live="jenis" class="field !w-auto">
            <option value="">Semua dosen</option>
            <option value="homebase">Homebase Informatika</option>
            <option value="luar">Luar homebase</option>
        </select>
        @if ($bolehKelola)<button wire:click="baru" class="btn ml-auto">+ Dosen</button>@endif
    </div>
    <p class="muted -mt-1">Dosen homebase dibatasi kuota bimbingan {{ config('simtama.kuota_bimbingan_persen') }}% dari mahasiswa aktif (PU + PP). Dosen luar homebase tidak dibatasi.</p>

    @if ($bolehKelola)
        <details class="card !py-2">
            <summary class="cursor-pointer font-semibold text-sm text-navy">Impor dari CSV</summary>
            <form wire:submit="impor" class="mt-2 flex flex-wrap gap-2 items-center">
                <input type="file" wire:model="csv" accept=".csv,text/csv" class="text-sm">
                <button class="btn btn-sm" wire:loading.attr="disabled">Impor</button>
                @error('csv')<p class="err w-full">{{ $message }}</p>@enderror
                <p class="muted w-full">Kolom: <code>nip, nidn, nama, gelar_depan, gelar_belakang, homebase, instansi, kbk, email, hp</code>. <code>homebase</code> isi 1 atau 0. Akun login (NIP, atau NIDN bila tanpa NIP) dibuat otomatis.</p>
            </form>
            @if ($hasilImpor)
                <div class="mt-2 text-sm">Dibuat {{ $hasilImpor['dibuat'] }}, diperbarui {{ $hasilImpor['diperbarui'] }}, galat {{ count($hasilImpor['galat']) }}.
                    @foreach ($hasilImpor['galat'] as $g)<div class="err">{{ $g }}</div>@endforeach
                </div>
            @endif
        </details>
    @endif

    @if ($form)
        <form wire:submit="simpan" class="card grid gap-3 grid-cols-2 md:grid-cols-4">
            <h2 class="h2 !text-base col-span-full">{{ $editId ? 'Ubah dosen' : 'Dosen baru' }}</h2>
            <label class="inline-flex items-center gap-1.5 text-sm col-span-full"><input type="checkbox" wire:model.live="homebase" class="rounded border-gray-300 text-navy"> Homebase Prodi Informatika</label>
            <div><label class="label">Gelar depan</label><input wire:model="gelar_depan" class="field"></div>
            <div class="col-span-2"><label class="label">Nama (tanpa gelar)</label><input wire:model="nama" class="field">@error('nama')<p class="err">{{ $message }}</p>@enderror</div>
            <div><label class="label">Gelar belakang</label><input wire:model="gelar_belakang" class="field"></div>
            <div><label class="label">NIP</label><input wire:model="nip" class="field">@error('nip')<p class="err">{{ $message }}</p>@enderror</div>
            <div><label class="label">NIDN</label><input wire:model="nidn" class="field">@error('nidn')<p class="err">{{ $message }}</p>@enderror</div>
            <div class="col-span-2"><label class="label">KBK / bidang keahlian</label><input wire:model="kbk" class="field"></div>
            @unless ($homebase)
                <div class="col-span-2"><label class="label">Instansi / prodi asal</label><input wire:model="instansi" class="field">@error('instansi')<p class="err">{{ $message }}</p>@enderror</div>
            @endunless
            <div><label class="label">Email</label><input wire:model="email" type="email" class="field">@error('email')<p class="err">{{ $message }}</p>@enderror</div>
            <div><label class="label">Nomor HP</label><input wire:model="phone" class="field"></div>
            <label class="inline-flex items-center gap-1.5 text-sm self-end"><input type="checkbox" wire:model="aktif" class="rounded border-gray-300 text-navy"> Aktif</label>
            @if (! $editId || $buatAkun)
                <label class="inline-flex items-center gap-1.5 text-sm self-end"><input type="checkbox" wire:model="buatAkun" class="rounded border-gray-300 text-navy"> Buat akun login</label>
            @endif
            <div class="col-span-full flex gap-2">
                <button class="btn">Simpan</button>
                <button type="button" wire:click="$set('form', false)" class="btn btn-ghost">Batal</button>
            </div>
        </form>
    @endif

    <div class="card !p-0 overflow-x-auto">
        <table class="tbl">
            <thead><tr><th>Nama</th><th>NIP / NIDN</th><th>Jenis</th><th>KBK</th><th class="text-right">Mhs PA</th><th>Akun</th><th></th></tr></thead>
            <tbody>
            @forelse ($rows as $d)
                <tr wire:key="d{{ $d->id }}" @class(['opacity-60' => ! $d->aktif])>
                    <td class="font-semibold">{{ $d->nama_lengkap }}</td>
                    <td class="whitespace-nowrap">{{ $d->nip ?? '-' }}<div class="muted !text-xs">{{ $d->nidn }}</div></td>
                    <td>@if ($d->homebase)<span class="chip chip-navy">Homebase</span>@else<span class="chip chip-neutral">Luar</span><div class="muted !text-xs">{{ $d->instansi }}</div>@endif</td>
                    <td>{{ $d->kbk ?? '-' }}</td>
                    <td class="text-right">{{ $d->jumlah_pa }}</td>
                    <td>@if ($d->user)<span class="chip {{ $d->user->is_active ? 'chip-info' : 'chip-bad' }}">{{ $d->user->is_active ? 'Ada' : 'Nonaktif' }}</span>@else<span class="muted">-</span>@endif</td>
                    <td class="text-right">@if ($bolehKelola)<button wire:click="edit({{ $d->id }})" class="btn btn-ghost btn-sm">Ubah</button>@endif</td>
                </tr>
            @empty
                <tr><td colspan="7" class="muted text-center py-4">Tidak ada data.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
