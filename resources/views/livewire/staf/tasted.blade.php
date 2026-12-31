@php use App\Services\LayananTasted as T; @endphp
<div class="flex flex-col gap-3">
    <x-kepala sub="Seminar & sidang yang sudah dijadwalkan wajib dicatat di TASTED; berita acara dicetak dari sana.">
        <div class="flex flex-wrap gap-1.5">
            @foreach (['belum' => 'Belum dicatat', 'perlu' => 'Perlu diperbarui', 'nilai' => 'Nilai belum dicatat', 'sudah' => 'Sudah'] as $k => $lbl)
                @if ($k !== 'nilai' || T::catatNilai())
                    <button wire:click="$set('tab', '{{ $k }}')" @class(['tab', 'tab-on' => $tabAktif === $k])>{{ $lbl }} <span class="ml-1 opacity-70 tabular-nums">{{ $jumlah[$k] }}</span></button>
                @endif
            @endforeach
        </div>
        <a href="{{ route('kelola.tasted.csv', ['tab' => $tabAktif]) }}" class="btn btn-ghost"><x-ikon n="download" size="15" />CSV</a>
    </x-kepala>

    <div class="tbl-wrap">
        <table class="tbl tbl-r">
            <thead><tr><th>Mahasiswa</th><th>Ujian</th><th>Jadwal</th><th>{{ $tabAktif === 'perlu' ? 'Perubahan' : 'Keterangan' }}</th><th></th></tr></thead>
            <tbody>
                @forelse ($daftar as $u)
                    @php $m = $u->skripsi->mahasiswa; @endphp
                    <tr wire:key="u{{ $u->id }}">
                        <td data-label="Mahasiswa"><div class="font-semibold text-slate-800">{{ $m->nama }}</div><div class="font-mono text-[11.5px] text-slate-400">{{ $m->nim }}</div></td>
                        <td data-label="Ujian">{{ $u->judulLengkap() }}</td>
                        <td data-label="Jadwal" class="whitespace-nowrap">{{ $u->jadwal_mulai?->translatedFormat('D j M Y H:i') ?? 'Ditunda' }}<div class="text-[11.5px] text-slate-400">{{ $u->ruang }}</div></td>
                        <td data-label="Keterangan" class="text-[12.5px] text-slate-600">
                            @if ($tabAktif === 'perlu'){{ $u->tasted_ubah_ket }} · {{ $u->tasted_ubah_at?->translatedFormat('j M H:i') }}
                            @elseif ($u->tasted_at)Dicatat {{ $u->tastedOleh?->name }} · {{ $u->tasted_at->translatedFormat('j M H:i') }}@if ($u->tasted_nomor) · BA {{ $u->tasted_nomor }}@endif
                            @else <span class="text-slate-400">-</span>@endif
                        </td>
                        <td class="text-right"><a href="{{ route('kelola.ujian.hari', $u) }}" wire:navigate class="btn btn-soft btn-sm">{{ $tabAktif === 'sudah' ? 'Lihat' : 'Catat' }}</a></td>
                    </tr>
                @empty
                    <tr><td colspan="5"><x-kosong ikon="check-circle" judul="Tidak ada" class="!py-6" /></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($daftar->hasPages()){{ $daftar->links() }}@endif
</div>
