<div class="grid gap-4 xl:grid-cols-[minmax(0,1fr)_minmax(0,1fr)] items-start">
    <div class="flex flex-col gap-4 min-w-0">
        @forelse ($dosen as $r)
            <x-kartu-dosen :dosen="$r['dosen']" :peran="$r['peran']" :tautan="$r['tautan']" wire:key="d{{ $r['dosen']->id }}" />
        @empty
            <div class="card"><x-kosong ikon="users" judul="Belum ada dosen" pesan="Dosen PA dan pembimbing skripsi akan tampil di sini." /></div>
        @endforelse
    </div>
    <section class="card">
        <div class="card-head"><span class="card-ikon !bg-gold-50 !text-gold-700 !ring-gold/30"><x-ikon n="megaphone" size="16" /></span><div class="card-title">Dari pembimbing</div></div>
        <ul class="divide-y divide-slate-100">
            @forelse ($pengumuman as $p)
                <li class="py-2.5" wire:key="p{{ $p->id }}">
                    <div class="text-[11.5px] text-slate-400">{{ $p->dosen->nama_lengkap }} · {{ $p->created_at->translatedFormat('j M Y') }}@if ($p->disematkan) · <span class="text-gold-700 font-semibold">Disematkan</span>@endif</div>
                    <div class="font-semibold text-slate-800 text-[13.5px]">{{ $p->judul }}</div>
                    <p class="text-[13px] text-slate-600 mt-0.5 whitespace-pre-line">{{ $p->isi }}</p>
                    @if ($p->lampiran)<a href="{{ route('berkas.show', $p->lampiran) }}" target="_blank" class="text-[12px] text-navy-500 hover:underline inline-flex items-center gap-1 mt-1"><x-ikon n="file" size="13" />{{ $p->lampiran->nama_asli ?? 'Lampiran' }}</a>@endif
                </li>
            @empty
                <li><x-kosong ikon="megaphone" judul="Belum ada pengumuman" class="!py-4" /></li>
            @endforelse
        </ul>
    </section>
</div>
