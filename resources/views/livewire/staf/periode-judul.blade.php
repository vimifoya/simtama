<div class="flex flex-col gap-4">
    <section class="card flex flex-wrap items-center gap-3">
        <span class="card-ikon"><x-ikon n="calendar" size="16" /></span>
        <div class="min-w-0 flex-1">
            <div class="card-title">Periode pengajuan judul</div>
            <div class="card-sub">
                @if ($aktif){{ $hari }} hari kerja staf pertama tiap bulan. Perbaikan judul yang diminta Koordinator Skripsi tetap bisa dikirim kapan saja.
                @else Pengajuan judul dibuka setiap saat.@endif
            </div>
        </div>
        @if ($aktif)
            @if ($dibuka)<span class="chip chip-ok">Dibuka · {{ $dibuka->rentang() }}</span>
            @else<span class="chip chip-neutral">Tutup{{ $berikutnya ? ' · berikutnya '.$berikutnya->rentang() : '' }}</span>@endif
        @endif
        @can('kelola-pengaturan')<a href="{{ route('pengaturan.judul') }}" class="btn btn-ghost btn-sm"><x-ikon n="sliders" size="14" />Atur</a>@endcan
    </section>

    @if ($aktif && $ini)
        <livewire:staf.buka-darurat jenis="judul" />

        <div class="grid gap-4 lg:grid-cols-[minmax(0,1.6fr)_minmax(0,1fr)] items-start">
            <div class="tbl-wrap">
                <div class="p-3 border-b border-slate-100 flex items-center gap-2"><h2 class="card-title">Pengajuan periode {{ $ini->label() }}</h2><span class="chip chip-navy ml-auto tabular-nums">{{ $pengajuan->count() }}</span></div>
                <table class="tbl tbl-r">
                    <thead><tr><th>Mahasiswa</th><th>Judul</th><th>Status</th></tr></thead>
                    <tbody>
                    @forelse ($pengajuan as $p)
                        <tr wire:key="p{{ $p->id }}">
                            <td class="td-utama"><span class="font-semibold text-slate-800">{{ $p->mahasiswa?->nama }}</span><span class="block font-mono text-[11.5px] text-slate-400">{{ $p->mahasiswa?->nim }}</span></td>
                            <td data-label="Judul" class="max-w-[420px] leading-snug">{{ $p->judul }}</td>
                            <td data-label="Status"><span class="chip {{ $p->status->chip() }}">{{ $p->status->label() }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="3"><x-kosong ikon="send" judul="Belum ada pengajuan di periode ini" /></td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            <aside class="card">
                <h2 class="card-title mb-2">Riwayat periode</h2>
                <ul class="divide-y divide-slate-100">
                    @foreach ($riwayat as $r)
                        <li class="py-2 flex items-center gap-2 text-[13px]" wire:key="r{{ $r->id }}">
                            <span class="font-semibold text-navy">{{ $r->label() }}</span>
                            <span class="text-slate-500 text-[12px]">{{ $r->rentang() }}</span>
                            <span class="chip chip-neutral ml-auto tabular-nums">{{ $r->pengajuan_judul_count }}</span>
                        </li>
                    @endforeach
                </ul>
            </aside>
        </div>
    @elseif ($aktif)
        <x-kosong ikon="calendar" judul="Tidak ada hari kerja di bulan ini" pesan="Periode bulan ini tidak terbentuk karena kalender kerja staf." />
    @endif
</div>
