<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#060920">
    <title>Sedang pemeliharaan · SIMTAMA</title>
    <link rel="icon" href="/favicon.ico">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700,800&display=swap" rel="stylesheet" />
    @vite(['resources/css/app.css'])
</head>
<body class="font-sans bd-body">
<div class="relative min-h-screen overflow-hidden flex items-center justify-center px-4 pt-aman pb-aman">
    <div class="absolute inset-0 bd-kisi pointer-events-none"></div>
    <div class="bd-cahaya w-[520px] h-[520px] -top-40 -left-40 bg-navy-600/50"></div>
    <div class="bd-cahaya w-[420px] h-[420px] bottom-0 -right-32 bg-gold/[.12]"></div>
    <main class="relative max-w-md w-full text-center">
        <div class="mx-auto mb-5 w-fit"><x-logo /></div>
        <div class="mx-auto mb-4 w-14 h-14 rounded-2xl bg-gold/15 text-gold grid place-items-center"><x-ikon n="sliders" size="26" /></div>
        <h1 class="text-[24px] font-extrabold text-white">Sedang pemeliharaan</h1>
        <p class="mt-2 text-[14.5px] text-navy-100/80 leading-relaxed whitespace-pre-line">{{ $pesan }}</p>
        @if ($sampai)
            <p class="mt-4 inline-flex items-center gap-1.5 rounded-full bg-white/5 ring-1 ring-white/15 px-3 py-1.5 text-[13px] text-navy-100/90"><x-ikon n="clock" size="14" />Perkiraan selesai {{ $sampai->translatedFormat('l, j F Y H.i') }} WIB</p>
        @endif
        <div class="mt-6 flex justify-center gap-2">
            @if ($masuk)
                <form method="POST" action="{{ route('logout') }}">@csrf<button class="bd-btn-ghost inline-flex items-center gap-1.5 px-4 h-10 rounded-lg text-[13.5px] font-semibold text-white ring-1 ring-white/20 hover:bg-white/5"><x-ikon n="logout" size="15" />Keluar</button></form>
            @else
                <a href="{{ route('login') }}" class="inline-flex items-center gap-1.5 px-4 h-10 rounded-lg text-[13.5px] font-semibold text-white/80 ring-1 ring-white/20 hover:bg-white/5"><x-ikon n="log-in" size="15" />Masuk admin</a>
            @endif
        </div>
    </main>
</div>
</body>
</html>
