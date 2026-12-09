<div class="flex flex-col gap-3">
    @if ($sandiBaru)
        <div class="card border-amber-300 bg-amber-50 text-sm" role="alert">
            Kata sandi sementara untuk <strong>{{ $sandiUntuk }}</strong>: <code class="font-mono text-base font-bold bg-white px-2 py-0.5 rounded">{{ $sandiBaru }}</code>
            <span class="block muted mt-1">Hanya tampil sekali. Pengguna wajib menggantinya saat pertama masuk.</span>
        </div>
    @endif

    <div class="flex flex-wrap gap-2 items-center">
        <input type="search" wire:model.live.debounce.300ms="cari" placeholder="Cari nama, NIM/NIP, email" class="field !w-64">
        <select wire:model.live="peran" class="field !w-auto">
            <option value="">Semua peran</option>
            @foreach (\App\Enums\Peran::options() as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach
        </select>
        <button wire:click="baru" class="btn ml-auto">+ Akun baru</button>
    </div>
    <p class="muted -mt-1">Akun mahasiswa dan dosen juga dibuat otomatis saat mengisi atau mengimpor data master.</p>

    @if ($form)
        <form wire:submit="simpan" class="card grid gap-3 md:grid-cols-3">
            <h2 class="h2 !text-base md:col-span-3">{{ $editId ? 'Ubah akun' : 'Akun baru' }}</h2>
            <div><label class="label">Nama lengkap</label><input wire:model="name" class="field">@error('name')<p class="err">{{ $message }}</p>@enderror</div>
            <div><label class="label">NIM / NIP / username</label><input wire:model="username" class="field">@error('username')<p class="err">{{ $message }}</p>@enderror</div>
            <div><label class="label">Email</label><input wire:model="email" type="email" class="field">@error('email')<p class="err">{{ $message }}</p>@enderror</div>
            <div><label class="label">Nomor HP</label><input wire:model="phone" class="field"></div>
            <div class="md:col-span-2">
                <span class="label">Peran</span>
                <div class="flex flex-wrap gap-x-4 gap-y-1">
                    @foreach ($this->peranTersedia() as $k => $v)
                        <label class="inline-flex items-center gap-1.5 text-sm"><input type="checkbox" wire:model="roles" value="{{ $k }}" class="rounded border-gray-300 text-navy"> {{ $v }}</label>
                    @endforeach
                </div>
                @error('roles')<p class="err">{{ $message }}</p>@enderror
            </div>
            <label class="inline-flex items-center gap-1.5 text-sm"><input type="checkbox" wire:model="is_active" class="rounded border-gray-300 text-navy"> Akun aktif</label>
            @error('is_active')<p class="err">{{ $message }}</p>@enderror
            <div class="md:col-span-3 flex gap-2">
                <button class="btn">Simpan</button>
                <button type="button" wire:click="$set('form', false)" class="btn btn-ghost">Batal</button>
                @unless ($editId)<span class="muted self-center">Kata sandi sementara dibuat otomatis.</span>@endunless
            </div>
        </form>
    @endif

    <div class="card !p-0 overflow-x-auto">
        <table class="tbl">
            <thead><tr><th>Nama</th><th>NIM/NIP</th><th>Peran</th><th>Status</th><th>Terakhir masuk</th><th></th></tr></thead>
            <tbody>
            @forelse ($users as $u)
                <tr wire:key="u{{ $u->id }}">
                    <td><div class="font-semibold">{{ $u->name }}</div><div class="muted !text-xs">{{ $u->email }}</div></td>
                    <td class="whitespace-nowrap">{{ $u->username }}</td>
                    <td>@foreach ($u->roles as $r)<span class="chip chip-info mr-1">{{ \App\Enums\Peran::from($r->name)->label() }}</span>@endforeach</td>
                    <td>
                        <span class="chip {{ $u->is_active ? 'chip-ok' : 'chip-bad' }}">{{ $u->is_active ? 'Aktif' : 'Nonaktif' }}</span>
                        @if ($u->must_change_password)<span class="chip chip-warn">Sandi awal</span>@endif
                    </td>
                    <td class="whitespace-nowrap muted">{{ $u->last_login_at?->translatedFormat('j M Y H:i') ?? '-' }}</td>
                    <td class="whitespace-nowrap text-right">
                        <button wire:click="edit({{ $u->id }})" class="btn btn-ghost btn-sm">Ubah</button>
                        <button wire:click="resetSandi({{ $u->id }})" wire:confirm="Buat kata sandi sementara baru untuk {{ $u->name }}?" class="btn btn-ghost btn-sm">Reset sandi</button>
                        @if ($u->id !== auth()->id())
                            <button wire:click="toggleAktif({{ $u->id }})" class="btn btn-sm {{ $u->is_active ? 'btn-danger' : 'btn-ghost' }}">{{ $u->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="muted text-center py-4">Tidak ada akun.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $users->links() }}
</div>
