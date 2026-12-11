<x-layout-publik title="Verifikasi dokumen">
    <div class="max-w-xl mx-auto px-4 py-10">
        <div class="card">
            @php $sah = $p->status === 'disetujui'; @endphp
            <div class="flex items-center gap-3 mb-4">
                <span @class(['w-12 h-12 rounded-2xl flex items-center justify-center', 'bg-emerald-50 text-emerald-600' => $sah, 'bg-amber-50 text-amber-600' => ! $sah])><x-ikon :n="$sah ? 'check-circle' : 'alert'" size="24" /></span>
                <div>
                    <div class="text-lg font-extrabold text-navy">{{ $sah ? 'Dokumen sah' : 'Dokumen belum berlaku' }}</div>
                    <div class="muted">{{ \App\Models\PermohonanAcc::JENIS[$p->jenis] ?? $p->jenis }}</div>
                </div>
            </div>
            <dl class="grid grid-cols-[110px_1fr] gap-y-1.5 text-[13.5px]">
                <dt class="text-slate-500">Mahasiswa</dt><dd class="font-semibold">{{ $p->skripsi->mahasiswa->nama }} ({{ $p->skripsi->mahasiswa->nim }})</dd>
                <dt class="text-slate-500">Judul</dt><dd>{{ $p->jenis === 'ganti_judul' ? $p->data['judul_baru'] : $p->skripsi->judul }}</dd>
                @if ($p->jenis === 'pindah_jalur')<dt class="text-slate-500">Jalur</dt><dd>{{ \App\Enums\Jalur::from($p->data['jalur_lama'])->label() }} → {{ \App\Enums\Jalur::from($p->data['jalur_baru'])->label() }}</dd>@endif
                <dt class="text-slate-500">Status</dt><dd>{{ \App\Models\PermohonanAcc::STATUS[$p->status][0] }}{{ $p->selesai_at ? ' · '.$p->selesai_at->translatedFormat('j F Y') : '' }}</dd>
            </dl>
            <x-acc-status :p="$p" class="mt-4" />
            <p class="text-[11.5px] text-slate-400 mt-4">Kode {{ $p->kode }}</p>
        </div>
    </div>
</x-layout-publik>
