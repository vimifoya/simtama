<div class="grid gap-3 xl:grid-cols-2 items-start">
    <form wire:submit="simpan" class="card flex flex-col gap-3">
        <h2 class="h2 !text-base">Identitas prodi</h2>
        <div class="grid gap-3 sm:grid-cols-3">
            <div><label class="label">Program studi</label><input wire:model="prodiNama" class="field">@error('prodiNama')<p class="err">{{ $message }}</p>@enderror</div>
            <div><label class="label">Fakultas</label><input wire:model="prodiFakultas" class="field"></div>
            <div><label class="label">Universitas</label><input wire:model="prodiUniversitas" class="field"></div>
            <div><label class="label">Email prodi</label><input wire:model="prodiEmail" class="field">@error('prodiEmail')<p class="err">{{ $message }}</p>@enderror</div>
            <div><label class="label">Telepon / WA prodi</label><input wire:model="prodiTelepon" class="field"></div>
        </div>

        <h2 class="h2 !text-base mt-1">Hari kerja</h2>
        <p class="muted -mt-2">Dua kalender terpisah. Hari libur di samping berlaku untuk keduanya.</p>
        <div class="grid gap-3 sm:grid-cols-2">
            <fieldset>
                <legend class="label">Staf (periode pendaftaran, verifikasi berkas)</legend>
                <div class="flex flex-wrap gap-x-3 gap-y-1">
                    @foreach ($namaHari as $n => $h)<label class="inline-flex items-center gap-1 text-sm"><input type="checkbox" wire:model.live="hariStaf" value="{{ $n }}" class="rounded border-gray-300 text-navy"> {{ $h }}</label>@endforeach
                </div>
                @error('hariStaf')<p class="err">{{ $message }}</p>@enderror
            </fieldset>
            <fieldset>
                <legend class="label">Dosen (slot, jadwal ujian, H-3 naskah, pengingat)</legend>
                <div class="flex flex-wrap gap-x-3 gap-y-1">
                    @foreach ($namaHari as $n => $h)<label class="inline-flex items-center gap-1 text-sm"><input type="checkbox" wire:model.live="hariDosen" value="{{ $n }}" class="rounded border-gray-300 text-navy"> {{ $h }}</label>@endforeach
                </div>
                @error('hariDosen')<p class="err">{{ $message }}</p>@enderror
            </fieldset>
        </div>

        <h2 class="h2 !text-base mt-1">Periode pendaftaran</h2>
        <div class="grid gap-3 sm:grid-cols-2">
            <div><label class="label">Sempro, Semhas, Sidang: hari kerja staf pertama tiap bulan</label><input wire:model="hariAwalBulan" type="number" min="1" max="15" class="field !w-24">@error('hariAwalBulan')<p class="err">{{ $message }}</p>@enderror</div>
            <div><label class="label">Kompre: hari kerja staf terakhir tiap bulan</label><input wire:model="hariAkhirBulan" type="number" min="1" max="15" class="field !w-24">@error('hariAkhirBulan')<p class="err">{{ $message }}</p>@enderror</div>
        </div>
        <div><button class="btn">Simpan pengaturan</button></div>

        <div>
            <h3 class="font-bold text-sm text-navy mb-1">Pratinjau periode (berdasarkan pengaturan tersimpan)</h3>
            <table class="tbl">
                <thead><tr><th>Bulan</th><th>Sempro/Semhas/Sidang</th><th>Kompre</th></tr></thead>
                <tbody>
                @foreach ($pratinjau as $b)
                    <tr>
                        <td>{{ $b['bulan']->translatedFormat('F Y') }}</td>
                        <td>{{ $b['ujian'] ? $b['ujian']['mulai']->translatedFormat('j M').' – '.$b['ujian']['selesai']->translatedFormat('j M') : '-' }}</td>
                        <td>{{ $b['kompre'] ? $b['kompre']['mulai']->translatedFormat('j M').' – '.$b['kompre']['selesai']->translatedFormat('j M') : '-' }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </form>

    <section class="card flex flex-col gap-2">
        <h2 class="h2 !text-base">Hari libur & cuti bersama</h2>
        <form wire:submit="tambahLibur" class="grid gap-2 grid-cols-2 sm:grid-cols-[auto_auto_1fr_auto] items-end">
            <div><label class="label">Tanggal</label><input wire:model="liburTanggal" type="date" class="field">@error('liburTanggal')<p class="err">{{ $message }}</p>@enderror</div>
            <div><label class="label">Sampai (opsional)</label><input wire:model="liburSampai" type="date" class="field">@error('liburSampai')<p class="err">{{ $message }}</p>@enderror</div>
            <div class="col-span-2 sm:col-span-1"><label class="label">Keterangan</label><input wire:model="liburKet" class="field" placeholder="mis. Cuti bersama Natal">@error('liburKet')<p class="err">{{ $message }}</p>@enderror</div>
            <button class="btn">Tambah</button>
        </form>
        <table class="tbl">
            <thead><tr><th>Tanggal</th><th>Keterangan</th><th></th></tr></thead>
            <tbody>
            @forelse ($libur as $l)
                <tr wire:key="l{{ $l->id }}" @class(['opacity-50' => $l->tanggal->isPast() && ! $l->tanggal->isToday()])>
                    <td class="whitespace-nowrap">{{ $l->tanggal->translatedFormat('D, j M Y') }}</td>
                    <td>{{ $l->keterangan }}</td>
                    <td class="text-right"><button wire:click="hapusLibur({{ $l->id }})" class="btn btn-danger btn-sm">Hapus</button></td>
                </tr>
            @empty
                <tr><td colspan="3" class="muted text-center py-3">Belum ada hari libur.</td></tr>
            @endforelse
            </tbody>
        </table>
    </section>
</div>
