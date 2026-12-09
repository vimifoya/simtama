<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ isset($title) ? $title.' · ' : '' }}SIMTAMA</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700,800&display=swap" rel="stylesheet" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="font-sans">
@php($user = auth()->user())
@php($peranAktif = $user->peranAktif())
<div class="min-h-screen md:flex">
    {{-- Sidebar (desktop) / bar menu geser (ponsel) --}}
    <aside class="bg-navy text-navy-100 md:w-60 md:min-h-screen md:flex-none md:sticky md:top-0 md:h-screen md:overflow-y-auto border-t-[5px] border-gold">
        <div class="flex items-center gap-2 px-3 h-14">
            <a href="{{ route('dashboard') }}" class="flex items-center gap-2 text-white font-extrabold text-lg">
                <span class="w-8 h-8 rounded-lg bg-gold text-navy inline-flex items-center justify-center text-xs font-extrabold">ST</span>SIMTAMA
            </a>
            <form method="POST" action="{{ route('logout') }}" class="ml-auto md:hidden">@csrf
                <button class="btn btn-line btn-sm">Keluar</button>
            </form>
        </div>
        <nav class="flex md:flex-col gap-1 overflow-x-auto px-2 pb-2 md:pb-4" aria-label="Menu utama">
            @foreach (\App\Support\Menu::untuk($user) as $g)
                <div class="hidden md:block px-3 pt-3 pb-1 text-[11px] uppercase tracking-wider text-navy-100/70 font-bold">{{ $g['grup'] }}</div>
                @foreach ($g['item'] as $i)
                    <a href="{{ route($i['route']) }}" @class(['navlink', 'navlink-on' => request()->routeIs($i['aktif'])])>{{ $i['label'] }}</a>
                @endforeach
            @endforeach
            <div class="hidden md:block px-3 pt-3 pb-1 text-[11px] uppercase tracking-wider text-navy-100/70 font-bold">Akun</div>
            <a href="{{ route('profile.edit') }}" @class(['navlink', 'navlink-on' => request()->routeIs('profile.*')])>Profil & sandi</a>
            <a href="{{ route('beranda') }}" class="navlink">Beranda publik</a>
        </nav>
    </aside>

    <div class="flex-1 min-w-0">
        <header class="bg-white border-b border-[#E3E5F0] px-3 md:px-5 h-14 flex items-center gap-3">
            <h1 class="font-extrabold text-navy text-base md:text-lg truncate">{{ $title ?? ($header ?? '') }}</h1>
            <div class="ml-auto flex items-center gap-2 text-sm">
                @if ($user->getRoleNames()->count() > 1)
                    <form method="POST" action="{{ route('peran.ganti') }}">@csrf
                        <label class="sr-only" for="peran">Peran aktif</label>
                        <select id="peran" name="peran" onchange="this.form.submit()" class="field !py-1 !w-auto text-[13px]">
                            @foreach ($user->getRoleNames() as $r)
                                <option value="{{ $r }}" @selected($peranAktif?->value === $r)>{{ \App\Enums\Peran::from($r)->label() }}</option>
                            @endforeach
                        </select>
                    </form>
                @elseif ($peranAktif)
                    <span class="chip chip-navy">{{ $peranAktif->label() }}</span>
                @endif
                <span class="hidden sm:inline text-gray-700 font-semibold truncate max-w-[200px]">{{ $user->name }}</span>
                <form method="POST" action="{{ route('logout') }}" class="hidden md:block">@csrf
                    <button class="btn btn-ghost btn-sm">Keluar</button>
                </form>
            </div>
        </header>
        <main class="p-3 md:p-5">
            @if (session('status'))
                <div class="card !py-2 mb-3 border-green-200 bg-green-50 text-green-800 text-sm" role="status">{{ session('status') }}</div>
            @endif
            {{ $slot }}
        </main>
    </div>
</div>
@livewireScriptConfig
</body>
</html>
