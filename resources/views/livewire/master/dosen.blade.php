<div class="flex flex-col gap-3">
    <x-sandi-baru :daftar="$sandiBaru" />

    <x-kepala>
        <div class="flex flex-wrap gap-2 w-full">
            <div class="field-cari flex-1 min-w-[180px] sm:max-w-xs"><x-ikon n="search" size="15" /><input type="search" wire:model.live.debounce.300ms="cari" placeholder="Cari nama, NIP, NIDN" class="field"></div>
            <div class="inline-flex rounded-lg ring-1 ring-inset ring-slate-200 bg-white p-0.5">
                @foreach (['' => 'Semua', 'homebase' => 'Homebase', 'luar' => 'Luar'] as $k => $v)
                    <button type="button" wire:click="$set('jenis', '{{ $k }}')" @class(['h-8 px-3 rounded-md text-[13px] font-semibold', 'bg-navy text-white shadow-sm' => $jenis === $k, 'text-slate-600 hover:text-navy' => $jenis !== $k])>{{ $v }}</button>
                @endforeach
            </div>
            @if ($bolehKelola)<button wire:click="baru" class="btn sm:ml-auto"><x-ikon n="plus" size="16" />Dosen</button>@endif
        </div>
    </x-kepala>
    <p class="muted -mt-1 flex items-center gap-1.5"><x-ikon n="info" size="14" class="text-navy-300" />Dosen homebase dibatasi {{ config('simtama.kuota_bimbingan_persen') }}% mahasiswa aktif (PU + PP). Dosen luar homebase tidak dibatasi.</p>

    @if ($bolehKelola)
        <x-impor-csv kolom="nip, nidn, nama, gelar_depan, gelar_belakang, homebase, instansi, kbk, jabatan, pendidikan, email, hp" catatan="homebase isi 1 atau 0. jabatan: AA, Lektor, LK, GB. pendidikan: S2 atau S3. Akun login (NIP, atau NIDN bila tanpa NIP) dibuat otomatis." :hasil="$hasilImpor" />
    @endif

    @if ($form)
        <x-form-panel wire:submit="simpan" :judul="$editId ? 'Ubah dosen' : 'Dosen baru'" :ikon="$editId ? 'pencil' : 'plus'">
            <div class="flex gap-1.5 mb-3">
                <label class="pilihan"><input type="radio" wire:model.live="homebase" value="1" class="text-navy focus:ring-navy-600"> Homebase Informatika</label>
                <label class="pilihan"><input type="radio" wire:model.live="homebase" value="0" class="text-navy focus:ring-navy-600"> Luar homebase</label>
            </div>
            <div class="grid gap-3 grid-cols-2 lg:grid-cols-4">
                <div><label class="label">Gelar depan</label><input wire:model="gelar_depan" class="field" placeholder="Dr."></div>
                <div class="col-span-2 order-first lg:order-none"><label class="label">Nama (tanpa gelar)</label><input wire:model="nama" class="field">@error('nama')<p class="err">{{ $message }}</p>@enderror</div>
                <div><label class="label">Gelar belakang</label><input wire:model="gelar_belakang" class="field" placeholder="M.Kom."></div>
                <div><label class="label">NIP</label><input wire:model="nip" class="field">@error('nip')<p class="err">{{ $message }}</p>@enderror</div>
                <div><label class="label">NIDN</label><input wire:model="nidn" class="field">@error('nidn')<p class="err">{{ $message }}</p>@enderror</div>
                <div class="col-span-2"><label class="label">KBK / bidang keahlian</label><input wire:model="kbk" list="daftar-kbk" class="field"><datalist id="daftar-kbk">@foreach (config('simtama.kbk') as $k)<option value="{{ $k }}">@endforeach</datalist></div>
                <div><label class="label">Jabatan akademik</label><select wire:model="jabatan" class="field"><option value="">Belum diisi</option>@foreach (config('simtama.jabatan') as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</select>@error('jabatan')<p class="err">{{ $message }}</p>@enderror</div>
                <div><label class="label">Pendidikan</label><select wire:model="pendidikan" class="field"><option value="">Belum diisi</option>@foreach (config('simtama.pendidikan') as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</select></div>
                @unless ($homebase)
                    <div class="col-span-2"><label class="label">Instansi / prodi asal</label><input wire:model="instansi" class="field">@error('instansi')<p class="err">{{ $message }}</p>@enderror</div>
                @endunless
                <div><label class="label">Email</label><input wire:model="email" type="email" class="field">@error('email')<p class="err">{{ $message }}</p>@enderror</div>
                <div><label class="label">Nomor HP</label><input wire:model="phone" class="field"></div>
            </div>
            <div class="flex flex-wrap items-center gap-2 mt-4 pt-3 border-t border-slate-100">
                <button class="btn"><x-ikon n="check" size="16" />Simpan</button>
                <button type="button" wire:click="$set('form', false)" class="btn btn-ghost">Batal</button>
                <span class="sm:ml-auto flex flex-wrap gap-1.5">
                    <label class="pilihan"><input type="checkbox" wire:model="aktif" class="cek"> Aktif</label>
                    @if (! $editId || $buatAkun)<label class="pilihan"><input type="checkbox" wire:model="buatAkun" class="cek"> Buat akun login</label>@endif
                </span>
            </div>
        </x-form-panel>
    @endif

    <div class="tbl-wrap" wire:loading.class="opacity-60" wire:target="cari,jenis">
        <table class="tbl tbl-r">
            <thead><tr><th>Dosen</th><th>NIP / NIDN</th><th>Jenis</th><th>KBK · jabatan</th><th class="text-right">Mhs PA</th><th>Akun</th><th></th></tr></thead>
            <tbody>
            @forelse ($rows as $d)
                <tr wire:key="d{{ $d->id }}" @class(['opacity-55' => ! $d->aktif])>
                    <td class="td-utama"><div class="flex items-center gap-2.5"><x-avatar :user="$d->user" :nama="$d->nama" :size="9" warna="bg-navy-50 text-navy" ubah /><div class="min-w-0"><div class="font-semibold text-slate-800">{{ $d->nama_lengkap }}</div>@unless ($d->aktif)<span class="chip chip-neutral mt-0.5">Tidak aktif</span>@endunless</div></div></td>
                    <td data-label="NIP / NIDN" class="td-lebar font-mono text-[12.5px] whitespace-nowrap">{{ $d->nip ?? '-' }}@if ($d->nidn)<div class="text-slate-400">{{ $d->nidn }}</div>@endif</td>
                    <td data-label="Jenis">@if ($d->homebase)<span class="chip chip-navy">Homebase</span>@else<span class="chip chip-neutral" title="{{ $d->instansi }}">Luar · {{ \Illuminate\Support\Str::limit($d->instansi, 18) }}</span>@endif</td>
                    <td data-label="KBK" class="td-lebar text-slate-600">{{ $d->kbk ?? '-' }}<div class="text-[11.5px] {{ $d->jabatan ? 'text-slate-400' : 'text-amber-600' }}">{{ $d->jabatan_label ?? 'Jabatan belum diisi' }}{{ $d->pendidikan ? ' · '.strtoupper($d->pendidikan) : '' }}</div></td>
                    <td data-label="Mhs PA" class="text-right tabular-nums font-semibold">{{ $d->jumlah_pa }}</td>
                    <td data-label="Akun" class="hp-sembunyi">@if ($d->user)<span class="chip {{ $d->user->is_active ? 'chip-info' : 'chip-bad' }}">{{ $d->user->is_active ? 'Ada' : 'Nonaktif' }}</span>@else<span class="text-slate-300">-</span>@endif</td>
                    <td class="td-aksi">@if ($bolehKelola)<div class="aksi"><a href="{{ route('master.dosen.jadwal', $d) }}" wire:navigate class="btn btn-ghost btn-sm"><x-ikon n="calendar" size="14" />Jadwal</a><button wire:click="edit({{ $d->id }})" class="btn btn-ghost btn-sm"><x-ikon n="pencil" size="14" />Ubah</button></div>@endif</td>
                </tr>
            @empty
                <tr><td colspan="7"><x-kosong ikon="briefcase" judul="Tidak ada dosen" pesan="Tambah satu per satu atau impor dari CSV." /></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
