@props(['title' => null])
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ? $title.' · ' : '' }}SIMTAMA · {{ pengaturan('prodi.nama') }} {{ pengaturan('prodi.universitas') }}</title>
    <meta name="description" content="Sistem Informasi Tugas Akhir Mahasiswa Program Studi {{ pengaturan('prodi.nama') }}, {{ pengaturan('prodi.fakultas') }}, {{ pengaturan('prodi.universitas') }}.">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700,800&display=swap" rel="stylesheet" />
    @vite(['resources/css/app.css'])
</head>
<body class="font-sans">
<div class="min-h-screen flex flex-col">
    <header class="bg-navy border-t-[5px] border-gold text-navy-100 sticky top-0 z-10">
        <div class="max-w-6xl mx-auto px-3 md:px-5 flex items-center gap-3 h-14">
            <a href="{{ route('beranda') }}" class="flex items-center gap-2 text-white font-extrabold text-lg">
                <span class="w-8 h-8 rounded-lg bg-gold text-navy inline-flex items-center justify-center text-xs font-extrabold">ST</span>SIMTAMA
            </a>
            <nav class="hidden md:flex gap-0.5 ml-3 text-sm font-semibold" aria-label="Bagian halaman">
                <a class="px-2.5 py-2 rounded-lg hover:bg-navy-700 hover:text-white" href="{{ route('beranda') }}#pengumuman">Pengumuman</a>
                <a class="px-2.5 py-2 rounded-lg hover:bg-navy-700 hover:text-white" href="{{ route('beranda') }}#alur">Alur skripsi</a>
                <a class="px-2.5 py-2 rounded-lg hover:bg-navy-700 hover:text-white" href="{{ route('beranda') }}#unduhan">Unduhan</a>
                <a class="px-2.5 py-2 rounded-lg hover:bg-navy-700 hover:text-white" href="{{ route('beranda') }}#jadwal">Jadwal ujian</a>
            </nav>
            @auth
                <a class="btn btn-gold ml-auto" href="{{ route('dashboard') }}">Buka SIMTAMA</a>
            @else
                <a class="btn btn-gold ml-auto" href="{{ route('login') }}">Masuk</a>
            @endauth
        </div>
    </header>

    {{ $slot }}

    <footer class="bg-navy-900 text-[#A9AFDB] text-[13px] mt-auto">
        <div class="max-w-6xl mx-auto px-3 md:px-5 py-4 flex gap-4 justify-between flex-wrap">
            <div>
                <strong class="text-white">Program Studi {{ pengaturan('prodi.nama') }}</strong><br>
                {{ pengaturan('prodi.fakultas') }}, {{ pengaturan('prodi.universitas') }}
                @if (pengaturan('prodi.email') || pengaturan('prodi.telepon'))
                    <br>{{ collect([pengaturan('prodi.email'), pengaturan('prodi.telepon')])->filter()->join(' · ') }}
                @endif
            </div>
            <div>Akun dibuat oleh Staf Prodi. Belum punya akun? Hubungi Staf Prodi.<br>
                <a href="{{ route('login') }}" class="text-gold">Masuk ke SIMTAMA</a></div>
        </div>
    </footer>
</div>
</body>
</html>
