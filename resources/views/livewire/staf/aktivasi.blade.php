<div class="flex flex-col gap-3" @if ($aktif) wire:poll.60s @endif>
    <x-kepala :sub="$transisi ? 'Tayangkan QR saat sosialisasi mahasiswa transisi. Mahasiswa membuat akun, lalu melengkapi riwayat skripsi setelah masuk.' : 'Tayangkan QR saat sosialisasi skripsi. Mahasiswa mendaftar dan mendata dirinya sendiri.'" />

    <div class="grid gap-3 lg:grid-cols-[minmax(0,1fr)_340px]">
        <section class="card flex flex-col items-center text-center">
            @if ($aktif)
                <div class="flex items-center gap-2 self-stretch">
                    <span class="chip chip-ok"><span class="dot"></span>Sesi berjalan</span>
                    <span class="muted text-[12.5px]">sampai {{ $sampai->translatedFormat('H.i') }}</span>
                    <a href="{{ route($ruteLayar) }}" target="_blank" class="btn btn-ghost btn-sm ml-auto"><x-ikon n="arrow-right" size="14" />Tampilkan di tab baru</a>
                    <button wire:click="akhiri" wire:confirm="Akhiri sesi pendaftaran sekarang?" class="btn btn-danger btn-sm"><x-ikon n="power" size="14" />Akhiri sesi</button>
                </div>
                <img src="{{ $gambar }}" alt="QR pendaftaran akun" class="w-full max-w-[420px] aspect-square mt-3 rounded-xl ring-1 ring-slate-200">
                <x-hitung-qr :detik="$detik" class="max-w-[420px] mt-2 text-[15px]" />
                <p class="mt-3 text-lg font-extrabold text-navy">{{ $transisi ? 'Pindai untuk daftar akun mahasiswa transisi' : 'Pindai untuk daftar akun SIMTAMA' }}</p>
                <p class="muted text-[13px]">Siapkan NPM, {{ strtolower($pilihan[$verifikasi]) }}, email aktif, dan foto wajah.</p>
                <a href="{{ $url }}" target="_blank" rel="noopener" class="mt-2 font-mono text-[11.5px] text-navy-600 hover:underline break-all">{{ $url }}</a>
                
            @else
                <span class="w-14 h-14 rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center mt-4"><x-ikon n="user-check" size="26" /></span>
                <p class="mt-3 font-bold text-navy">{{ $transisi ? 'Sesi QR mahasiswa transisi belum dimulai' : 'Sesi pendaftaran belum dimulai' }}</p>
                
                <form wire:submit="mulai" class="mt-4 flex items-end gap-2">
                    <div class="text-left"><label class="label">Lama sesi</label>
                        <select wire:model="jam" class="field !w-auto">@foreach ([1, 2, 3, 4, 8] as $j)<option value="{{ $j }}">{{ $j }} jam</option>@endforeach</select></div>
                    <button class="btn btn-gold"><x-ikon n="power" size="15" />Mulai sesi</button>
                </form>
            @endif
        </section>

        <div class="flex flex-col gap-3">
            <section class="card">
                <div class="card-title mb-2">Data verifikasi</div>
                <form wire:submit="simpanVerifikasi" class="flex gap-2 items-end">
                    <select wire:model="verifikasi" class="field">@foreach ($pilihan as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select>
                    <button class="btn btn-ghost">Simpan</button>
                </form>
            </section>
            <section class="card">
                <div class="grid grid-cols-3 gap-2 text-center">
                    <div><div class="text-xl font-extrabold text-navy tabular-nums">{{ $stat['mahasiswa'] }}</div><div class="text-[11.5px] text-slate-500">mahasiswa aktif</div></div>
                    <div><div class="text-xl font-extrabold text-emerald-600 tabular-nums">{{ $stat['sudah'] }}</div><div class="text-[11.5px] text-slate-500">akun sudah aktif</div></div>
                    <div><div @class(['text-xl font-extrabold tabular-nums', 'text-amber-600' => $stat['tanpaData'], 'text-navy' => ! $stat['tanpaData']])>{{ $stat['tanpaData'] }}</div><div class="text-[11.5px] text-slate-500">tanpa data verifikasi</div></div>
                    <div class="col-span-3 pt-2 border-t border-slate-100 text-[12.5px] text-slate-500">Mendaftar hari ini: <b class="text-navy">{{ $hariIni }}</b></div>
                </div>
            </section>

        </div>
    </div>

    <section class="card !p-0 overflow-hidden">
        <div class="flex items-center gap-2 px-4 py-3 border-b border-slate-100">
            <div><div class="card-title">Perlu ditinjau</div><div class="card-sub">{{ $tinjau->count() }} pendaftar belum dicek</div></div>
            @if ($tinjau->isNotEmpty())<button wire:click="tinjauSemua" wire:confirm="Tandai semua pendaftar sesuai?" class="btn btn-ghost btn-sm ml-auto"><x-ikon n="check" size="14" />Semua sesuai</button>@endif
        </div>
        @if ($tinjau->isEmpty())
            <x-kosong ikon="user-check" judul="Tidak ada yang perlu ditinjau" />
        @else
            <table class="tbl tbl-r">
                <thead><tr><th>Mahasiswa</th><th>Angkatan</th><th>Dosen PA</th><th>Kontak</th><th>Daftar</th><th></th></tr></thead>
                <tbody>
                    @foreach ($tinjau as $m)
                        <tr wire:key="t{{ $m->id }}">
                            <td data-label="Mahasiswa"><div class="flex items-center gap-2.5"><x-avatar :user="$m->user" :size="10" perbesar /><div class="min-w-0"><div class="font-semibold text-slate-800 truncate">{{ $m->nama }}</div><div class="font-mono text-[12px] text-slate-500">{{ $m->nim }}</div></div></div></td>
                            <td data-label="Angkatan" class="tabular-nums">{{ $m->angkatan }}</td>
                            <td data-label="Dosen PA" class="text-[13px]">{{ $m->dosenPa?->nama_lengkap ?? '–' }}</td>
                            <td data-label="Kontak" class="text-[12.5px] text-slate-500"><div class="truncate max-w-[200px]">{{ $m->email }}</div><div>{{ $m->phone }}</div></td>
                            <td data-label="Daftar" class="text-[12.5px] text-slate-500 tabular-nums">{{ $m->daftar_mandiri_at->translatedFormat('d M H.i') }}</td>
                            <td class="text-right whitespace-nowrap">
                                <button wire:click="tinjau({{ $m->id }})" class="btn btn-ghost btn-sm"><x-ikon n="check" size="14" />Sesuai</button>
                                <button wire:click="tolak({{ $m->id }})" wire:confirm="Nonaktifkan akun {{ $m->nim }}?" class="btn btn-ghost btn-sm text-rose-600">Nonaktifkan</button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </section>
</div>
