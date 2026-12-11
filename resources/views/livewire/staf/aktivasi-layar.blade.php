<div class="min-h-screen flex flex-col items-center justify-center gap-[2vh] p-[2.5vh] text-center" @if ($gambar) wire:poll.{{ min($detik, 20) }}s @endif>
    <div class="bg-navy rounded-2xl px-5 py-3 border-t-[3px] border-gold"><x-logo besar /></div>
    @if ($gambar)
        <img src="{{ $gambar }}" alt="QR pendaftaran akun" class="w-[min(60vh,88vw)] aspect-square rounded-2xl ring-1 ring-slate-200">
        <div>
            <p class="text-[clamp(1.5rem,4vh,3rem)] font-extrabold text-navy leading-tight">Pindai untuk daftar akun SIMTAMA</p>
            <p class="text-[clamp(1rem,2.3vh,1.6rem)] text-slate-500 mt-1">Siapkan NPM, {{ strtolower($label) }}, email aktif, dan foto wajah.</p>
        </div>
        <p class="text-[clamp(.9rem,1.8vh,1.2rem)] text-slate-400">Sudah mendaftar hari ini: <b class="text-navy tabular-nums">{{ $hariIni }}</b></p>
    @else
        <p class="text-2xl font-extrabold text-navy">Sesi pendaftaran belum dimulai</p>
    @endif
</div>
