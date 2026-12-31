<div class="flex flex-col gap-4">
    <section class="card flex flex-wrap items-center gap-3">
        <span class="card-ikon"><x-ikon n="book" size="16" /></span>
        <div class="min-w-0 flex-1"><div class="card-title">Arsip judul lama</div><div class="card-sub">Judul skripsi sebelum SIMTAMA, ikut dibandingkan saat cek kemiripan judul</div></div>
        <span class="chip chip-navy tabular-nums">{{ number_format($jumlah, 0, ',', '.') }} judul</span>
    </section>

    <x-impor-csv kolom="judul, nama, npm, tahun" catatan="Pemisah koma atau titik koma. Hanya judul yang wajib. NPM yang sudah ada diperbarui." :hasil="$hasilImpor" />

    <div class="tbl-wrap">
        <div class="p-3 border-b border-slate-100"><div class="field-cari sm:max-w-xs"><x-ikon n="search" size="15" /><input type="search" wire:model.live.debounce.300ms="cari" placeholder="Cari judul, nama, NPM" class="field"></div></div>
        <table class="tbl tbl-r">
            <thead><tr><th>Judul</th><th>Mahasiswa</th><th>Tahun</th><th class="text-right"></th></tr></thead>
            <tbody>
            @forelse ($rows as $r)
                <tr wire:key="a{{ $r->id }}">
                    <td class="td-utama font-semibold text-slate-800 leading-snug max-w-[520px]">{{ $r->judul }}</td>
                    <td data-label="Mahasiswa">{{ $r->nama ?? '–' }}@if ($r->npm)<span class="block font-mono text-[11.5px] text-slate-400">{{ $r->npm }}</span>@endif</td>
                    <td data-label="Tahun" class="tabular-nums">{{ $r->tahun ?? '–' }}</td>
                    <td class="text-right"><button wire:click="hapus({{ $r->id }})" wire:confirm="Hapus judul ini dari arsip?" class="btn btn-ghost btn-icon" aria-label="Hapus"><x-ikon n="trash" size="15" /></button></td>
                </tr>
            @empty
                <tr><td colspan="4"><x-kosong ikon="book" judul="Belum ada judul lama" pesan="Impor CSV berisi judul skripsi sebelum SIMTAMA." /></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $rows->links() }}
</div>
