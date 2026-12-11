<div class="grid gap-4 xl:grid-cols-2 items-start">
    <form wire:submit="simpanSyarat" class="card xl:col-span-2">
        <div class="card-head">
            <span class="card-ikon"><x-ikon n="clipboard" size="16" /></span>
            <div><div class="card-title">Syarat Kompre, judul & bimbingan</div><div class="card-sub">Panduan Skripsi 2026: 120 SKS, IPK 2,75, lulus bila nilai akhir ≥ 70 (50% Klaster 1 + 50% Klaster 2)</div></div>
        </div>
        <div class="grid gap-3 grid-cols-2 sm:grid-cols-4 lg:grid-cols-7">
            @foreach ([['kompreSks', 'SKS minimum', '1'], ['kompreIpk', 'IPK minimum', '0.01'], ['kompreLulus', 'Nilai lulus Kompre', '0.01'], ['minLog', 'Log bimbingan/fase', '1'], ['batasPa', 'Batas sah PA (hari kerja)', '1'], ['miripAmbang', 'Judul mirip mulai (%)', '1'], ['miripMerah', 'Sangat mirip mulai (%)', '1']] as [$prop, $label, $step])
                <div><label class="label">{{ $label }}</label><input wire:model="{{ $prop }}" type="number" step="{{ $step }}" class="field !h-10 text-lg font-bold text-navy text-center">@error($prop)<p class="err">{{ $message }}</p>@enderror</div>
            @endforeach
        </div>
        <div class="flex flex-wrap items-center gap-2 mt-3 pt-3 border-t border-slate-100">
            <label class="pilihan"><input type="checkbox" wire:model="wajibKompre" class="cek">Pengajuan judul wajib sudah lulus Kompre</label>
            <label class="pilihan !h-auto py-1.5 flex-wrap"><span>Mahasiswa transisi: skripsi dimulai sebelum</span><input wire:model="transisiSebelum" type="date" class="field !h-8 !w-auto"><span class="text-[11.5px] text-slate-500 basis-full">Kompre cukup lulus sebelum daftar Sidang. Kosongkan bila tidak ada.</span></label>
            @error('transisiSebelum')<p class="err basis-full">{{ $message }}</p>@enderror
            <button class="btn ml-auto"><x-ikon n="check" size="16" />Simpan</button>
        </div>
    </form>
    <form wire:submit="simpanRevisi" class="card">
        <div class="card-head">
            <span class="card-ikon"><x-ikon n="clock" size="16" /></span>
            <div><div class="card-title">Batas waktu revisi</div><div class="card-sub">Sejak hasil diumumkan. Hasil Ulang tidak memakai batas; mahasiswa mendaftar ulang.</div></div>
        </div>
        <div class="grid gap-3 sm:grid-cols-2">
            @foreach ([['minorHari', 'Revisi Minor', 'chip-ok'], ['majorHari', 'Revisi Mayor', 'chip-warn']] as [$prop, $judul, $chip])
                <div class="rounded-xl ring-1 ring-inset ring-slate-200 p-3">
                    <span class="chip {{ $chip }}">{{ $judul }}</span>
                    <div class="flex items-baseline gap-2 mt-2">
                        <input wire:model="{{ $prop }}" type="number" class="field !w-20 !h-10 text-lg font-bold text-navy text-center">
                        <span class="muted">hari</span>
                    </div>
                    @error($prop)<p class="err">{{ $message }}</p>@enderror
                </div>
            @endforeach
        </div>
        <div class="mt-3">
            <span class="label">Satuan hari</span>
            <div class="flex flex-wrap gap-1.5">
                <label class="pilihan"><input type="radio" wire:model="satuan" value="kalender" class="text-navy focus:ring-navy-600"> Hari kalender</label>
                <label class="pilihan"><input type="radio" wire:model="satuan" value="kerja_dosen" class="text-navy focus:ring-navy-600"> Hari kerja dosen</label>
            </div>
        </div>
        <div class="mt-3">
            <label class="label">Pengingat tenggat (hari sebelum batas)</label>
            <input wire:model="pengingat" type="text" inputmode="numeric" class="field !w-40" placeholder="14, 3">
            <p class="text-[11.5px] text-slate-500 mt-1">Batas revisi dan batas Semhas/Sidang. Dikirim ke mahasiswa, PU, dan PP. Kosongkan untuk mematikan.</p>
            @error('pengingat')<p class="err">{{ $message }}</p>@enderror
        </div>
        <div class="flex justify-end mt-4 pt-3 border-t border-slate-100"><button class="btn"><x-ikon n="check" size="16" />Simpan</button></div>
    </form>

    <section class="card">
        <div class="card-head">
            <span class="card-ikon"><x-ikon n="award" size="16" /></span>
            <div><div class="card-title">Konversi nilai angka ke huruf</div><div class="card-sub">Nilai ≥ batas bawah mendapat huruf tersebut</div></div>
        </div>
        <form wire:submit="simpanSkala">
            <div class="rounded-lg ring-1 ring-inset ring-slate-100 overflow-hidden">
                <table class="tbl">
                    <thead><tr><th>Huruf</th><th>Batas bawah</th><th>Bobot</th><th class="text-center">Lulus</th><th></th></tr></thead>
                    <tbody>
                    @foreach ($skala as $i => $s)
                        <tr wire:key="s{{ $i }}">
                            <td><input wire:model="skala.{{ $i }}.huruf" class="field !w-14 !h-8 uppercase font-bold text-navy text-center">@error("skala.$i.huruf")<p class="err">{{ $message }}</p>@enderror</td>
                            <td><input wire:model="skala.{{ $i }}.nilai_min" type="number" step="0.01" class="field !w-20 !h-8 tabular-nums">@error("skala.$i.nilai_min")<p class="err">{{ $message }}</p>@enderror</td>
                            <td><input wire:model="skala.{{ $i }}.bobot" type="number" step="0.01" class="field !w-16 !h-8 tabular-nums">@error("skala.$i.bobot")<p class="err">{{ $message }}</p>@enderror</td>
                            <td class="text-center"><input type="checkbox" wire:model="skala.{{ $i }}.lulus" class="cek"></td>
                            <td class="text-right"><button type="button" wire:click="hapusBaris({{ $i }})" class="btn btn-ghost btn-sm btn-icon hover:!text-rose-600" title="Hapus baris"><x-ikon n="trash" size="14" /></button></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            @error('skala')<p class="err">{{ $message }}</p>@enderror
            <div class="flex flex-wrap gap-2 mt-3">
                <button type="button" wire:click="tambahBaris" class="btn btn-ghost btn-sm"><x-ikon n="plus" size="14" />Baris</button>
                <button class="btn btn-sm ml-auto"><x-ikon n="check" size="14" />Simpan skala</button>
            </div>
        </form>
        <div class="mt-4 rounded-xl bg-navy-50/60 ring-1 ring-inset ring-navy-100/60 p-3 flex flex-wrap items-center gap-3">
            <label for="uji" class="text-[13px] font-semibold text-navy flex items-center gap-1.5"><x-ikon n="sparkles" size="15" />Coba konversi</label>
            <input id="uji" wire:model.live.debounce.250ms="uji" type="number" step="0.01" class="field !w-24 bg-white" placeholder="78,5">
            @if ($hasilUji)
                <span class="flex items-center gap-2 animate-muncul">
                    <span class="w-10 h-10 rounded-xl bg-navy text-gold text-lg font-extrabold flex items-center justify-center">{{ $hasilUji->huruf }}</span>
                    <span class="text-[13px] text-slate-600">bobot <strong class="text-slate-800">{{ number_format($hasilUji->bobot, 2) }}</strong> · <span class="{{ $hasilUji->lulus ? 'text-emerald-700' : 'text-rose-700' }} font-semibold">{{ $hasilUji->lulus ? 'lulus' : 'tidak lulus' }}</span></span>
                </span>
            @endif
        </div>
    </section>
</div>
