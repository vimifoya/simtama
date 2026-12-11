<div class="flex flex-col gap-3">
    <x-kepala sub="Jadwal bimbingan dan cara menghubungi dosen.">
        <label class="field-cari w-full sm:w-64"><x-ikon n="search" size="15" /><input wire:model.live.debounce.300ms="cari" class="field" placeholder="Cari nama / KBK"></label>
    </x-kepala>
    <div class="tbl-wrap">
        <table class="tbl tbl-r">
            <thead><tr><th>Dosen</th><th>Jadwal bimbingan</th><th>Kontak</th><th></th></tr></thead>
            <tbody>
                @forelse ($daftar as $d)
                    <tr wire:key="d{{ $d->id }}">
                        <td class="td-utama"><div class="flex items-center gap-2.5"><x-avatar :user="$d->user" :nama="$d->nama" :size="9" warna="bg-navy-50 text-navy" /><div class="min-w-0"><div class="font-semibold text-slate-800">{{ $d->nama_lengkap }}</div>@if ($d->sedangCuti())<span class="chip chip-warn mt-0.5">Tidak tersedia s.d. {{ $d->cuti_sampai->translatedFormat('j M') }}</span>@elseif ($d->kbk)<div class="text-[11.5px] text-slate-500">{{ $d->kbk }}</div>@endif</div></div></td>
                        <td data-label="Jadwal" class="text-[12.5px] text-slate-600">{{ $d->jadwalBimbingan->map(fn ($j) => $j->hariLabel().' '.$j->jam())->join(', ') ?: '-' }}</td>
                        <td data-label="Kontak" class="text-[12.5px] whitespace-nowrap">
                            @if ($d->kontak_wa && ($d->wa || $d->phone))<div>WA {{ $d->wa ?: $d->phone }}</div>@endif
                            @if ($d->kontak_email && ($e = $layanan->emailDosen($d)))<div class="text-slate-500">{{ $e }}</div>@endif
                        </td>
                        <td class="td-aksi"><div class="aksi"><a href="{{ route('dosen.profil', $d) }}" wire:navigate class="btn btn-ghost btn-sm"><x-ikon n="eye" size="14" />Lihat</a></div></td>
                    </tr>
                @empty
                    <tr><td colspan="4"><x-kosong ikon="briefcase" judul="Tidak ada dosen" /></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
