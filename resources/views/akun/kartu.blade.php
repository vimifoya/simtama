<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Kartu akun SIMTAMA</title>
    @vite(['resources/css/app.css'])
    <style>
        @page { size: A4; margin: 10mm; }
        @media print { .no-print { display: none !important; } body { background: #fff !important; } }
        .kartu { break-inside: avoid; }
    </style>
</head>
<body class="font-sans bg-slate-100 text-slate-800">
<div class="max-w-5xl mx-auto p-4">
    <div class="no-print card mb-4 flex flex-wrap items-center gap-2">
        <div class="flex-1 min-w-[220px]">
            <div class="font-bold text-navy">{{ count($daftar) }} kartu akun</div>
            <div class="muted text-[13px]">Cetak lalu potong per kartu, atau unduh CSV untuk dibagikan lewat grup kelas. Sandi hanya tersimpan di sesi Anda; hapus setelah selesai.</div>
        </div>
        <a href="{{ route('akun.index') }}" class="btn btn-ghost">Kembali</a>
        <a href="{{ route('akun.kartu.csv') }}" class="btn"><x-ikon n="download" size="15" />Unduh CSV</a>
        <button onclick="window.print()" class="btn btn-gold"><x-ikon n="printer" size="15" />Cetak</button>
        <form method="POST" action="{{ route('akun.kartu.hapus') }}">@csrf<button class="btn btn-danger" onclick="return confirm('Hapus daftar sandi dari sesi?')">Selesai & hapus</button></form>
    </div>

    @if (! $daftar)
        <div class="card text-center muted">Belum ada sandi sementara baru. Impor data master atau buat sandi massal di halaman Akun.</div>
    @else
        <div class="grid grid-cols-1 sm:grid-cols-2 print:grid-cols-2 gap-3">
            @foreach ($daftar as $r)
                <div class="kartu bg-white rounded-xl border border-dashed border-slate-400 p-4">
                    <div class="flex items-center gap-2 pb-2 mb-2 border-b border-slate-200">
                        @if (file_exists(public_path('img/logo-unib.png')))<img src="{{ asset('img/logo-unib.png') }}" class="w-8 h-8" alt="">@endif
                        <div class="leading-tight"><div class="font-extrabold text-navy text-[14px]">Akun SIMTAMA</div><div class="text-[11px] text-slate-500">Prodi {{ pengaturan('prodi.nama') }} · {{ pengaturan('prodi.universitas') }}</div></div>
                    </div>
                    <div class="text-[14px] font-bold text-slate-900">{{ $r['nama'] }}</div>
                    <div class="text-[11.5px] text-slate-500 mb-2">{{ $r['peran'] }}</div>
                    <table class="text-[13px] w-full">
                        <tr><td class="text-slate-500 w-32 py-0.5">Alamat</td><td class="font-mono">{{ route('login') }}</td></tr>
                        <tr><td class="text-slate-500 py-0.5">Nama pengguna</td><td class="font-mono font-bold">{{ $r['username'] }}</td></tr>
                        <tr><td class="text-slate-500 py-0.5">Sandi sementara</td><td @class(['font-bold', 'font-mono tracking-wider' => $r['sandi'] !== \App\Support\SandiReset::KETERANGAN])>{{ $r['sandi'] }}</td></tr>
                    </table>
                    <p class="text-[11px] text-slate-500 mt-2">Setelah masuk pertama kali Anda wajib mengganti sandi.@if ($r['sandi'] === \App\Support\SandiReset::KETERANGAN) Sandi ini berlaku {{ pengaturan('akun.sandi_sementara_hari') }} hari.@endif Jangan bagikan kartu ini.</p>
                </div>
            @endforeach
        </div>
    @endif
</div>
</body>
</html>
