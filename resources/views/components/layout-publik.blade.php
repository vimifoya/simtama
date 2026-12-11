@props(['title' => null, 'gelap' => false])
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
<body @class(['font-sans', 'bd-body' => $gelap])>
<div class="min-h-screen flex flex-col">
    <header @class([
        'text-navy-100 sticky top-0 z-30',
        'bg-navy/95 backdrop-blur border-t-[4px] border-gold shadow-lg shadow-navy/10' => ! $gelap,
        'bd-kepala' => $gelap,
    ])>
        <div class="max-w-6xl mx-auto px-4 md:px-6 flex items-center gap-3 h-16">
            <a href="{{ route('beranda') }}"><x-logo /></a>
            <nav class="hidden md:flex gap-0.5 ml-4 text-[13.5px] font-semibold" aria-label="Bagian halaman">
                @foreach (['pengumuman' => 'Pengumuman', 'alur' => 'Alur skripsi', 'unduhan' => 'Unduhan', 'jadwal' => 'Jadwal ujian'] as $id => $label)
                    <a class="px-3 py-2 rounded-lg text-navy-100/85 hover:bg-white/[.07] hover:text-white" href="{{ route('beranda') }}#{{ $id }}">{{ $label }}</a>
                @endforeach
            </nav>
            @auth
                <a class="btn btn-gold ml-auto" href="{{ route('dashboard') }}">Buka SIMTAMA <x-ikon n="arrow-right" size="15" /></a>
            @else
                <a class="btn btn-gold ml-auto" href="{{ route('login') }}"><x-ikon n="user" size="15" />Masuk</a>
            @endauth
        </div>
        @if ($gelap)
            <nav class="md:hidden flex gap-1.5 overflow-x-auto px-4 pb-2.5 -mt-1 text-[12.5px] font-semibold bd-tanpa-scrollbar" aria-label="Bagian halaman">
                @foreach (['pengumuman' => 'Pengumuman', 'jadwal' => 'Jadwal', 'unduhan' => 'Unduhan', 'alur' => 'Alur'] as $id => $label)
                    <a class="shrink-0 px-3 py-1.5 rounded-full bg-white/[.06] ring-1 ring-inset ring-white/10 text-navy-100/90" href="#{{ $id }}">{{ $label }}</a>
                @endforeach
            </nav>
        @endif
    </header>

    {{ $slot }}

    <footer class="bg-navy-950 text-navy-100/70 text-[13px] mt-auto border-t-2 border-gold/80">
        <div class="max-w-6xl mx-auto px-4 md:px-6 py-6 flex gap-6 justify-between flex-wrap leading-relaxed">
            <div>
                <strong class="text-white">Program Studi {{ pengaturan('prodi.nama') }}</strong><br>
                {{ pengaturan('prodi.fakultas') }}, {{ pengaturan('prodi.universitas') }}
                @if (pengaturan('prodi.email') || pengaturan('prodi.telepon'))
                    <br>{{ collect([pengaturan('prodi.email'), pengaturan('prodi.telepon')])->filter()->join(' · ') }}
                @endif
            </div>
            <div>Akun dibuat oleh Staf Prodi. Belum punya akun? Hubungi Staf Prodi.<br>
                <a href="{{ route('login') }}" class="inline-flex items-center gap-1 text-gold font-semibold hover:underline">Masuk ke SIMTAMA <x-ikon n="arrow-right" size="14" /></a></div>
        </div>
    </footer>
</div>
</body>
</html>
