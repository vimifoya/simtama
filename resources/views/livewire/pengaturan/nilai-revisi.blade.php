<div class="grid gap-3 xl:grid-cols-2 items-start">
    <form wire:submit="simpanRevisi" class="card flex flex-col gap-3">
        <h2 class="h2 !text-base">Batas waktu revisi</h2>
        <p class="muted -mt-2">Dihitung sejak hasil seminar/sidang diumumkan. Hasil "Ulang" tidak memakai batas revisi; mahasiswa mendaftar ulang.</p>
        <div class="grid gap-3 sm:grid-cols-3">
            <div><label class="label">Revisi Minor (hari)</label><input wire:model="minorHari" type="number" class="field">@error('minorHari')<p class="err">{{ $message }}</p>@enderror</div>
            <div><label class="label">Revisi Mayor (hari)</label><input wire:model="majorHari" type="number" class="field">@error('majorHari')<p class="err">{{ $message }}</p>@enderror</div>
            <div><label class="label">Satuan hari</label>
                <select wire:model="satuan" class="field"><option value="kalender">Hari kalender</option><option value="kerja_dosen">Hari kerja dosen</option></select></div>
        </div>
        <div><button class="btn">Simpan</button></div>
    </form>

    <section class="card flex flex-col gap-2">
        <h2 class="h2 !text-base">Konversi nilai angka ke huruf</h2>
        <p class="muted -mt-1">Nilai ≥ batas bawah mendapat huruf tersebut. Dipakai untuk nilai seminar, sidang, dan nilai akhir skripsi.</p>
        <form wire:submit="simpanSkala">
            <table class="tbl">
                <thead><tr><th>Huruf</th><th>Batas bawah</th><th>Bobot</th><th>Lulus</th><th></th></tr></thead>
                <tbody>
                @foreach ($skala as $i => $s)
                    <tr wire:key="s{{ $i }}">
                        <td><input wire:model="skala.{{ $i }}.huruf" class="field !w-16 uppercase">@error("skala.$i.huruf")<p class="err">{{ $message }}</p>@enderror</td>
                        <td><input wire:model="skala.{{ $i }}.nilai_min" type="number" step="0.01" class="field !w-24">@error("skala.$i.nilai_min")<p class="err">{{ $message }}</p>@enderror</td>
                        <td><input wire:model="skala.{{ $i }}.bobot" type="number" step="0.01" class="field !w-20">@error("skala.$i.bobot")<p class="err">{{ $message }}</p>@enderror</td>
                        <td><input type="checkbox" wire:model="skala.{{ $i }}.lulus" class="rounded border-gray-300 text-navy"></td>
                        <td class="text-right"><button type="button" wire:click="hapusBaris({{ $i }})" class="btn btn-danger btn-sm">Hapus</button></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
            @error('skala')<p class="err">{{ $message }}</p>@enderror
            <div class="flex gap-2 mt-2">
                <button type="button" wire:click="tambahBaris" class="btn btn-ghost btn-sm">+ Baris</button>
                <button class="btn btn-sm">Simpan skala</button>
            </div>
        </form>
        <div class="flex items-center gap-2 mt-1 text-sm">
            <label for="uji" class="label !mb-0">Uji konversi:</label>
            <input id="uji" wire:model.live.debounce.300ms="uji" type="number" step="0.01" class="field !w-24" placeholder="78.5">
            @if ($hasilUji)<span>= <strong>{{ $hasilUji->huruf }}</strong> (bobot {{ number_format($hasilUji->bobot, 2) }}, {{ $hasilUji->lulus ? 'lulus' : 'tidak lulus' }})</span>@endif
        </div>
    </section>
</div>
