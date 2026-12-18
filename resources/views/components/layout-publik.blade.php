@props(['title' => null, 'gelap' => false])
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <x-meta-pwa />
    <title>{{ $title ? $title.' · ' : '' }}SIMTAMA · {{ pengaturan('prodi.nama') }} {{ pengaturan('prodi.universitas') }}</title>
    <meta name="description" content="Sistem Informasi Tugas Akhir Mahasiswa Program Studi {{ pengaturan('prodi.nama') }}, {{ pengaturan('prodi.fakultas') }}, {{ pengaturan('prodi.universitas') }}.">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700,800&display=swap" rel="stylesheet" />
    @vite(['resources/css/app.css', 'resources/js/pasang.js'])
    @livewireStyles
</head>
<body @class(['font-sans px-aman', 'bd-body' => $gelap])>
<div class="min-h-screen flex flex-col">
    <header @class([
        'text-navy-100 sticky top-0 z-30 pt-aman',
        'bg-navy/95 backdrop-blur border-t-[4px] border-gold shadow-lg shadow-navy/10' => ! $gelap,
        'bd-kepala' => $gelap,
    ])>
        <div class="max-w-6xl mx-auto px-4 md:px-6 flex items-center gap-3 h-16">
            <a href="{{ route('beranda') }}"><x-logo /></a>
            <nav class="hidden md:flex gap-0.5 ml-4 text-[13.5px] font-semibold" aria-label="Bagian halaman">
                @foreach (['pengumuman' => 'Pengumuman', 'jadwal' => 'Jadwal ujian', 'tawaran' => 'Judul tawaran', 'arsip' => 'Arsip', 'unduhan' => 'Unduhan', 'alur' => 'Alur skripsi'] as $id => $label)
                    <a class="px-3 py-2 rounded-lg text-navy-100/85 hover:bg-white/[.07] hover:text-white" href="{{ route('beranda') }}#{{ $id }}">{{ $label }}</a>
                @endforeach
            </nav>
            <div class="ml-auto flex items-center gap-2">
            <x-tombol-pasang jenis="ikon-gelap" />
            @auth
                <a class="btn btn-gold" href="{{ route('dashboard') }}">Buka SIMTAMA <x-ikon n="arrow-right" size="15" /></a>
            @else
                <a class="btn btn-gold" href="{{ route('login') }}"><x-ikon n="user" size="15" />Masuk</a>
            @endauth
            </div>
        </div>
        @if ($gelap)
            <nav class="md:hidden flex gap-1.5 overflow-x-auto px-4 pb-2.5 -mt-1 text-[12.5px] font-semibold bd-tanpa-scrollbar" aria-label="Bagian halaman">
                @foreach (['pengumuman' => 'Pengumuman', 'jadwal' => 'Jadwal', 'tawaran' => 'Tawaran', 'arsip' => 'Arsip', 'unduhan' => 'Unduhan', 'alur' => 'Alur'] as $id => $label)
                    <a class="shrink-0 px-3 py-1.5 rounded-full bg-white/[.06] ring-1 ring-inset ring-white/10 text-navy-100/90" href="#{{ $id }}">{{ $label }}</a>
                @endforeach
            </nav>
        @endif
    </header>

    {{ $slot }}

    <footer class="relative bg-[#04061A] text-navy-100/70 text-[13px] mt-auto border-t border-white/[.06]">
        <div class="absolute inset-x-0 top-0 h-px bg-gradient-to-r from-transparent via-gold/70 to-transparent"></div>
        <div class="max-w-6xl mx-auto px-4 md:px-6 py-10 grid gap-8 sm:grid-cols-2 lg:grid-cols-[1.4fr_1fr_1fr] leading-relaxed">
            <div>
                <x-logo />
                <p class="mt-4 max-w-sm text-navy-100/60">Sistem Informasi Tugas Akhir Mahasiswa Program Studi {{ pengaturan('prodi.nama') }}, {{ pengaturan('prodi.fakultas') }}, {{ pengaturan('prodi.universitas') }}.</p>
            </div>
            <div>
                <p class="bd-label !text-gold/80 mb-3">Jelajahi</p>
                <ul class="space-y-1.5">
                    @foreach (['pengumuman' => 'Pengumuman', 'jadwal' => 'Jadwal ujian', 'tawaran' => 'Judul tawaran', 'arsip' => 'Arsip', 'unduhan' => 'Unduhan', 'alur' => 'Alur skripsi'] as $id => $label)
                        <li><a href="{{ route('beranda') }}#{{ $id }}" class="hover:text-white">{{ $label }}</a></li>
                    @endforeach
                </ul>
            </div>
            <div>
                <p class="bd-label !text-gold/80 mb-3">Kontak prodi</p>
                <ul class="space-y-2">
                    @if (pengaturan('prodi.alamat'))<li class="flex gap-2"><x-ikon n="map-pin" size="15" class="mt-0.5 text-navy-300 shrink-0" />{{ pengaturan('prodi.alamat') }}</li>@endif
                    @if (pengaturan('prodi.email'))<li class="flex gap-2"><x-ikon n="mail" size="15" class="mt-0.5 text-navy-300 shrink-0" /><a href="mailto:{{ pengaturan('prodi.email') }}" class="hover:text-white break-all">{{ pengaturan('prodi.email') }}</a></li>@endif
                    @if (pengaturan('prodi.telepon'))<li class="flex gap-2"><x-ikon n="phone" size="15" class="mt-0.5 text-navy-300 shrink-0" />{{ pengaturan('prodi.telepon') }}</li>@endif
                    @if ($ig = \App\Support\KontakProdi::instagram())<li class="flex gap-2"><x-ikon n="instagram" size="15" class="mt-0.5 text-navy-300 shrink-0" /><a href="{{ $ig[1] }}" target="_blank" rel="noopener" class="hover:text-white">{{ $ig[0] }}</a></li>@endif
                    @if ($web = \App\Support\KontakProdi::website())<li class="flex gap-2"><x-ikon n="globe" size="15" class="mt-0.5 text-navy-300 shrink-0" /><a href="{{ $web[1] }}" target="_blank" rel="noopener" class="hover:text-white break-all">{{ $web[0] }}</a></li>@endif
                    <li class="text-navy-100/60">Akun dibuat oleh Staf Prodi. Belum punya akun? Hubungi Staf Prodi.</li>
                </ul>
            </div>
        </div>
        <div class="border-t border-white/[.06]">
            <div class="max-w-6xl mx-auto px-4 md:px-6 py-4 flex gap-3 justify-between flex-wrap text-[12px] text-navy-300">
                <span>© {{ now()->year }} Program Studi {{ pengaturan('prodi.nama') }} · {{ pengaturan('prodi.universitas') }} · <a href="{{ route('privasi.kebijakan') }}" class="hover:text-white">Kebijakan privasi</a></span>
                <a href="{{ route('login') }}" class="inline-flex items-center gap-1 text-gold font-semibold hover:underline">Masuk ke SIMTAMA <x-ikon n="arrow-right" size="14" /></a>
            </div>
        </div>
    </footer>
</div>
@guest
    <livewire:asisten />
@endguest
<x-petunjuk-pasang />
@livewireScripts
</body>
</html>
