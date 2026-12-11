<div class="flex flex-col gap-3" @if ($aktif) wire:poll.{{ min($detik, 20) }}s @endif>
    <x-kepala sub="Untuk sesi sosialisasi angkatan: tayangkan QR, mahasiswa memindai lalu mengaktifkan akunnya sendiri dengan NIM dan data verifikasi. Hanya NIM aktif di data master yang bisa diaktifkan, satu kali." />

    <div class="grid gap-3 lg:grid-cols-[minmax(0,1fr)_340px]">
        <section class="card flex flex-col items-center text-center">
            @if ($aktif)
                <div class="flex items-center gap-2 self-stretch">
                    <span class="chip chip-ok"><span class="dot"></span>Sesi berjalan</span>
                    <span class="muted text-[12.5px]">sampai {{ $sampai->translatedFormat('H.i') }} · QR berganti tiap {{ $detik }} detik</span>
                    <button wire:click="akhiri" wire:confirm="Akhiri sesi aktivasi sekarang?" class="btn btn-danger btn-sm ml-auto"><x-ikon n="power" size="14" />Akhiri sesi</button>
                </div>
                <img src="{{ $gambar }}" alt="QR aktivasi akun" class="w-full max-w-[420px] aspect-square mt-3 rounded-xl ring-1 ring-slate-200">
                <p class="mt-3 text-lg font-extrabold text-navy">Pindai untuk mengaktifkan akun SIMTAMA</p>
                <p class="muted text-[13px]">Siapkan NIM dan {{ strtolower($pilihan[$verifikasi]) }}.</p>
                <p class="mt-2 font-mono text-[11px] text-slate-400 break-all">{{ $url }}</p>
            @else
                <span class="w-14 h-14 rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center mt-4"><x-ikon n="user-check" size="26" /></span>
                <p class="mt-3 font-bold text-navy">Sesi aktivasi belum dimulai</p>
                <p class="muted text-[13px] max-w-sm">QR hanya berlaku selama sesi berjalan. Pastikan APP_URL bisa dibuka dari HP mahasiswa.</p>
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
                <p class="muted text-[12px] mt-2">Diisi lewat impor CSV data master (kolom <code>tgl_lahir</code> atau <code>nik</code>) atau form mahasiswa.</p>
            </section>
            <section class="card">
                <div class="grid grid-cols-3 gap-2 text-center">
                    <div><div class="text-xl font-extrabold text-navy tabular-nums">{{ $stat['mahasiswa'] }}</div><div class="text-[11.5px] text-slate-500">mahasiswa aktif</div></div>
                    <div><div class="text-xl font-extrabold text-emerald-600 tabular-nums">{{ $stat['sudah'] }}</div><div class="text-[11.5px] text-slate-500">akun sudah aktif</div></div>
                    <div><div @class(['text-xl font-extrabold tabular-nums', 'text-amber-600' => $stat['tanpaData'], 'text-navy' => ! $stat['tanpaData']])>{{ $stat['tanpaData'] }}</div><div class="text-[11.5px] text-slate-500">tanpa data verifikasi</div></div>
                </div>
            </section>
            <section class="card">
                <div class="card-title mb-1">Diaktifkan hari ini</div>
                @forelse ($terbaru as $u)
                    <div class="flex justify-between gap-2 py-1 text-[13px] border-b border-slate-100 last:border-0"><span class="truncate"><span class="font-mono text-slate-500">{{ $u->username }}</span> {{ $u->name }}</span><span class="text-slate-400 tabular-nums">{{ $u->diaktifkan_at->format('H.i') }}</span></div>
                @empty
                    <p class="muted text-[13px]">Belum ada.</p>
                @endforelse
            </section>
        </div>
    </div>
</div>
