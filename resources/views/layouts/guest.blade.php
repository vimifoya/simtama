<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#151B54">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Masuk · SIMTAMA</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700,800&display=swap" rel="stylesheet" />
    @vite(['resources/css/app.css'])
</head>
<body class="font-sans">
<div class="min-h-screen lg:grid lg:grid-cols-[1.1fr_1fr]">
    <section class="relative overflow-hidden bg-gradient-to-br from-navy via-navy to-navy-900 text-navy-100 border-t-[4px] border-gold px-6 py-8 lg:p-12 flex flex-col">
        <svg aria-hidden="true" viewBox="-160 -160 320 320" class="absolute -right-32 -top-28 w-[420px] h-[420px] opacity-[.12] pointer-events-none">
            @for ($i = 0; $i < 17; $i++)
                @php($a = $i / 17 * M_PI * 2)
                <line x1="{{ round(cos($a) * 64) }}" y1="{{ round(sin($a) * 64) }}" x2="{{ round(cos($a) * 150) }}" y2="{{ round(sin($a) * 150) }}" stroke="#FFD100" stroke-width="6" stroke-linecap="round"/>
            @endfor
            <circle r="46" fill="#FFD100"/>
        </svg>
        <a href="{{ route('beranda') }}" class="relative"><x-logo besar /></a>
        <div class="relative mt-8 lg:mt-auto lg:mb-auto max-w-md">
            <p class="text-gold text-xs font-bold uppercase tracking-[.12em]">Program Studi {{ pengaturan('prodi.nama') }}</p>
            <h1 class="text-white text-2xl lg:text-4xl font-extrabold leading-tight tracking-tight mt-2">Tugas akhir, dari judul sampai sidang, dalam satu tempat.</h1>
            <ul class="hidden lg:block mt-6 space-y-2.5 text-[14px]">
                @foreach (['Daftar Kompre, Sempro, Semhas, dan Sidang secara daring', 'Log bimbingan & persetujuan dosen tercatat rapi', 'Pengumuman dan jadwal ujian langsung ke akunmu'] as $b)
                    <li class="flex items-center gap-2.5"><span class="w-5 h-5 rounded-full bg-gold/15 text-gold flex items-center justify-center"><x-ikon n="check" size="13" stroke="3" /></span>{{ $b }}</li>
                @endforeach
            </ul>
        </div>
        <p class="relative hidden lg:block text-xs text-navy-100/60">{{ pengaturan('prodi.fakultas') }}, {{ pengaturan('prodi.universitas') }}</p>
    </section>

    <section class="flex items-start lg:items-center justify-center px-4 py-6 lg:p-12 -mt-4 lg:mt-0">
        <div class="w-full max-w-sm">
            <div class="card !p-6 lg:!p-7 lg:shadow-none lg:ring-0 lg:bg-transparent">
                {{ $slot }}
            </div>
            <p class="text-slate-500 text-[12.5px] mt-4 text-center">Akun dibuat oleh Staf Prodi. Belum punya akun? Hubungi Staf Prodi.</p>
        </div>
    </section>
</div>
</body>
</html>
