<div class="flex flex-col gap-3">
    @if ($sandiBaru)
        <x-sandi-baru :daftar="[[$sandiUntuk, $sandiBaru]]" />
    @endif

    <x-kepala sub="Akun mahasiswa dan dosen juga dibuat otomatis saat mengisi atau mengimpor data master.">
        <div class="flex flex-wrap gap-2 w-full sm:w-auto">
            <div class="field-cari basis-full sm:basis-auto sm:w-64"><x-ikon n="search" size="15" /><input type="search" wire:model.live.debounce.300ms="cari" placeholder="Cari nama, NIM/NIP, email" class="field"></div>
            <select wire:model.live="peran" class="field !w-auto">
                <option value="">Semua peran</option>
                @foreach (\App\Enums\Peran::options() as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach
            </select>
            @if ($jumlahBelumTerdata || $belumTerdata)
                <button wire:click="$toggle('belumTerdata')" @class(['btn btn-sm self-center', 'btn-gold' => $belumTerdata, 'btn-soft' => ! $belumTerdata])><x-ikon n="alert" size="14" />Belum terdata ({{ $jumlahBelumTerdata }})</button>
            @endif
            <button wire:click="baru" class="btn"><x-ikon n="plus" size="16" />Akun baru</button>
        </div>
    </x-kepala>

    @if ($aktivasi['belum'] || $aktivasi['kartu'] || $aktivasi['antre'])
        <section class="card !py-3">
            <div class="flex flex-wrap items-center gap-x-4 gap-y-2">
                <span class="card-ikon"><x-ikon n="user-check" size="16" /></span>
                <div class="min-w-0 flex-1 text-[13px]">
                    <div class="font-bold text-navy">{{ $aktivasi['belum'] }} akun belum pernah masuk</div>
                    <div class="muted">Bagikan sekaligus: cetak kartu akun untuk yang tanpa email, undangan email (dikirim bertahap maks {{ pengaturan('email.undangan_per_jam') }}/jam) untuk yang punya email.
                        @if ($aktivasi['antre'])<span class="chip chip-info ml-1">{{ $aktivasi['antre'] }} undangan dalam antrean</span>@endif</div>
                </div>
                <div class="flex flex-wrap gap-2">
                    @if ($aktivasi['kartu'])<a href="{{ route('akun.kartu') }}" class="btn btn-gold btn-sm"><x-ikon n="printer" size="14" />Kartu akun ({{ $aktivasi['kartu'] }})</a>@endif
                    @if ($aktivasi['tanpaEmail'])
                        <button wire:click="sandiMassal" wire:confirm="Reset sandi {{ $aktivasi['tanpaEmail'] }} akun tanpa email{{ $peran ? ' (peran terpilih)' : '' }} yang belum pernah masuk ke tanggal lahir (ddmmyyyy), lalu cetak kartunya? Sandi lama mereka tidak berlaku lagi." class="btn btn-sm"><x-ikon n="printer" size="14" />Sandi baru & cetak kartu ({{ $aktivasi['tanpaEmail'] }})</button>
                    @endif
                    @if ($aktivasi['email'])
                        <button wire:click="undangMassal" class="btn btn-soft btn-sm"><x-ikon n="mail" size="14" />Undang via email ({{ $aktivasi['email'] }})</button>
                    @endif
                </div>
            </div>
        </section>
    @endif

    @if ($form)
        <x-form-panel wire:submit="simpan" :judul="$editId ? 'Ubah akun' : 'Akun baru'" :ikon="$editId ? 'pencil' : 'plus'">
            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                <div class="sm:col-span-2"><label class="label">Nama lengkap</label><input wire:model="name" class="field">@error('name')<p class="err">{{ $message }}</p>@enderror</div>
                <div><label class="label">{{ in_array('mahasiswa', $roles, true) ? 'NPM' : 'NIM / NIP / username' }}</label><input wire:model.blur="username" class="field">@error('username')<p class="err">{{ $message }}</p>@enderror</div>
                <div><label class="label">Nomor HP</label><input wire:model="phone" class="field"></div>
                <div class="sm:col-span-2"><label class="label">Email</label><input wire:model="email" type="email" class="field">@error('email')<p class="err">{{ $message }}</p>@enderror</div>
                <div class="sm:col-span-2 flex items-end"><label class="pilihan"><input type="checkbox" wire:model="is_active" class="cek"> Akun aktif</label>@error('is_active')<p class="err ml-2">{{ $message }}</p>@enderror</div>
                <div class="sm:col-span-2 lg:col-span-4">
                    <span class="label">Peran</span>
                    <div class="flex flex-wrap gap-1.5">
                        @foreach ($this->peranTersedia() as $k => $v)
                            <label class="pilihan"><input type="checkbox" wire:model.live="roles" value="{{ $k }}" class="cek"> {{ $v }}</label>
                        @endforeach
                    </div>
                    @error('roles')<p class="err">{{ $message }}</p>@enderror
                </div>
            </div>
            @php
                $isiMhs = in_array('mahasiswa', $roles, true);
                $isiDsn = in_array('dosen', $roles, true);
            @endphp
            @if ($isiMhs || $isiDsn)
                <div id="data-master" class="mt-4 pt-3 border-t border-slate-100 flex flex-col gap-4">
                    @if ($isiMhs)
                        <div>
                            <div class="text-[13px] font-bold text-navy mb-2 flex items-center gap-1.5"><x-ikon n="graduation" size="15" />Data mahasiswa</div>
                            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                                <div><label class="label">Angkatan</label><input wire:model="mAngkatan" type="number" min="2000" max="2100" class="field">@error('mAngkatan')<p class="err">{{ $message }}</p>@enderror</div>
                                <div class="sm:col-span-2"><label class="label">Dosen PA</label>
                                    <select wire:model="mPa" class="field"><option value="">Belum ditentukan</option>@foreach ($this->dosenPa() as $d)<option value="{{ $d->id }}">{{ $d->nama_lengkap }}</option>@endforeach</select>
                                    @error('mPa')<p class="err">{{ $message }}</p>@enderror</div>
                                <div><label class="label">Tanggal lahir</label><input wire:model="mLahir" type="date" class="field">@error('mLahir')<p class="err">{{ $message }}</p>@enderror</div>
                            </div>
                        </div>
                    @endif
                    @if ($isiDsn)
                        <div>
                            <div class="text-[13px] font-bold text-navy mb-2 flex items-center gap-1.5"><x-ikon n="briefcase" size="15" />Data dosen</div>
                            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                                <div><label class="label">NIP</label><input wire:model="dNip" class="field">@error('dNip')<p class="err">{{ $message }}</p>@enderror</div>
                                <div><label class="label">NIDN</label><input wire:model="dNidn" class="field">@error('dNidn')<p class="err">{{ $message }}</p>@enderror</div>
                                <div><label class="label">Gelar depan</label><input wire:model="dGelarDepan" class="field" placeholder="Dr."></div>
                                <div><label class="label">Gelar belakang</label><input wire:model="dGelarBelakang" class="field" placeholder="S.Kom., M.Kom."></div>
                                <div><label class="label">Jabatan akademik</label>
                                    <select wire:model="dJabatan" class="field"><option value="">Belum ada</option>@foreach (config('simtama.jabatan') as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</select></div>
                                <div><label class="label">Pendidikan</label>
                                    <select wire:model="dPendidikan" class="field"><option value="">–</option>@foreach (config('simtama.pendidikan') as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</select></div>
                                <div class="flex items-end"><label class="pilihan"><input type="checkbox" wire:model.live="dHomebase" class="cek"> Dosen homebase</label></div>
                                @unless ($dHomebase)
                                    <div><label class="label">Instansi</label><input wire:model="dInstansi" class="field">@error('dInstansi')<p class="err">{{ $message }}</p>@enderror</div>
                                @endunless
                            </div>
                        </div>
                    @endif
                </div>
            @endif
            <div class="flex flex-wrap items-center gap-2 mt-4 pt-3 border-t border-slate-100">
                <button class="btn"><x-ikon n="check" size="16" />Simpan</button>
                <button type="button" wire:click="$set('form', false)" class="btn btn-ghost">Batal</button>
                @unless ($editId)<span class="muted">Kata sandi sementara dibuat otomatis.</span>@endunless
            </div>
        </x-form-panel>
    @endif

    <div class="tbl-wrap" wire:loading.class="opacity-60" wire:target="cari,peran">
        <table class="tbl tbl-r">
            <thead><tr><th>Pengguna</th><th>NIM/NIP</th><th>Peran</th><th>Status</th><th>Terakhir masuk</th><th></th></tr></thead>
            <tbody>
            @forelse ($users as $u)
                <tr wire:key="u{{ $u->id }}">
                    <td class="td-utama">
                        <div class="flex items-center gap-2.5">
                            <x-avatar :user="$u" :size="9" warna="bg-navy-50 text-navy" ubah />
                            <div class="min-w-0"><div class="font-semibold text-slate-800 truncate">{{ $u->name }}</div><div class="text-[12px] text-slate-400 truncate">{{ $u->email ?? 'tanpa email' }}</div></div>
                        </div>
                    </td>
                    <td data-label="NIM/NIP" class="td-lebar whitespace-nowrap font-mono text-[12.5px]">{{ $u->username }}</td>
                    <td data-label="Peran"><div class="flex flex-wrap gap-1 justify-start">@foreach ($u->roles as $r)<span class="chip chip-info">{{ \App\Enums\Peran::from($r->name)->label() }}</span>@endforeach</div></td>
                    <td data-label="Status">
                        <div class="flex flex-wrap gap-1 justify-start">
                            <span class="chip {{ $u->is_active ? 'chip-ok' : 'chip-bad' }}"><span class="dot"></span>{{ $u->is_active ? 'Aktif' : 'Nonaktif' }}</span>
                            @if ($u->must_change_password)<span class="chip chip-warn">Sandi awal</span>@endif
                            @if (($u->roles->contains('name', 'mahasiswa') && ! $u->mahasiswa_exists) || ($u->roles->contains('name', 'dosen') && ! $u->dosen_exists))
                                <span class="chip chip-bad">Belum terdata</span>
                            @endif
                        </div>
                    </td>
                    <td data-label="Terakhir masuk" class="hp-sembunyi whitespace-nowrap text-slate-500 text-[12.5px]">{{ $u->last_login_at?->diffForHumans() ?? 'belum pernah' }}</td>
                    <td class="td-aksi">
                        <div class="aksi">
                            @if (($u->roles->contains('name', 'mahasiswa') && ! $u->mahasiswa_exists) || ($u->roles->contains('name', 'dosen') && ! $u->dosen_exists))
                                <button wire:click="lengkapi({{ $u->id }})" class="btn btn-gold btn-sm" title="Lengkapi data"><x-ikon n="user-check" size="14" /><span>Lengkapi</span></button>
                            @endif
                            <button wire:click="edit({{ $u->id }})" class="btn btn-ghost btn-sm" title="Ubah"><x-ikon n="pencil" size="14" /><span class="hidden xl:inline">Ubah</span></button>
                            <button wire:click="resetSandi({{ $u->id }})" wire:confirm="Reset sandi {{ $u->name }} ke tanggal lahir (ddmmyyyy)?" class="btn btn-ghost btn-sm" title="Reset sandi"><x-ikon n="refresh" size="14" /><span class="hidden xl:inline">Reset sandi</span></button>
                            @if (auth()->user()->hasRole('admin') && ! session('penyamar_id') && $u->id !== auth()->id() && $u->is_active && ! $u->hasRole('admin'))
                                <form method="POST" action="{{ route('masuk-sebagai', $u) }}" class="inline">@csrf
                                    <button class="btn btn-soft btn-sm" title="Masuk sebagai {{ $u->name }}"><x-ikon n="log-in" size="14" /><span class="hidden xl:inline">Masuk sebagai</span></button>
                                </form>
                            @endif
                            @if ($u->id !== auth()->id())
                                <button wire:click="toggleAktif({{ $u->id }})" class="btn btn-sm {{ $u->is_active ? 'btn-danger' : 'btn-soft' }}" title="{{ $u->is_active ? 'Nonaktifkan' : 'Aktifkan' }}"><x-ikon n="power" size="14" /><span class="hidden xl:inline">{{ $u->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</span></button>
                            @endif
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6"><x-kosong ikon="key" judul="Tidak ada akun" pesan="Coba ubah kata kunci atau filter peran." /></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $users->links() }}
</div>
