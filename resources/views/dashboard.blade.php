<x-app-layout>
    <x-slot name="title">Beranda</x-slot>
    <div class="grid gap-3 lg:grid-cols-[minmax(0,1.5fr)_minmax(0,1fr)] items-start">
        <div class="flex flex-col gap-3">
            @if ($ringkasan)
                <div class="grid grid-cols-2 md:grid-cols-4 gap-2">
                    @foreach ($ringkasan as $label => $nilai)
                        <div class="card !py-2.5"><div class="muted !text-xs">{{ $label }}</div><div class="text-2xl font-extrabold text-navy">{{ $nilai }}</div></div>
                    @endforeach
                </div>
            @endif

            @if ($mahasiswa)
                <section class="card">
                    <h2 class="h2 !text-base mb-1.5">Data akademik</h2>
                    <dl class="grid grid-cols-[130px_1fr] gap-y-1 text-sm">
                        <dt class="muted">NIM</dt><dd class="font-semibold">{{ $mahasiswa->nim }}</dd>
                        <dt class="muted">Angkatan</dt><dd>{{ $mahasiswa->angkatan }}</dd>
                        <dt class="muted">Dosen PA</dt><dd>{{ $mahasiswa->dosenPa?->nama_lengkap ?? '-' }}</dd>
                        <dt class="muted">SKS lulus / IPK</dt><dd>{{ $mahasiswa->sks_lulus }} SKS / {{ $mahasiswa->ipk ?? '-' }}</dd>
                    </dl>
                    <p class="muted mt-2">SKS dan IPK diperbarui Staf Prodi dari transkrip. Pendaftaran Kompre, judul, dan seminar hadir pada tahap berikutnya.</p>
                </section>
            @endif

            <section class="card">
                <h2 class="h2 !text-base mb-1">Beban bimbingan dosen</h2>
                <p class="muted">Kartu ini akan menampilkan jumlah mahasiswa bimbingan (PU + PP) tiap dosen homebase terhadap batas {{ config('simtama.kuota_bimbingan_persen') }}% mahasiswa aktif, setelah modul judul & pembimbing aktif.</p>
            </section>
        </div>

        <div class="flex flex-col gap-3">
            <x-periode-card :periode="$periode" class="border border-[#E3E5F0]" />
            <section class="card">
                <h2 class="h2 !text-base mb-1">Pengumuman</h2>
                @forelse ($pengumuman as $p)
                    <a href="{{ route('pengumuman.show', $p) }}" class="block py-2 border-b border-[#F0F1F3] last:border-0">
                        <span class="muted !text-xs">{{ ($p->terbit_pada ?? $p->created_at)->translatedFormat('j M') }}</span>
                        <span class="block font-semibold text-sm hover:underline">{{ $p->judul }}</span>
                    </a>
                @empty
                    <p class="muted">Belum ada pengumuman.</p>
                @endforelse
            </section>
        </div>
    </div>
</x-app-layout>
