<div class="flex flex-col gap-4">
    <section class="card flex flex-wrap items-start gap-3">
        <span class="w-10 h-10 rounded-xl bg-gold-50 text-gold-700 ring-1 ring-inset ring-gold/30 flex items-center justify-center shrink-0"><x-ikon n="info" size="18" /></span>
        <div class="min-w-0 flex-1 text-[13px] text-slate-600 space-y-1">
            <p><strong class="text-slate-800">Aturan baru:</strong> lulus Kompre sebelum daftar Sempro. <strong class="text-slate-800">Mahasiswa transisi</strong> (skripsi sudah berjalan sebelum aturan ini) tetap wajib lulus Kompre, tetapi cukup sebelum daftar <strong>Sidang</strong>. Sempro/Semhas lama tetap sah.</p>
            <p class="text-[12px] text-slate-500">Otomatis transisi bila data migrasi atau skripsi dimulai sebelum {{ $batas ? \Carbon\CarbonImmutable::parse($batas)->translatedFormat('j F Y') : '(tanggal belum diatur)' }}. Tanggal diatur admin di Pengaturan → Nilai & revisi. Kompre yang sudah lulus sebelum SIMTAMA dicatat di <a href="{{ route('kelola.kompre') }}" wire:navigate class="link">Kelola Kompre → Catat data lama</a>.</p>
        </div>
    </section>

    <section class="card">
        <div class="flex flex-wrap items-center gap-2">
            <div class="min-w-0 mr-auto"><div class="card-title">Pendaftaran mahasiswa transisi</div><div class="card-sub">QR khusus sosialisasi transisi; yang tidak hadir dibuatkan akun di sini</div></div>
            <a href="{{ route('transisi.verifikasi') }}" wire:navigate class="btn btn-ghost btn-sm"><x-ikon n="check-circle" size="14" />Verifikasi riwayat @if ($riwayat['dikirim'] ?? 0)<span class="chip chip-warn !py-0">{{ $riwayat['dikirim'] }}</span>@endif</a>
            <a href="{{ route('kelola.transisi.qr') }}" wire:navigate class="btn btn-ghost btn-sm"><x-ikon n="user-check" size="14" />QR transisi</a>
            <button wire:click="$toggle('formAkun')" class="btn btn-sm"><x-ikon n="plus" size="14" />Buat akun transisi</button>
        </div>
        <div class="grid grid-cols-4 gap-2 text-center mt-3 pt-3 border-t border-slate-100">
            @foreach (['draf' => 'Draf', 'dikirim' => 'Menunggu', 'ditolak' => 'Dikembalikan', 'sah' => 'Sah'] as $k => $l)
                <div><div class="text-lg font-extrabold text-navy tabular-nums">{{ $riwayat[$k] ?? 0 }}</div><div class="text-[11.5px] text-slate-500">{{ $l }}</div></div>
            @endforeach
        </div>
        @if ($kartu)<p class="mt-2 text-[12.5px]"><a href="{{ route('akun.kartu') }}" class="link">Cetak kartu akun ({{ $kartu }})</a></p>@endif
    </section>

    @if ($formAkun)
        <x-form-panel wire:submit="buatAkun" judul="Buat akun mahasiswa transisi" ikon="user-check" tutup="$set('formAkun', false)">
            <div class="grid gap-3 sm:grid-cols-2">
                <div><label class="label">NPM</label><input wire:model="akun.nim" class="field uppercase">@error('akun.nim')<p class="err">{{ $message }}</p>@enderror</div>
                <div><label class="label">Tanggal lahir</label><input type="date" wire:model="akun.tgl_lahir" class="field">@error('akun.tgl_lahir')<p class="err">{{ $message }}</p>@enderror</div>
                <div class="sm:col-span-2"><label class="label">Nama lengkap</label><input wire:model="akun.nama" class="field">@error('akun.nama')<p class="err">{{ $message }}</p>@enderror</div>
                <div><label class="label">Email (opsional)</label><input type="email" wire:model="akun.email" class="field">@error('akun.email')<p class="err">{{ $message }}</p>@enderror</div>
                <div><label class="label">Nomor HP (opsional)</label><input wire:model="akun.phone" class="field">@error('akun.phone')<p class="err">{{ $message }}</p>@enderror</div>
                <div class="sm:col-span-2"><label class="label">Dosen PA</label>
                    <select wire:model="akun.dosen_pa_id" class="field"><option value="">Pilih dosen PA…</option>@foreach ($dosenPa as $d)<option value="{{ $d->id }}">{{ $d->nama_lengkap }}</option>@endforeach</select>
                    @error('akun.dosen_pa_id')<p class="err">{{ $message }}</p>@enderror</div>
            </div>
            <div class="flex gap-2 mt-4 pt-3 border-t border-slate-100"><button class="btn"><x-ikon n="check" size="15" />Buat akun</button></div>
        </x-form-panel>
    @endif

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
