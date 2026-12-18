<div class="flex flex-col gap-3">
    <x-sandi-baru :daftar="$sandiBaru" />

    <x-kepala>
        <div class="flex flex-wrap gap-2 w-full">
            <div class="field-cari flex-1 min-w-[180px] sm:max-w-xs"><x-ikon n="search" size="15" /><input type="search" wire:model.live.debounce.300ms="cari" placeholder="Cari NIM atau nama" class="field"></div>
            <select wire:model.live="status" class="field !w-auto">
                <option value="">Semua status</option>
                @foreach (\App\Models\Mahasiswa::STATUS as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach
            </select>
            <select wire:model.live="angkatan" class="field !w-auto">
                <option value="">Semua angkatan</option>
                @foreach ($daftarAngkatan as $a)<option value="{{ $a }}">{{ $a }}</option>@endforeach
            </select>
            @if ($bolehKelola)<button wire:click="baru" class="btn sm:ml-auto"><x-ikon n="plus" size="16" />Mahasiswa</button>@endif
        </div>
    </x-kepala>

    @if ($bolehKelola)
        <x-impor-csv kolom="nim, nama, angkatan, nip_pa, sks_lulus, ipk, status, email, hp, tgl_lahir, nik" catatan="Pemisah koma atau titik koma. NIM yang sudah ada diperbarui. tgl_lahir & nik (cukup 4 digit terakhir yang disimpan) dipakai untuk aktivasi akun lewat QR." :hasil="$hasilImpor">
            <label class="pilihan"><input type="checkbox" wire:model="akunSaatImpor" class="cek"> Buat akun sekarang (matikan bila mahasiswa mengaktifkan sendiri lewat <a href="{{ route('kelola.aktivasi') }}" class="underline">QR aktivasi</a>)</label>
        </x-impor-csv>
    @endif

    @if ($form)
        <x-form-panel wire:submit="simpan" :judul="$editId ? 'Ubah mahasiswa' : 'Mahasiswa baru'" :ikon="$editId ? 'pencil' : 'plus'">
            <div class="grid gap-3 grid-cols-2 lg:grid-cols-4">
                <div><label class="label">NIM</label><input wire:model="nim" class="field uppercase">@error('nim')<p class="err">{{ $message }}</p>@enderror</div>
                <div class="col-span-2 lg:col-span-2 order-first lg:order-none"><label class="label">Nama</label><input wire:model="nama" class="field">@error('nama')<p class="err">{{ $message }}</p>@enderror</div>
                <div><label class="label">Angkatan</label><input wire:model="angkatanForm" type="number" class="field">@error('angkatanForm')<p class="err">{{ $message }}</p>@enderror</div>
                <div class="col-span-2"><label class="label">Dosen PA</label>
                    <select wire:model="dosen_pa_id" class="field"><option value="">Belum ditetapkan</option>@foreach ($dosen as $d)<option value="{{ $d->id }}">{{ $d->nama_lengkap }}</option>@endforeach</select></div>
                <div><label class="label">SKS lulus</label><input wire:model="sks_lulus" type="number" class="field">@error('sks_lulus')<p class="err">{{ $message }}</p>@enderror</div>
                <div><label class="label">IPK</label><input wire:model="ipk" type="number" step="0.01" class="field">@error('ipk')<p class="err">{{ $message }}</p>@enderror</div>
                <div><label class="label">Status</label><select wire:model="statusForm" class="field">@foreach (\App\Models\Mahasiswa::STATUS as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</select></div>
                <div><label class="label">Nomor HP</label><input wire:model="phone" class="field"></div>
                <div class="col-span-2"><label class="label">Email</label><input wire:model="email" type="email" class="field">@error('email')<p class="err">{{ $message }}</p>@enderror</div>
                <div><label class="label">Tanggal lahir</label><input wire:model="tgl_lahir" type="date" class="field">@error('tgl_lahir')<p class="err">{{ $message }}</p>@enderror</div>
                <div><label class="label">4 digit akhir NIK</label><input wire:model="nik4" inputmode="numeric" maxlength="4" class="field font-mono">@error('nik4')<p class="err">{{ $message }}</p>@enderror</div>
            </div>
            <div class="flex flex-wrap items-center gap-2 mt-4 pt-3 border-t border-slate-100">
                <button class="btn"><x-ikon n="check" size="16" />Simpan</button>
                <button type="button" wire:click="$set('form', false)" class="btn btn-ghost">Batal</button>
                @if (! $editId || $buatAkun)
                    <label class="pilihan sm:ml-auto"><input type="checkbox" wire:model="buatAkun" class="cek"> Buat akun login</label>
                @endif
            </div>
        </x-form-panel>
    @endif

    <div class="tbl-wrap" wire:loading.class="opacity-60" wire:target="cari,status,angkatan">
        <table class="tbl tbl-r">
            <thead><tr><th>Mahasiswa</th><th>Angk.</th><th>Dosen PA</th><th class="text-right">SKS</th><th class="text-right">IPK</th><th>Status</th><th>Akun</th><th></th></tr></thead>
            <tbody>
            @forelse ($rows as $m)
                <tr wire:key="m{{ $m->id }}">
                    <td class="td-utama"><div class="flex items-center gap-2.5"><x-avatar :user="$m->user" :nama="$m->nama" :size="9" warna="bg-navy-50 text-navy" ubah /><div class="min-w-0"><div class="font-semibold text-slate-800">{{ $m->nama }}</div><div class="font-mono text-[12px] text-slate-400">{{ $m->nim }}</div></div></div></td>
                    <td data-label="Angkatan" class="tabular-nums">{{ $m->angkatan }}</td>
                    <td data-label="Dosen PA" class="td-lebar text-slate-600">{{ $m->dosenPa?->nama_lengkap ?? '-' }}</td>
                    <td data-label="SKS" class="text-right tabular-nums">{{ $m->sks_lulus }}</td>
                    <td data-label="IPK" class="text-right tabular-nums font-semibold">{{ $m->ipk ?? '-' }}</td>
                    <td data-label="Status"><span class="chip {{ $m->status === 'aktif' ? 'chip-ok' : 'chip-neutral' }}"><span class="dot"></span>{{ \App\Models\Mahasiswa::STATUS[$m->status] ?? $m->status }}</span></td>
                    <td data-label="Akun" class="hp-sembunyi">@if ($m->user)<span class="chip {{ $m->user->is_active ? 'chip-info' : 'chip-bad' }}">{{ $m->user->is_active ? 'Ada' : 'Nonaktif' }}</span>@else<span class="text-slate-300">-</span>@endif</td>
                    <td class="td-aksi">@if ($bolehKelola)<div class="aksi"><button wire:click="edit({{ $m->id }})" class="btn btn-ghost btn-sm"><x-ikon n="pencil" size="14" />Ubah</button></div>@endif</td>
                </tr>
            @empty
                <tr><td colspan="8"><x-kosong ikon="graduation" judul="Tidak ada mahasiswa" pesan="Tambah satu per satu atau impor dari CSV." /></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $rows->links() }}
</div>
