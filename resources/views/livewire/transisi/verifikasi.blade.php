<div class="flex flex-col gap-3">
    <x-kepala sub="Periksa riwayat skripsi mahasiswa transisi. Cukup satu verifikator yang mengesahkan." />

    @if ($terpilih)
        <section class="card">
            <div class="flex flex-wrap items-center gap-2 mb-3">
                <x-avatar :user="$terpilih->mahasiswa->user" :nama="$terpilih->mahasiswa->nama" :size="10" perbesar />
                <div class="min-w-0">
                    <div class="font-bold text-navy">{{ $terpilih->mahasiswa->nama }}</div>
                    <div class="text-[12.5px] text-slate-500"><span class="font-mono">{{ $terpilih->mahasiswa->nim }}</span> · PA {{ $terpilih->mahasiswa->dosenPa?->nama_lengkap ?? '–' }} · {{ $terpilih->sumber === 'staf' ? 'akun dibuat staf' : 'daftar lewat QR' }}</div>
                </div>
                <span class="chip {{ $terpilih->statusChip() }} ml-auto"><span class="dot"></span>{{ $terpilih->statusLabel() }}</span>
                <button wire:click="tutup" class="btn btn-ghost btn-icon" aria-label="Tutup"><x-ikon n="x" size="16" /></button>
            </div>

            @if ($koreksi)
                <form wire:submit="simpanKoreksi" class="flex flex-col gap-4">
                    @foreach ([2, 3, 4] as $n)
                        <div><div class="card-title mb-2">{{ $n }}. {{ \App\Services\LayananTransisi::LANGKAH[$n] }}</div>@include('livewire.transisi.langkah-'.$n)</div>
                    @endforeach
                    <div class="flex gap-2 pt-3 border-t border-slate-100">
                        <button class="btn" wire:loading.attr="disabled"><x-ikon n="check" size="15" />Simpan koreksi</button>
                        <button type="button" wire:click="$set('koreksi', false)" class="btn btn-ghost">Batal</button>
                    </div>
                </form>
            @else
                @include('livewire.transisi.ringkasan')
                @if ($terpilih->status === 'ditolak' && $terpilih->catatan)<p class="mt-3 text-[13px] text-rose-700"><b>Catatan penolakan:</b> {{ $terpilih->catatan }}</p>@endif
                @if ($galat)
                    <div class="mt-3 rounded-lg bg-amber-50 ring-1 ring-inset ring-amber-200 px-3 py-2 text-[13px] text-amber-800">
                        <b>Belum lengkap:</b> <ul class="list-disc ml-5">@foreach (array_slice($galat, 0, 6) as $p)<li>{{ $p[0] }}</li>@endforeach</ul>
                    </div>
                @endif
                @error('sahkan')<p class="err mt-2">{{ $message }}</p>@enderror
                @if ($terpilih->status !== 'sah')
                    <div class="flex flex-wrap gap-2 mt-4 pt-3 border-t border-slate-100 items-start">
                        <button wire:click="$set('koreksi', true)" class="btn btn-ghost"><x-ikon n="pencil" size="15" />Koreksi isian</button>
                        @if ($terpilih->status === 'dikirim')
                            <div class="flex-1 min-w-[220px]">
                                <textarea wire:model="catatan" rows="1" class="field" placeholder="Catatan bila dikembalikan ke mahasiswa"></textarea>
                                @error('catatan')<p class="err">{{ $message }}</p>@enderror
                            </div>
                            <button wire:click="tolak" class="btn btn-ghost text-rose-600">Kembalikan</button>
                            <button wire:click="sahkan" wire:confirm="Sahkan riwayat ini? Data skripsi dan ujian lama akan dibentuk." class="btn btn-gold" @disabled($galat)><x-ikon n="check-circle" size="15" />Sahkan</button>
                        @endif
                    </div>
                @endif
            @endif
        </section>
    @endif

    <section class="card !p-0 overflow-hidden">
        <div class="flex flex-wrap items-center gap-2 px-4 py-3 border-b border-slate-100">
            <div class="flex flex-wrap gap-1.5">
                @foreach (['dikirim' => 'Menunggu', 'ditolak' => 'Dikembalikan', 'draf' => 'Draf', 'sah' => 'Sah', 'semua' => 'Semua'] as $k => $l)
                    <button wire:click="$set('status', '{{ $k }}')" @class(['btn btn-sm', 'btn-ghost' => $status !== $k])>{{ $l }} @if ($k !== 'semua')<span class="tabular-nums opacity-70">{{ $jumlah[$k] ?? 0 }}</span>@endif</button>
                @endforeach
            </div>
            <div class="field-cari ml-auto"><x-ikon n="search" size="15" /><input wire:model.live.debounce.400ms="cari" class="field !h-9" placeholder="Cari nama / NPM"></div>
        </div>
        @if ($rows->isEmpty())
            <x-kosong ikon="switch" judul="Tidak ada riwayat di daftar ini" />
        @else
            <table class="tbl tbl-r">
                <thead><tr><th>Mahasiswa</th><th>Judul</th><th>Status</th><th>Dikirim</th><th></th></tr></thead>
                <tbody>
                    @foreach ($rows as $row)
                        <tr wire:key="rt{{ $row->id }}">
                            <td data-label="Mahasiswa"><div class="font-semibold text-slate-800">{{ $row->mahasiswa->nama }}</div><div class="font-mono text-[12px] text-slate-500">{{ $row->mahasiswa->nim }}</div></td>
                            <td data-label="Judul" class="td-lebar text-[13px] text-slate-600">{{ \Illuminate\Support\Str::limit($row->nilai('judul', '–'), 90) }}</td>
                            <td data-label="Status"><span class="chip {{ $row->statusChip() }}"><span class="dot"></span>{{ $row->statusLabel() }}</span></td>
                            <td data-label="Dikirim" class="text-[12.5px] text-slate-500 tabular-nums">{{ $row->dikirim_at?->translatedFormat('j M Y') ?? '–' }}</td>
                            <td class="text-right"><button wire:click="buka({{ $row->id }})" class="btn btn-ghost btn-sm">Periksa</button></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </section>
</div>
