<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <x-meta-pwa />
    <meta name="theme-color" content="#151B54">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ isset($title) ? $title.' · ' : '' }}SIMTAMA</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700,800&display=swap" rel="stylesheet" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="font-sans">
@php
    $user = auth()->user();
    $peranAktif = $user->peranAktif();
    $belumDibaca = $user->unreadNotifications()->count();
    $menuUser = \App\Support\Menu::untuk($user);
    $nav = \App\Support\Navigasi::untuk($user, request()->route(), isset($title) ? strip_tags((string) $title) : '', $menuUser);
@endphp
<div x-data="{ laci: false }" @keydown.escape.window="laci = false" @buka-laci.window="laci = true" @tutup-laci.window="laci = false" class="min-h-screen lg:flex">

    {{-- Bar atas di HP --}}
    <div class="lg:hidden sticky top-0 z-30 bg-navy border-t-[3px] border-gold flex items-center gap-2 bar-aman px-3 shadow-lg shadow-navy/20" style="padding-left: max(0.75rem, env(safe-area-inset-left)); padding-right: max(0.75rem, env(safe-area-inset-right));">
        <button type="button" @click="laci = true" class="btn btn-line btn-icon !h-9 !w-9" aria-label="Buka menu"><x-ikon n="menu" /></button>
        <a href="{{ route('dashboard') }}"><x-logo /></a>
        <span class="ml-auto"></span>
        <button type="button" @click="Livewire.dispatch('asisten-buka')" class="btn btn-line btn-icon !h-9 !w-9" aria-label="Tanya SIMTAMA"><x-ikon n="sparkles" size="17" /></button>
        <x-tombol-pasang jenis="ikon-gelap" />
        <a href="{{ route('notifikasi.index') }}" wire:navigate data-tur="lonceng" class="relative btn btn-line btn-icon !h-9 !w-9" aria-label="Notifikasi{{ $belumDibaca ? ', '.$belumDibaca.' belum dibaca' : '' }}">
            <x-ikon n="bell" size="17" />
            @if ($belumDibaca)<span class="absolute -top-1 -right-1 min-w-[18px] h-[18px] px-1 rounded-full bg-gold text-navy text-[10.5px] font-extrabold flex items-center justify-center ring-2 ring-navy">{{ $belumDibaca > 9 ? '9+' : $belumDibaca }}</span>@endif
        </a>
        <a href="{{ route('profile.edit') }}" aria-label="Profil"><x-avatar :user="$user" :size="8" warna="bg-gold text-navy" class="ring-2 ring-gold/70" /></a>
    </div>

    {{-- Latar gelap laci --}}
    <div x-show="laci" x-transition.opacity @click="laci = false" x-cloak class="lg:hidden fixed inset-0 z-40 bg-navy-950/60 backdrop-blur-[2px]"></div>

    {{-- Sidebar / laci --}}
    <aside :class="laci ? 'translate-x-0' : '-translate-x-full'"
           class="fixed lg:sticky top-0 left-0 z-50 h-screen w-[264px] lg:w-60 shrink-0 -translate-x-full lg:translate-x-0 transition-transform duration-200 ease-out
                  bg-gradient-to-b from-navy via-navy to-navy-900 text-navy-100 flex flex-col border-t-[3px] border-gold overflow-hidden pt-aman pb-aman">
        <svg aria-hidden="true" viewBox="-160 -160 320 320" class="absolute -right-24 -bottom-24 w-72 h-72 opacity-[.06] pointer-events-none">
            <x-ornamen-kode :skala="1.6" tebal="12" />
        </svg>
        <div class="flex items-center h-16 px-4 shrink-0">
            <a href="{{ route('dashboard') }}"><x-logo /></a>
            <button type="button" @click="laci = false" class="lg:hidden ml-auto text-navy-100 hover:text-white" aria-label="Tutup menu"><x-ikon n="x" /></button>
        </div>

        <nav class="flex-1 overflow-y-auto scroll-halus px-3 pb-3 space-y-0.5 relative" aria-label="Menu utama" data-tur="menu">
            @php
                $lencana = \App\Support\Tugas::perMenu($user);
                $tutupMenu = (array) $user->preferensi('menu_tutup', []);
                $nLencana = fn ($i) => $lencana[rtrim((string) parse_url(route($i['route']), PHP_URL_PATH), '/')] ?? 0;
            @endphp
            <div x-data="{ tutup: @js(array_values($tutupMenu)), lipat(g) { this.tutup = this.tutup.includes(g) ? this.tutup.filter(x => x !== g) : [...this.tutup, g]; fetch('{{ route('preferensi.menu') }}', { method: 'POST', headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content }, body: JSON.stringify({ tutup: this.tutup }) }); } }">
            @foreach ($menuUser as $g)
                @php
                    $adaAktif = collect($g['item'])->contains(fn ($i) => request()->routeIs($i['aktif']) || $i['route'] === $nav['induk']);
                    $bisaLipat = $g['grup'] !== 'Utama';
                    $tertutup = $bisaLipat && ! $adaAktif && in_array($g['grup'], $tutupMenu, true);
                    $jumlahGrup = collect($g['item'])->sum($nLencana);
                @endphp
                @if ($bisaLipat)
                    <button type="button" @click="lipat(@js($g['grup']))" class="group/grup w-full flex items-center gap-1.5 px-3 pt-4 pb-1.5 text-[10.5px] uppercase tracking-[.1em] text-navy-300 hover:text-navy-100 font-bold text-left" :aria-expanded="!tutup.includes(@js($g['grup'])) || {{ $adaAktif ? 'true' : 'false' }}">
                        <span class="flex-1 truncate">{{ $g['grup'] }}</span>
                        @if ($jumlahGrup)<span x-show="tutup.includes(@js($g['grup'])) && ! {{ $adaAktif ? 'true' : 'false' }}" @style(['display: none' => ! $tertutup]) class="min-w-[18px] h-[18px] px-1 rounded-full bg-gold text-navy text-[10px] font-extrabold tabular-nums inline-flex items-center justify-center normal-case tracking-normal">{{ $jumlahGrup > 99 ? '99+' : $jumlahGrup }}</span>@endif
                        <x-ikon n="chevron-down" size="13" class="transition-transform opacity-60 group-hover/grup:opacity-100" ::class="tutup.includes({{ \Illuminate\Support\Js::from($g['grup']) }}) && ! {{ $adaAktif ? 'true' : 'false' }} && '-rotate-90'" />
                    </button>
                @else
                    <div class="px-3 pt-4 pb-1.5 text-[10.5px] uppercase tracking-[.1em] text-navy-300 font-bold">{{ $g['grup'] }}</div>
                @endif
                <div class="space-y-0.5" @if ($bisaLipat && ! $adaAktif) x-show="!tutup.includes(@js($g['grup']))" @endif @style(['display: none' => $tertutup])>
                @foreach ($g['item'] as $i)
                    <a href="{{ route($i['route']) }}" wire:navigate.hover data-tur="menu:{{ $i['route'] }}" @class(['navlink', 'navlink-on' => request()->routeIs($i['aktif']) || $i['route'] === $nav['induk']])>
                        <x-ikon :n="$i['ikon']" size="17" class="opacity-90" /><span class="flex-1 min-w-0 truncate">{{ $i['label'] }}</span>
                        @if ($n = $nLencana($i))
                            <span class="ml-auto min-w-[20px] h-5 px-1.5 rounded-full bg-gold text-navy text-[11px] font-extrabold tabular-nums inline-flex items-center justify-center" title="{{ $n }} perlu ditindaklanjuti">{{ $n > 99 ? '99+' : $n }}</span>
                        @endif
                    </a>
                @endforeach
                </div>
            @endforeach
            </div>
            <div class="px-3 pt-4 pb-1.5 text-[10.5px] uppercase tracking-[.1em] text-navy-300 font-bold">Lainnya</div>
            <a href="{{ route('panduan.index') }}" wire:navigate.hover data-tur="menu:panduan.index" @class(['navlink', 'navlink-on' => request()->routeIs('panduan.index') || $nav['induk'] === 'panduan.index'])><x-ikon n="help" size="17" class="opacity-90" />Pusat panduan</a>
            <a href="{{ route('panduan.alur') }}" wire:navigate.hover data-tur="menu:panduan.alur" @class(['navlink', 'navlink-on' => request()->routeIs('panduan.alur')])><x-ikon n="map" size="17" class="opacity-90" />Peta alur skripsi</a>
            <button type="button" @click="laci = false; Livewire.dispatch('asisten-buka')" class="navlink w-full text-left lg:hidden"><x-ikon n="sparkles" size="17" class="opacity-90" />Tanya SIMTAMA</button>
            <a href="{{ route('beranda') }}" class="navlink"><x-ikon n="globe" size="17" class="opacity-90" />Beranda publik</a>
        </nav>

        {{-- Kartu pengguna --}}
        <div class="relative m-3 mt-0 rounded-xl bg-white/[.06] ring-1 ring-white/10 p-2.5" x-data="{ buka: false }" data-tur="profil">
            <button type="button" @click="buka = !buka" class="w-full flex items-center gap-2.5 text-left">
                <x-avatar :user="$user" :size="9" class="ring-2 ring-gold/60" />
                <span class="min-w-0 flex-1">
                    <span class="block text-[13px] font-semibold text-white truncate">{{ $user->name }}</span>
                    <span class="block text-[11.5px] text-navy-100/70 truncate">{{ $peranAktif?->label() }} · {{ $user->username }}</span>
                </span>
                <x-ikon n="chevron-down" size="16" class="text-navy-100/70 transition-transform" ::class="buka && 'rotate-180'" />
            </button>
            <div x-show="buka" x-collapse x-cloak class="pt-2 mt-2 border-t border-white/10 space-y-0.5">
                @if ($user->getRoleNames()->count() > 1)
                    <form method="POST" action="{{ route('peran.ganti') }}" class="px-1 pb-1">@csrf
                        <label for="peran" class="flex items-center gap-1.5 text-[11px] font-semibold text-navy-100/70 mb-1"><x-ikon n="switch" size="13" />Masuk sebagai</label>
                        <select id="peran" name="peran" onchange="this.form.submit()" class="w-full h-8 rounded-md border-0 bg-white/10 text-white text-[13px] ring-1 ring-inset ring-white/15 focus:ring-gold">
                            @foreach ($user->getRoleNames() as $r)
                                <option class="text-slate-800" value="{{ $r }}" @selected($peranAktif?->value === $r)>{{ \App\Enums\Peran::from($r)->label() }}</option>
                            @endforeach
                        </select>
                    </form>
                @endif
                <a href="{{ route('profile.edit') }}" @class(['navlink !h-8', 'navlink-on' => request()->routeIs('profile.*')])><x-ikon n="user" size="16" />Profil & kata sandi</a>
                <x-tombol-pasang jenis="menu" />
                @if (pengaturan('masalah.aktif') && ! request()->routeIs('laporan.masalah'))
                    <a href="{{ route('laporan.masalah', ['baru' => 1, 'dari' => request()->fullUrl()]) }}" class="navlink !h-8"><x-ikon n="alert" size="16" />Laporkan masalah</a>
                @endif
                <form method="POST" action="{{ route('logout') }}">@csrf
                    <button class="navlink !h-8 w-full hover:!text-rose-200"><x-ikon n="logout" size="16" />Keluar</button>
                </form>
            </div>
        </div>
    </aside>

    <div class="flex-1 min-w-0">
        @if (pengaturan('pemeliharaan.aktif'))
            <div class="bg-rose-600 text-white px-4 md:px-6 py-1.5 flex items-center gap-2 text-[12.5px] font-semibold">
                <x-ikon n="lock" size="14" /><span class="flex-1 min-w-0">Mode pemeliharaan aktif. Hanya admin yang bisa memakai SIMTAMA.</span>
                @can('kelola-pengaturan')<a href="{{ route('pengaturan.umum') }}" wire:navigate class="underline">Atur</a>@endcan
            </div>
        @endif
        @if (session('penyamar_id'))
            <div class="sticky top-bar-aman lg:top-0 z-30 bg-gold text-navy px-4 md:px-6 py-2 flex flex-wrap items-center gap-x-3 gap-y-1 text-[13px] font-semibold shadow">
                <x-ikon n="alert" size="16" />
                <span class="flex-1 min-w-0">Admin sedang masuk sebagai <b>{{ $user->name }}</b> ({{ $peranAktif?->label() }}). Semua tindakan tercatat atas nama akun ini.</span>
                <form method="POST" action="{{ route('masuk-sebagai.kembali') }}">@csrf<button class="btn btn-sm !bg-navy !text-white">Kembali ke admin</button></form>
            </div>
        @endif
        <header class="px-aman-isi pt-4 lg:pt-6 pb-1 flex items-start gap-3">
            @if ($nav['kembali'])
                <a href="{{ $nav['kembali']['url'] }}" wire:navigate data-kembali data-tur="kembali"
                   class="shrink-0 mt-0.5 w-10 h-10 rounded-full bg-white ring-1 ring-slate-200 shadow-sm text-navy flex items-center justify-center hover:bg-navy hover:text-white hover:ring-navy transition"
                   aria-label="Kembali ke {{ $nav['kembali']['label'] }}" title="Kembali ke {{ $nav['kembali']['label'] }}"><x-ikon n="arrow-left" size="18" /></a>
            @endif
            <div class="min-w-0 flex-1">
                <p @class(['eyebrow', 'lg:hidden' => $nav['jejak']])>{{ pengaturan('prodi.nama') }} · {{ $peranAktif?->label() }}</p>
                @if ($nav['jejak'])
                    <nav aria-label="Jejak halaman" class="hidden lg:flex items-center flex-wrap gap-x-1 eyebrow">
                        @foreach ($nav['jejak'] as $j)
                            @if (! $loop->first)<x-ikon n="chevron-right" size="12" class="text-slate-300" />@endif
                            @if ($j['url'])
                                <a href="{{ $j['url'] }}" wire:navigate class="hover:text-navy hover:underline underline-offset-2">{{ $j['label'] }}</a>
                            @else
                                <span @class(['text-navy-600' => $loop->last, 'truncate max-w-[22rem]' => $loop->last])>{{ $j['label'] }}</span>
                            @endif
                        @endforeach
                    </nav>
                @endif
                <h1 class="text-xl md:text-2xl font-extrabold text-navy tracking-tight mt-0.5" data-tur="judul">{{ $title ?? '' }}</h1>
            </div>
            <div class="hidden lg:block mt-1"><x-tombol-pasang jenis="ikon" /></div>
            <x-panel-bantuan :judul="isset($title) ? (string) $title : ''" />
            <a href="{{ route('notifikasi.index') }}" wire:navigate data-tur="lonceng" class="hidden lg:inline-flex relative btn btn-ghost btn-icon !h-9 !w-9 !rounded-full mt-1" aria-label="Notifikasi{{ $belumDibaca ? ', '.$belumDibaca.' belum dibaca' : '' }}">
                <x-ikon n="bell" size="17" />
                @if ($belumDibaca)<span class="absolute -top-1 -right-1 min-w-[18px] h-[18px] px-1 rounded-full bg-gold text-navy text-[10.5px] font-extrabold flex items-center justify-center ring-2 ring-white">{{ $belumDibaca > 9 ? '9+' : $belumDibaca }}</span>@endif
            </a>
        </header>
        <main class="py-3 pb-[calc(2.5rem+env(safe-area-inset-bottom))] lg:pb-24 px-aman-isi">
            {{ $slot }}
        </main>
    </div>
</div>
<x-toast />
<livewire:asisten :aplikasi="true" />
<x-petunjuk-pasang />
{{-- Perbesar foto: elemen apa pun memanggil $dispatch('lihat-foto', { src, nama }). --}}
<div x-data="{ src: null, nama: '' }" @lihat-foto.window="src = $event.detail.src; nama = $event.detail.nama" @keydown.escape.window="src = null"
     x-show="src" x-transition.opacity x-cloak @click="src = null"
     class="fixed inset-0 z-[60] bg-navy-950/80 backdrop-blur-sm flex flex-col items-center justify-center p-4 pt-aman pb-aman cursor-zoom-out">
    <img :src="src" :alt="'Foto ' + nama" class="w-[min(78vh,92vw)] aspect-square object-cover rounded-2xl ring-4 ring-white/90 shadow-2xl">
    <p class="mt-3 text-white font-bold text-lg text-center" x-text="nama"></p>
</div>
<div id="tur-auto" hidden data-url="{{ url('/tur') }}" data-kunci="{{ request()->routeIs('dashboard') ? \App\Support\Tur::otomatis($user) : '' }}"></div>
@livewireScriptConfig
</body>
</html>
