<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ $judul }} · SIMTAMA</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700,800&display=swap" rel="stylesheet" />
    @vite(['resources/css/app.css'])
</head>
<body class="font-sans h-full !bg-slate-800 flex flex-col">
    <header class="bg-navy text-navy-100 border-t-[3px] border-gold shrink-0">
        <div class="flex items-center gap-2 md:gap-3 px-3 md:px-4 h-14">
            @if ($kembali)
                <a href="{{ $kembali }}" onclick="if (history.length > 1) { history.back(); return false; }" class="btn btn-line btn-icon !h-9 !w-9 shrink-0" title="Kembali" aria-label="Kembali"><x-ikon n="arrow-left" size="17" /></a>
            @endif
            <span class="w-9 h-9 rounded-lg bg-white/10 text-gold flex items-center justify-center shrink-0"><x-ikon :n="$jenis === 'pdf' ? 'file' : 'eye'" size="17" /></span>
            <div class="min-w-0 flex-1">
                <h1 class="text-[14px] font-bold text-white truncate leading-tight">{{ $judul }}</h1>
                <p class="text-[11.5px] text-navy-100/70 truncate">{{ $berkas->nama_asli }} · {{ $berkas->ukuranTerbaca() }}</p>
            </div>
            <a href="{{ $urlTampil }}" target="_blank" rel="noopener" class="btn btn-line !h-9 shrink-0 hidden sm:inline-flex"><x-ikon n="globe" size="15" />Tab baru</a>
            <a href="{{ $urlUnduh }}" class="btn btn-gold !h-9 shrink-0"><x-ikon n="download" size="16" /><span class="hidden sm:inline">Unduh</span></a>
        </div>
    </header>

    <main class="flex-1 min-h-0 relative">
        @if ($jenis === 'pdf')
            <object id="pdf" data="{{ $urlTampil }}" type="application/pdf" class="absolute inset-0 w-full h-full">
                @include('berkas.partials.tanpa-pratinjau')
            </object>
            <div id="cadangan" class="hidden absolute inset-0">@include('berkas.partials.tanpa-pratinjau')</div>
            <script>
                // Browser HP umumnya tidak punya penampil PDF bawaan: tampilkan tombol buka/unduh.
                if (navigator.pdfViewerEnabled === false) {
                    document.getElementById('pdf').remove();
                    document.getElementById('cadangan').classList.remove('hidden');
                }
            </script>
        @else
            <div class="absolute inset-0 overflow-auto flex p-3 md:p-6 bg-[conic-gradient(#334155_25%,#1e293b_0_50%,#334155_0_75%,#1e293b_0)] bg-[length:24px_24px]">
                <img src="{{ $urlTampil }}" alt="{{ $berkas->nama_asli }}" class="m-auto max-w-full max-h-full object-contain rounded shadow-2xl cursor-zoom-in"
                     onclick="this.classList.toggle('max-w-full');this.classList.toggle('max-h-full');this.classList.toggle('cursor-zoom-in');this.classList.toggle('cursor-zoom-out')">
            </div>
        @endif
    </main>
</body>
</html>
