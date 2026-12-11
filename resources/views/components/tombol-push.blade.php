{{-- Tombol opt-in push notification per perangkat (status diatur resources/js/push.js). mode: sembunyi (sembunyi bila tidak didukung) | semua. --}}
@props(['mode' => 'sembunyi'])
<div data-push-wrap="{{ $mode }}" {{ $attributes->merge(['class' => 'hidden']) }}>
    <button type="button" data-push="aktifkan" data-push-tampil="mati" class="hidden btn btn-gold btn-sm"><x-ikon n="bell" size="14" />Aktifkan notifikasi di perangkat ini</button>
    <span data-push-tampil="aktif" class="hidden inline-flex flex-wrap items-center gap-2">
        <span class="chip chip-ok"><x-ikon n="check" size="12" />Notifikasi aktif di perangkat ini</span>
        <button type="button" data-push="matikan" class="btn btn-ghost btn-sm">Matikan</button>
    </span>
    <span data-push-tampil="diblokir" class="hidden text-[12.5px] text-slate-500">Notifikasi diblokir di browser ini. Izinkan lewat pengaturan situs, lalu muat ulang halaman.</span>
    <span data-push-tampil="tidak" class="hidden text-[12.5px] text-slate-500">Browser ini belum mendukung notifikasi. Di iPhone, tambahkan SIMTAMA ke layar utama terlebih dahulu.</span>
</div>
