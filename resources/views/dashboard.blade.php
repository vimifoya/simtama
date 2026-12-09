<x-app-layout>
    <x-slot name="title">Halo, {{ \Illuminate\Support\Str::of(auth()->user()->name)->explode(' ')->first() }}</x-slot>
        @if ($ringkasan)
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 mb-4">
                @foreach ($ringkasan as [$label, $nilai, $ikon, $warna])
                    <div class="stat">
                        <span class="stat-ikon {{ $warna }}"><x-ikon :n="$ikon" size="19" /></span>
                        <div class="min-w-0">
                            <div class="text-[22px] font-extrabold text-navy leading-none tabular-nums">{{ number_format($nilai, 0, ',', '.') }}</div>
                            <div class="text-[12px] text-slate-500 mt-1 leading-tight">{{ $label }}</div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    <div class="grid gap-4 xl:grid-cols-[minmax(0,1.6fr)_minmax(0,1fr)] items-start">
        <div class="flex flex-col gap-4 min-w-0">

            @if ($mahasiswa)
                <section class="card relative overflow-hidden">
                    <div class="card-head">
                        <span class="card-ikon"><x-ikon n="graduation" size="16" /></span>
                        <div><div class="card-title">Data akademik</div><div class="card-sub">Diperbarui Staf Prodi dari transkrip</div></div>
                    </div>
                    <dl class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                        @foreach (['NIM' => $mahasiswa->nim, 'Angkatan' => $mahasiswa->angkatan, 'SKS lulus' => $mahasiswa->sks_lulus, 'IPK' => $mahasiswa->ipk ?? '-'] as $k => $v)
                            <div class="rounded-lg bg-slate-50 ring-1 ring-inset ring-slate-100 px-3 py-2">
                                <dt class="text-[11px] text-slate-500 font-semibold uppercase tracking-wide">{{ $k }}</dt>
                                <dd class="font-bold text-navy text-[15px] tabular-nums">{{ $v }}</dd>
                            </div>
                        @endforeach
                    </dl>
                    <p class="text-[13px] text-slate-600 mt-3 flex items-center gap-1.5"><x-ikon n="user" size="14" class="text-slate-400" />Dosen PA: <strong class="text-slate-800">{{ $mahasiswa->dosenPa?->nama_lengkap ?? 'belum ditetapkan' }}</strong></p>
                </section>
            @endif

            <section class="card">
                <div class="card-head">
                    <span class="card-ikon"><x-ikon n="users" size="16" /></span>
                    <div><div class="card-title">Beban bimbingan dosen</div><div class="card-sub">PU + PP terhadap batas {{ config('simtama.kuota_bimbingan_persen') }}% mahasiswa aktif</div></div>
                </div>
                <x-kosong ikon="users" judul="Segera hadir" pesan="Kartu ini terisi otomatis setelah modul judul dan penetapan pembimbing aktif." class="!py-5" />
            </section>
        </div>

        <div class="flex flex-col gap-4 min-w-0">
            <x-periode-card :periode="$periode" />
            <section class="card">
                <div class="card-head !mb-1">
                    <span class="card-ikon"><x-ikon n="megaphone" size="16" /></span>
                    <div class="card-title">Pengumuman terbaru</div>
                </div>
                <div class="divide-y divide-slate-100">
                    @forelse ($pengumuman as $p)
                        <a href="{{ route('pengumuman.show', $p) }}" class="group flex items-start gap-2 py-2.5 -mx-2 px-2 rounded-lg hover:bg-navy-50/50">
                            <span class="flex-1 min-w-0">
                                <span class="block text-[11.5px] text-slate-400">{{ ($p->terbit_pada ?? $p->created_at)->translatedFormat('j M Y') }}@if ($p->disematkan) · <span class="text-gold-700 font-semibold">Disematkan</span>@endif</span>
                                <span class="block font-semibold text-[13.5px] text-slate-800 leading-snug group-hover:text-navy-600">{{ $p->judul }}</span>
                            </span>
                            <x-ikon n="chevron-right" size="15" class="mt-3 text-slate-300 group-hover:text-navy-600" />
                        </a>
                    @empty
                        <x-kosong ikon="megaphone" judul="Belum ada pengumuman" class="!py-5" />
                    @endforelse
                </div>
            </section>
        </div>
    </div>
</x-app-layout>
