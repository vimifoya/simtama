<div class="flex flex-col gap-4">
    <section class="card flex flex-wrap items-start gap-3">
        <span class="w-10 h-10 rounded-xl bg-gold-50 text-gold-700 ring-1 ring-inset ring-gold/30 flex items-center justify-center shrink-0"><x-ikon n="info" size="18" /></span>
        <div class="min-w-0 flex-1 text-[13px] text-slate-600 space-y-1">
            <p><strong class="text-slate-800">Aturan baru:</strong> lulus Kompre sebelum daftar Sempro. <strong class="text-slate-800">Mahasiswa transisi</strong> (skripsi sudah berjalan sebelum aturan ini) tetap wajib lulus Kompre, tetapi cukup sebelum daftar <strong>Sidang</strong>. Sempro/Semhas lama tetap sah.</p>
            <p class="text-[12px] text-slate-500">Otomatis transisi bila data migrasi atau skripsi dimulai sebelum {{ $batas ? \Carbon\CarbonImmutable::parse($batas)->translatedFormat('j F Y') : '(tanggal belum diatur)' }}. Tanggal diatur admin di Pengaturan → Nilai & revisi. Kompre yang sudah lulus sebelum SIMTAMA dicatat di <a href="{{ route('kelola.kompre') }}" wire:navigate class="link">Kelola Kompre → Catat data lama</a>.</p>
        </div>
    </section>

    <x-impor-csv :kolom="$kolom" catatan="Untuk skripsi yang sudah berjalan sebelum SIMTAMA. Mahasiswa & dosen harus sudah ada di data master. Tahap reguler: proposal, penelitian (sudah Sempro), sidang (sudah Semhas); publikasi: proposal, artikel. Tanggal YYYY-MM-DD; nilai 0–100 wajib bila tanggal seminar diisi. log_disetujui = jumlah bimbingan di kartu kertas pada fase saat ini (opsional)." :hasil="$hasilImpor" />

    <div class="flex flex-wrap items-center gap-2">
        <div class="flex gap-1.5 overflow-x-auto -mx-4 px-4 md:mx-0 md:px-0 pb-0.5">
            @foreach (['belum' => 'Transisi belum lulus Kompre', 'transisi' => 'Semua transisi', 'semua' => 'Semua skripsi berjalan'] as $k => $v)
                <button wire:click="$set('filter', '{{ $k }}')" @class(['tab shrink-0', 'tab-on' => $filter === $k])>{{ $v }} · {{ $jumlah[$k] }}</button>
            @endforeach
        </div>
        <label class="field-cari ml-auto w-full sm:w-56"><x-ikon n="search" size="15" /><input wire:model.live.debounce.300ms="cari" class="field" placeholder="Cari nama / NIM"></label>
    </div>

    <div class="tbl-wrap">
        <table class="tbl tbl-r">
            <thead><tr><th>Mahasiswa</th><th>Tahap</th><th>Mulai</th><th>Kompre</th><th>Status transisi</th></tr></thead>
            <tbody>
            @forelse ($rows as $s)
                @php $lulus = $s->mahasiswa->kompre->isNotEmpty(); $pilih = $s->transisi === null ? 'otomatis' : ($s->transisi ? 'ya' : 'tidak'); @endphp
                <tr wire:key="t{{ $s->id }}">
                    <td class="td-utama">
                        <div class="font-semibold text-slate-800">{{ $s->mahasiswa->nama }} <span class="font-mono text-[11.5px] text-slate-400">{{ $s->mahasiswa->nim }}</span></div>
                        <div class="text-[12px] text-slate-500 line-clamp-1">{{ $s->judul }}</div>
                        @if ($s->data_migrasi)<span class="chip chip-neutral mt-0.5">Data migrasi</span>@endif
                    </td>
                    <td data-label="Tahap"><span class="chip chip-navy">{{ $s->tahap->label() }}</span></td>
                    <td data-label="Mulai" class="whitespace-nowrap">{{ $s->tgl_mulai?->translatedFormat('j M Y') ?? '–' }}</td>
                    <td data-label="Kompre">@if ($lulus)<span class="chip chip-ok"><x-ikon n="check" size="12" />Lulus</span>@else<span class="chip {{ $s->isTransisi() ? 'chip-bad' : 'chip-warn' }}">Belum</span>@endif</td>
                    <td data-label="Transisi" class="td-lebar">
                        <div class="flex items-center gap-1.5">
                            <select wire:change="atur({{ $s->id }}, $event.target.value)" class="field !h-8 !w-auto !text-[12.5px]" aria-label="Status transisi">
                                <option value="otomatis" @selected($pilih === 'otomatis')>Otomatis</option>
                                <option value="ya" @selected($pilih === 'ya')>Transisi</option>
                                <option value="tidak" @selected($pilih === 'tidak')>Bukan transisi</option>
                            </select>
                            <span class="text-[11.5px] {{ $s->isTransisi() ? 'text-gold-700 font-semibold' : 'text-slate-400' }}">{{ $s->isTransisi() ? 'Kompre sebelum Sidang' : 'Kompre sebelum Sempro' }}</span>
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5"><x-kosong ikon="check-circle" :judul="$filter === 'belum' ? 'Semua mahasiswa transisi sudah lulus Kompre' : 'Tidak ada data'" class="!py-6" /></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
