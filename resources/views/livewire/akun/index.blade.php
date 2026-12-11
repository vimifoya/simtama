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
                        <button wire:click="sandiMassal" wire:confirm="Buat sandi sementara baru untuk {{ $aktivasi['tanpaEmail'] }} akun tanpa email{{ $peran ? ' (peran terpilih)' : '' }} yang belum pernah masuk, lalu cetak kartunya? Sandi lama mereka tidak berlaku lagi." class="btn btn-sm"><x-ikon n="printer" size="14" />Sandi baru & cetak kartu ({{ $aktivasi['tanpaEmail'] }})</button>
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
                <div><label class="label">NIM / NIP / username</label><input wire:model="username" class="field">@error('username')<p class="err">{{ $message }}</p>@enderror</div>
                <div><label class="label">Nomor HP</label><input wire:model="phone" class="field"></div>
                <div class="sm:col-span-2"><label class="label">Email</label><input wire:model="email" type="email" class="field">@error('email')<p class="err">{{ $message }}</p>@enderror</div>
                <div class="sm:col-span-2 flex items-end"><label class="pilihan"><input type="checkbox" wire:model="is_active" class="cek"> Akun aktif</label>@error('is_active')<p class="err ml-2">{{ $message }}</p>@enderror</div>
                <div class="sm:col-span-2 lg:col-span-4">
                    <span class="label">Peran</span>
                    <div class="flex flex-wrap gap-1.5">
                        @foreach ($this->peranTersedia() as $k => $v)
                            <label class="pilihan"><input type="checkbox" wire:model="roles" value="{{ $k }}" class="cek"> {{ $v }}</label>
                        @endforeach
                    </div>
                    @error('roles')<p class="err">{{ $message }}</p>@enderror
                </div>
            </div>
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
                            <span class="w-8 h-8 rounded-full bg-navy-50 text-navy text-[11px] font-bold flex items-center justify-center shrink-0">{{ collect(explode(' ', $u->name))->filter()->take(2)->map(fn ($k) => strtoupper($k[0]))->join('') }}</span>
                            <div class="min-w-0"><div class="font-semibold text-slate-800 truncate">{{ $u->name }}</div><div class="text-[12px] text-slate-400 truncate">{{ $u->email ?? 'tanpa email' }}</div></div>
                        </div>
                    </td>
                    <td data-label="NIM/NIP" class="td-lebar whitespace-nowrap font-mono text-[12.5px]">{{ $u->username }}</td>
                    <td data-label="Peran"><div class="flex flex-wrap gap-1 justify-start">@foreach ($u->roles as $r)<span class="chip chip-info">{{ \App\Enums\Peran::from($r->name)->label() }}</span>@endforeach</div></td>
                    <td data-label="Status">
                        <div class="flex flex-wrap gap-1 justify-start">
                            <span class="chip {{ $u->is_active ? 'chip-ok' : 'chip-bad' }}"><span class="dot"></span>{{ $u->is_active ? 'Aktif' : 'Nonaktif' }}</span>
                            @if ($u->must_change_password)<span class="chip chip-warn">Sandi awal</span>@endif
                        </div>
                    </td>
                    <td data-label="Terakhir masuk" class="hp-sembunyi whitespace-nowrap text-slate-500 text-[12.5px]">{{ $u->last_login_at?->diffForHumans() ?? 'belum pernah' }}</td>
                    <td class="td-aksi">
                        <div class="aksi">
                            <button wire:click="edit({{ $u->id }})" class="btn btn-ghost btn-sm" title="Ubah"><x-ikon n="pencil" size="14" /><span class="hidden xl:inline">Ubah</span></button>
                            <button wire:click="resetSandi({{ $u->id }})" wire:confirm="Buat kata sandi sementara baru untuk {{ $u->name }}?" class="btn btn-ghost btn-sm" title="Reset sandi"><x-ikon n="refresh" size="14" /><span class="hidden xl:inline">Reset sandi</span></button>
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
