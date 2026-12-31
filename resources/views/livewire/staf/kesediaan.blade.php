<div class="flex flex-col gap-3">
    <x-kepala sub="{{ $p ? 'Masa pelaksanaan '.$masa.' · '.$sudah.' dari '.$baris->count().' dosen sudah mengonfirmasi' : 'Belum ada periode seminar.' }}">
        <select wire:model.live="periode" class="field !w-auto">@foreach ($daftarPeriode as $dp)<option value="{{ $dp->id }}">{{ $dp->label() }}</option>@endforeach</select>
        <a href="{{ route('kelola.jadwal', ['periode' => $periode, 'mode' => 'papan']) }}" wire:navigate class="btn btn-ghost"><x-ikon n="calendar" size="15" />Papan jadwal</a>
    </x-kepala>

    <div class="tbl-wrap">
        <table class="tbl tbl-r">
            <thead><tr><th>Dosen</th><th>Konfirmasi</th><th>Tanda tidak bisa (masa ini)</th><th class="text-right"></th></tr></thead>
            <tbody>
            @forelse ($baris as $b)
                <tr wire:key="d{{ $b['d']->id }}">
                    <td class="td-utama"><span class="font-semibold text-slate-800">{{ $b['d']->nama }}</span>@unless ($b['d']->user_id)<span class="chip chip-neutral ml-1">tanpa akun</span>@endunless</td>
                    <td data-label="Konfirmasi">@if ($b['konfirmasi'])<span class="chip chip-ok">Sudah · {{ \Carbon\Carbon::parse($b['konfirmasi'])->translatedFormat('j M H:i') }}</span>@else<span class="chip chip-warn">Belum</span>@endif</td>
                    <td data-label="Tidak bisa" class="tabular-nums">{{ $b['tidak'] ?: '–' }}</td>
                    <td class="text-right"><a href="{{ route('kelola.kesediaan.dosen', $b['d']) }}" wire:navigate class="btn btn-ghost btn-sm"><x-ikon n="pencil" size="14" />Isi atas nama</a></td>
                </tr>
            @empty
                <tr><td colspan="4"><x-kosong ikon="users" judul="Belum ada dosen terlibat di periode ini" /></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>

    <section class="card">
        <h2 class="card-title mb-2">Dosen lain</h2>
        <div class="field-cari sm:max-w-sm"><x-ikon n="search" size="15" /><input wire:model.live.debounce.300ms="cari" class="field" placeholder="Cari nama atau NIP"></div>
        <ul class="mt-2 divide-y divide-slate-100">
            @foreach ($lain as $d)
                <li class="py-1.5 flex items-center gap-2 text-[13px]"><span class="flex-1">{{ $d->nama }}</span><a href="{{ route('kelola.kesediaan.dosen', $d) }}" wire:navigate class="btn btn-ghost btn-sm">Isi atas nama</a></li>
            @endforeach
        </ul>
    </section>
</div>
