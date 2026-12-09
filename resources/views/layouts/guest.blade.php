<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Masuk · SIMTAMA</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700,800&display=swap" rel="stylesheet" />
    @vite(['resources/css/app.css'])
</head>
<body class="font-sans">
<div class="min-h-screen flex flex-col items-center justify-center px-3 py-6 bg-navy border-t-[5px] border-gold">
    <a href="{{ route('beranda') }}" class="flex items-center gap-2 text-white font-extrabold text-xl mb-4">
        <span class="w-9 h-9 rounded-lg bg-gold text-navy inline-flex items-center justify-center text-xs font-extrabold">ST</span>SIMTAMA
    </a>
    <div class="w-full max-w-sm card !p-5">
        {{ $slot }}
    </div>
    <p class="text-navy-100 text-[13px] mt-4 text-center">Akun dibuat oleh Staf Prodi. Belum punya akun? Hubungi Staf Prodi.</p>
</div>
</body>
</html>
