<x-layout-publik title="Verifikasi dokumen">
    <div class="max-w-xl mx-auto px-4 py-10">
        <div class="card">
            <div class="flex items-center gap-3 mb-4">
                <span class="w-12 h-12 rounded-2xl flex items-center justify-center bg-emerald-50 text-emerald-600"><x-ikon n="check-circle" size="24" /></span>
                <div>
                    <div class="text-lg font-extrabold text-navy">Dokumen sah</div>
                    <div class="muted">Berita Acara {{ $u->jenis->label() }}</div>
                </div>
            </div>
            <dl class="grid grid-cols-[110px_1fr] gap-y-1.5 text-[13.5px]">
                <dt class="text-slate-500">Mahasiswa</dt><dd class="font-semibold">{{ $u->skripsi->mahasiswa->nama }} ({{ $u->skripsi->mahasiswa->nim }})</dd>
                <dt class="text-slate-500">Judul</dt><dd>{{ $u->judul }}</dd>
                <dt class="text-slate-500">Pelaksanaan</dt><dd>{{ $u->jadwal_mulai?->translatedFormat('j F Y, H:i') }} · {{ $u->ruang }}</dd>
                <dt class="text-slate-500">Keputusan</dt><dd><span class="chip {{ $u->hasil->chip() }}">{{ $u->hasil->label() }}</span> · nilai {{ number_format((float) $u->nilai, 2, ',', '.') }}</dd>
                <dt class="text-slate-500">Dosen</dt>
                <dd>@foreach ($u->dosen as $d)<div>{{ $d->peranLabel() }}: {{ $d->dosen->nama_lengkap }}</div>@endforeach</dd>
            </dl>
            <p class="text-[11.5px] text-slate-400 mt-4">Dikunci {{ $u->dikunci_at->translatedFormat('j F Y, H:i') }} · kode {{ $u->kode }}</p>
        </div>
    </div>
</x-layout-publik>
