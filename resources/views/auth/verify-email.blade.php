<x-guest-layout>
    <h2 class="text-2xl font-extrabold text-navy tracking-tight">Verifikasi email</h2>
    <p class="muted mt-1 mb-5">Kami sudah mengirim tautan verifikasi ke emailmu. Belum menerima? Kirim ulang.</p>
    @if (session('status') == 'verification-link-sent')
        <p class="chip chip-ok mb-4">Tautan baru sudah dikirim.</p>
    @endif
    <div class="flex items-center justify-between gap-2">
        <form method="POST" action="{{ route('verification.send') }}">@csrf<button class="btn">Kirim ulang</button></form>
        <form method="POST" action="{{ route('logout') }}">@csrf<button class="text-[13px] text-slate-500 hover:text-navy underline">Keluar</button></form>
    </div>
</x-guest-layout>
