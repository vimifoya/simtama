<div class="flex flex-col gap-3">
    <x-sandi-baru :daftar="$sandiBaru" />

    <div class="flex flex-wrap gap-2 items-center">
        <input type="search" wire:model.live.debounce.300ms="cari" placeholder="Cari NIM atau nama" class="field !w-56">
        <select wire:model.live="status" class="field !w-auto">
            <option value="">Semua status</option>
            @foreach (\App\Models\Mahasiswa::STATUS as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach
        </select>
        <select wire:model.live="angkatan" class="field !w-auto">
            <option value="">Semua angkatan</option>
            @foreach ($daftarAngkatan as $a)<option value="{{ $a }}">{{ $a }}</option>@endforeach
        </select>
        @if ($bolehKelola)<button wire:click="baru" class="btn ml-auto">+ Mahasiswa</button>@endif
    </div>

    @if ($bolehKelola)
        <details class="card !py-2">
            <summary class="cursor-pointer font-semibold text-sm text-navy">Impor dari CSV</summary>
            <form wire:submit="impor" class="mt-2 flex flex-wrap gap-2 items-center">
                <input type="file" wire:model="csv" accept=".csv,text/csv" class="text-sm">
                <button class="btn btn-sm" wire:loading.attr="disabled">Impor</button>
                @error('csv')<p class="err w-full">{{ $message }}</p>@enderror
                <p class="muted w-full">Kolom (baris pertama): <code>nim, nama, angkatan, nip_pa, sks_lulus, ipk, status, email, hp</code>. Pemisah koma atau titik koma. NIM yang sudah ada akan diperbarui; akun login dibuat otomatis.</p>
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
            <h2 class="h2 !text-base col-span-full">{{ $editId ? 'Ubah mahasiswa' : 'Mahasiswa baru' }}</h2>
            <div><label class="label">NIM</label><input wire:model="nim" class="field uppercase">@error('nim')<p class="err">{{ $message }}</p>@enderror</div>
            <div class="col-span-2"><label class="label">Nama</label><input wire:model="nama" class="field">@error('nama')<p class="err">{{ $message }}</p>@enderror</div>
            <div><label class="label">Angkatan</label><input wire:model="angkatanForm" type="number" class="field">@error('angkatanForm')<p class="err">{{ $message }}</p>@enderror</div>
            <div class="col-span-2"><label class="label">Dosen PA</label>
                <select wire:model="dosen_pa_id" class="field"><option value="">-</option>@foreach ($dosen as $d)<option value="{{ $d->id }}">{{ $d->nama_lengkap }}</option>@endforeach</select></div>
            <div><label class="label">SKS lulus</label><input wire:model="sks_lulus" type="number" class="field">@error('sks_lulus')<p class="err">{{ $message }}</p>@enderror</div>
            <div><label class="label">IPK</label><input wire:model="ipk" type="number" step="0.01" class="field">@error('ipk')<p class="err">{{ $message }}</p>@enderror</div>
            <div><label class="label">Status</label><select wire:model="statusForm" class="field">@foreach (\App\Models\Mahasiswa::STATUS as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</select></div>
            <div><label class="label">Email</label><input wire:model="email" type="email" class="field">@error('email')<p class="err">{{ $message }}</p>@enderror</div>
            <div><label class="label">Nomor HP</label><input wire:model="phone" class="field"></div>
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
            <thead><tr><th>NIM</th><th>Nama</th><th>Angk.</th><th>Dosen PA</th><th class="text-right">SKS</th><th class="text-right">IPK</th><th>Status</th><th>Akun</th><th></th></tr></thead>
            <tbody>
            @forelse ($rows as $m)
                <tr wire:key="m{{ $m->id }}">
                    <td class="whitespace-nowrap font-semibold">{{ $m->nim }}</td>
                    <td>{{ $m->nama }}</td>
                    <td>{{ $m->angkatan }}</td>
                    <td>{{ $m->dosenPa?->nama_lengkap ?? '-' }}</td>
                    <td class="text-right">{{ $m->sks_lulus }}</td>
                    <td class="text-right">{{ $m->ipk ?? '-' }}</td>
                    <td><span class="chip {{ $m->status === 'aktif' ? 'chip-ok' : 'chip-neutral' }}">{{ \App\Models\Mahasiswa::STATUS[$m->status] ?? $m->status }}</span></td>
                    <td>@if ($m->user)<span class="chip {{ $m->user->is_active ? 'chip-info' : 'chip-bad' }}">{{ $m->user->is_active ? 'Ada' : 'Nonaktif' }}</span>@else<span class="muted">-</span>@endif</td>
                    <td class="text-right">@if ($bolehKelola)<button wire:click="edit({{ $m->id }})" class="btn btn-ghost btn-sm">Ubah</button>@endif</td>
                </tr>
            @empty
                <tr><td colspan="9" class="muted text-center py-4">Tidak ada data.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $rows->links() }}
</div>
