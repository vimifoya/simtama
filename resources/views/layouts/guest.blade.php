<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#060920">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Masuk · SIMTAMA</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700,800&display=swap" rel="stylesheet" />
    @vite(['resources/css/app.css'])
</head>
{{-- Tema gelap yang sama dengan beranda publik (kelas bd-* di app.css). --}}
<body class="font-sans bd-body">
<div class="relative min-h-screen overflow-hidden">
    <div class="absolute inset-0 bd-kisi pointer-events-none"></div>
    <div class="bd-cahaya w-[520px] h-[520px] -top-40 -left-40 bg-navy-600/50"></div>
    <div class="bd-cahaya w-[420px] h-[420px] bottom-0 -right-32 bg-gold/[.12]"></div>
    <div class="absolute inset-x-0 top-0 h-[2px] bg-gradient-to-r from-transparent via-gold to-transparent opacity-80"></div>

    <div class="relative min-h-screen max-w-6xl mx-auto px-4 md:px-6 py-6 lg:py-10 flex flex-col">
        <header class="flex items-center gap-3">
            <a href="{{ route('beranda') }}"><x-logo /></a>
            <a href="{{ route('beranda') }}" class="ml-auto inline-flex items-center gap-1.5 text-[13px] font-semibold text-navy-100/75 hover:text-white"><x-ikon n="arrow-left" size="14" /><span class="hidden sm:inline">Kembali ke </span>beranda</a>
        </header>

        <main class="flex-1 grid gap-8 lg:grid-cols-[minmax(0,1.1fr)_minmax(0,420px)] items-center py-8 lg:py-0">
            <section class="relative hidden lg:block">
                <svg aria-hidden="true" viewBox="-200 -200 400 400" class="absolute -left-24 -top-40 w-[520px] h-[520px] opacity-[.18] pointer-events-none">
                    <g class="bd-putar">
                        <circle r="190" fill="none" stroke="#7C86C9" stroke-width=".8" stroke-dasharray="2 9"/>
                        <circle r="150" fill="none" stroke="#FFD100" stroke-width=".8" stroke-dasharray="60 14 4 14"/>
                        <circle cx="150" cy="0" r="4" fill="#FFD100"/>
                    </g>
                    <g class="bd-putar-balik">
                        @for ($i = 0; $i < 17; $i++)
                            @php($a = $i / 17 * M_PI * 2)
                            <line x1="{{ round(cos($a) * 58) }}" y1="{{ round(sin($a) * 58) }}" x2="{{ round(cos($a) * 96) }}" y2="{{ round(sin($a) * 96) }}" stroke="#FFD100" stroke-width="3" stroke-linecap="round" opacity=".7"/>
                        @endfor
                    </g>
                </svg>
                <div class="relative max-w-lg">
                    <p class="inline-flex items-center gap-2 text-[11px] font-bold text-gold tracking-[.14em] uppercase bg-gold/[.07] ring-1 ring-inset ring-gold/25 rounded-full pl-2 pr-3 py-1">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 text-emerald-400 bd-denyut"></span>
                        Prodi {{ pengaturan('prodi.nama') }} · {{ pengaturan('prodi.universitas') }}
                    </p>
                    <h1 class="mt-5 text-[40px] leading-[1.05] font-extrabold text-white tracking-[-.03em]">
                        Tugas akhir, dari <span class="bd-teks-emas">judul sampai sidang</span>, dalam satu tempat.
                    </h1>
                    <ul class="mt-6 space-y-2.5 text-[14px] text-navy-100/80">
                        @foreach (['Daftar Kompre, Sempro, Semhas, dan Sidang secara daring', 'Log bimbingan & persetujuan dosen tercatat rapi', 'Pengumuman dan jadwal ujian langsung ke akunmu'] as $b)
                            <li class="flex items-center gap-2.5"><span class="w-5 h-5 rounded-full bg-gold/15 text-gold flex items-center justify-center ring-1 ring-inset ring-gold/25"><x-ikon n="check" size="13" stroke="3" /></span>{{ $b }}</li>
                        @endforeach
                    </ul>
                </div>
            </section>

            <section class="w-full max-w-[420px] mx-auto lg:mx-0">
                <div class="bd-kaca p-1.5">
                    <div class="bd-form rounded-[14px] bg-[#0A0F33]/80 ring-1 ring-inset ring-white/[.06] p-6 sm:p-7">
                        {{ $slot }}
                    </div>
                </div>
                <p class="text-navy-100/60 text-[12.5px] mt-4 text-center">Akun dibuat oleh Staf Prodi. Belum punya akun? Hubungi Staf Prodi.</p>
            </section>
        </main>

        <p class="text-[12px] text-navy-100/45 text-center lg:text-left">{{ pengaturan('prodi.fakultas') }}, {{ pengaturan('prodi.universitas') }}</p>
    </div>
</div>
</body>
</html>
