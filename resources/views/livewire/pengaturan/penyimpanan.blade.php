<div class="flex flex-col gap-3 max-w-4xl">
    <form wire:submit="simpan" class="card flex flex-col gap-3">
        <h2 class="h2 !text-base">Disk aktif untuk unggahan baru</h2>
        <p class="muted -mt-2">Setiap berkas mencatat disk tempat ia disimpan, jadi mengganti disk aktif tidak memutus berkas lama. Kredensial disk diatur di berkas <code>.env</code> server, bukan di sini.</p>
        <div class="flex flex-col gap-2">
            @foreach ($disks as $nama => $d)
                <div wire:key="disk-{{ $nama }}" class="border border-[#E3E5F0] rounded-lg px-3 py-2 flex flex-wrap items-center gap-2">
                    <label class="inline-flex items-center gap-2 text-sm font-semibold flex-1 min-w-[220px]">
                        <input type="radio" wire:model="diskAktif" value="{{ $nama }}" @disabled(! $d['siap']) class="text-navy">
                        {{ $d['label'] }} <code class="text-xs font-normal text-gray-500">{{ $nama }}</code>
                    </label>
                    <span class="chip {{ $d['siap'] ? 'chip-ok' : 'chip-neutral' }}">{{ $d['siap'] ? 'Terkonfigurasi' : 'Belum dikonfigurasi' }}</span>
                    @if ($s = $statistik[$nama] ?? null)
                        <span class="muted">{{ $s->jumlah }} berkas, {{ number_format($s->total / 1048576, 1) }} MB</span>
                    @endif
                    <button type="button" wire:click="uji('{{ $nama }}')" class="btn btn-ghost btn-sm" wire:loading.attr="disabled" wire:target="uji('{{ $nama }}')">Uji koneksi</button>
                    @if (isset($hasilUji[$nama]))
                        <p class="w-full text-[13px] {{ $hasilUji[$nama]['ok'] ? 'text-green-700' : 'text-red-700' }}">{{ $hasilUji[$nama]['pesan'] }}</p>
                    @endif
                </div>
            @endforeach
            @error('diskAktif')<p class="err">{{ $message }}</p>@enderror
        </div>
        <div><label class="label">Ukuran maksimum per berkas (MB)</label><input wire:model="maksMb" type="number" class="field !w-28">@error('maksMb')<p class="err">{{ $message }}</p>@enderror
            <p class="muted !text-xs mt-1">Pastikan <code>upload_max_filesize</code> dan <code>post_max_size</code> PHP di hosting tidak lebih kecil.</p></div>
        <div><button class="btn">Simpan</button></div>
    </form>
</div>
