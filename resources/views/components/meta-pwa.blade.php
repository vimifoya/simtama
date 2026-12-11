{{-- Aplikasi terpasang (PWA): manifest & ikon. --}}
<link rel="manifest" href="/manifest.webmanifest">
<link rel="icon" type="image/png" sizes="192x192" href="/img/ikon-192.png">
<link rel="apple-touch-icon" href="/img/apple-touch-icon.png">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
<meta name="apple-mobile-web-app-title" content="SIMTAMA">
@guest
    <script>if ('serviceWorker' in navigator) navigator.serviceWorker.register('/sw.js', { scope: '/' }).catch(() => {});</script>
@endguest
@auth
    @if ($kunciPush = app(\App\Support\KunciPush::class)->publik())<meta name="push-key" content="{{ $kunciPush }}">@endif
@endauth
