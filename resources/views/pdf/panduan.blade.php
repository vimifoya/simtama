@php($latin = fn ($t) => strtr((string) $t, ['≤' => '<=', '≥' => '>=', '→' => '->', '✓' => 'v', '✗' => 'x', '…' => '...']))
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $judul }}</title>
    @include('pdf.partials.gaya')
    <style>
        h2 { font-size: 12.5pt; font-weight: bold; margin: 18px 0 2px; }
        .ringkas { font-style: italic; margin: 0 0 6px; }
        .isi p { margin: 4px 0; text-align: justify; }
        .isi ol, .isi ul { margin: 4px 0 4px 22px; padding: 0; }
        .isi li { margin: 2px 0; }
        .isi h3 { font-size: 12pt; margin: 10px 0 2px; }
        .panduan-gambar { margin: 8px 0; text-align: center; }
        .panduan-gambar img { max-width: 15cm; max-height: 11cm; border: 1px solid #999; }
        .artikel { page-break-inside: auto; }
        .peran { font-size: 9.5pt; }
    </style>
</head>
<body>
    @include('pdf.partials.kop')
    <h1>{{ $latin($judul) }}</h1>
    <div class="sub">Dicetak {{ now()->translatedFormat('j F Y') }}</div>

    @foreach ($daftar as $p)
        <div class="artikel">
            <h2>{{ $loop->iteration }}. {{ $latin($p->judul) }}</h2>
            <div class="peran">Untuk: {{ $p->labelPeran() }}</div>
            @if ($p->ringkasan)<p class="ringkas">{{ $latin(\App\Models\Faq::isiAngka($p->ringkasan)) }}</p>@endif
            <div class="isi">{!! $latin($p->isiHtml(fn ($b) => $gambar($b))) !!}</div>
        </div>
    @endforeach
</body>
</html>
