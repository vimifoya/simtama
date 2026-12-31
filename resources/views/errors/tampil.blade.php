{{-- Halaman galat sederhana (tanpa aset build) + tombol Laporkan masalah untuk akun yang masuk. --}}
@php
    try { $akun = auth()->check() && pengaturan('masalah.aktif'); } catch (\Throwable) { $akun = false; }
    $laporUrl = $akun ? route('laporan.masalah', ['baru' => 1, 'dari' => url()->current()]) : null;
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>{{ $judul }} · SIMTAMA</title>
    <style>
        *{box-sizing:border-box}body{margin:0;min-height:100vh;display:flex;align-items:center;justify-content:center;padding:24px;background:#f5f6fb;font-family:"Plus Jakarta Sans",system-ui,-apple-system,"Segoe UI",sans-serif;color:#1e2340}
        .kartu{max-width:440px;width:100%;background:#fff;border-radius:18px;box-shadow:0 10px 30px rgba(21,27,84,.08);border-top:4px solid #FFD100;padding:28px 24px;text-align:center}
        .kode{font-size:13px;font-weight:800;letter-spacing:.12em;color:#8a8fb3}h1{margin:6px 0 8px;font-size:21px;color:#151B54}p{margin:0 0 18px;font-size:14px;line-height:1.55;color:#4b5073}
        .aksi{display:flex;flex-wrap:wrap;gap:8px;justify-content:center}a{display:inline-flex;align-items:center;height:38px;padding:0 16px;border-radius:10px;font-size:14px;font-weight:600;text-decoration:none}
        .utama{background:#151B54;color:#fff}.lain{background:#fff;color:#151B54;box-shadow:inset 0 0 0 1px #d7dae8}.lapor{background:#fff8d6;color:#7a5b00;box-shadow:inset 0 0 0 1px #f1d36a}
    </style>
</head>
<body>
    <main class="kartu">
        <div class="kode">{{ $kode }}</div>
        <h1>{{ $judul }}</h1>
        <p>{{ $pesan }}</p>
        <div class="aksi">
            <a class="utama" href="{{ url('/dashboard') }}">Ke beranda</a>
            <a class="lain" href="javascript:history.back()">Kembali</a>
            @if ($laporUrl)<a class="lapor" href="{{ $laporUrl }}">Laporkan masalah</a>@endif
        </div>
    </main>
</body>
</html>
