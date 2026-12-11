<div class="max-w-md mx-auto w-full">
    <section class="card text-center !py-6">
        <span @class(['w-14 h-14 rounded-2xl mx-auto flex items-center justify-center', 'bg-emerald-500 text-white' => $tercatat, 'bg-navy text-gold' => ! $tercatat && $kodeSah, 'bg-slate-100 text-slate-400' => ! $tercatat && ! $kodeSah])>
            <x-ikon :n="$tercatat ? 'check' : ($kodeSah ? 'user-check' : 'clock')" size="26" />
        </span>
        <div class="eyebrow mt-3">{{ $u->judulLengkap() }}</div>
        <h2 class="text-[16px] font-extrabold text-navy leading-snug mt-1">{{ $u->judul }}</h2>
        <p class="text-[12.5px] text-slate-500 mt-1">{{ $u->skripsi->mahasiswa->nama }} · {{ $u->jadwal_mulai?->translatedFormat('l, j F Y · H:i') }} · {{ $u->ruang }}</p>

        <div class="mt-5">
            @if ($tercatat)
                <p class="text-[15px] font-bold text-emerald-700">Kehadiran Anda sudah tercatat.</p>
                <p class="text-[12.5px] text-slate-500 mt-1">{{ auth()->user()->mahasiswa?->nama }} · {{ auth()->user()->mahasiswa?->nim }}</p>
            @elseif ($bukanMahasiswa)
                <p class="text-[13px] text-slate-600">Absen QR hanya untuk akun mahasiswa.</p>
            @elseif ($kodeSah)
                <button wire:click="hadir" class="btn btn-gold w-full !h-12 !text-[15px]" wire:loading.attr="disabled"><x-ikon n="check" size="18" />Saya hadir</button>
                <p class="text-[12px] text-slate-500 mt-2">Tercatat atas nama <strong>{{ auth()->user()->mahasiswa->nama }}</strong> ({{ auth()->user()->mahasiswa->nim }}).</p>
            @else
                <p class="text-[14px] font-bold text-slate-700">Kode QR sudah kedaluwarsa atau absen QR ditutup.</p>
                <p class="text-[12.5px] text-slate-500 mt-1">Pindai ulang QR yang tampil di layar ruangan, atau minta staf mencatat NPM Anda.</p>
            @endif
            @error('hadir')<p class="err mt-2">{{ $message }}</p>@enderror
            @error('nim')<p class="err mt-2">{{ $message }}</p>@enderror
        </div>
    </section>
</div>
