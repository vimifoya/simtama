<x-layout-publik title="Verifikasi dokumen">
    <div class="max-w-xl mx-auto px-4 py-10">
        <div class="card">
            <div class="flex items-center gap-3 mb-4">
                <span class="w-12 h-12 rounded-2xl flex items-center justify-center bg-emerald-50 text-emerald-600"><x-ikon n="check-circle" size="24" /></span>
                <div>
                    <div class="text-lg font-extrabold text-navy">Dokumen sah</div>
                    <div class="muted">Lembar nilai akhir skripsi</div>
                </div>
            </div>
            <dl class="grid grid-cols-[110px_1fr] gap-y-1.5 text-[13.5px]">
                <dt class="text-slate-500">Mahasiswa</dt><dd class="font-semibold">{{ $s->mahasiswa->nama }} ({{ $s->mahasiswa->nim }})</dd>
                <dt class="text-slate-500">Judul</dt><dd>{{ $s->judul }}</dd>
                <dt class="text-slate-500">Jalur</dt><dd>{{ $s->jalur->label() }}</dd>
                <dt class="text-slate-500">Nilai akhir</dt><dd><span class="font-bold text-navy">{{ number_format((float) $s->nilai_akhir, 2, ',', '.') }}</span> · <span class="chip chip-navy">{{ $s->nilai_huruf }}</span></dd>
                <dt class="text-slate-500">Tanggal lulus</dt><dd>{{ $s->tgl_lulus?->translatedFormat('j F Y') }}</dd>
                <dt class="text-slate-500">Pembimbing</dt>
                <dd>@foreach ($s->pembimbingAktif as $pb)<div>{{ strtoupper($pb->peran) }}: {{ $pb->dosen->nama_lengkap }}</div>@endforeach</dd>
            </dl>
            <p class="text-[11.5px] text-slate-400 mt-4">Disahkan {{ $s->disahkan_at?->translatedFormat('j F Y, H:i') }} · kode {{ $s->kode_lulus }}</p>
        </div>
    </div>
</x-layout-publik>
