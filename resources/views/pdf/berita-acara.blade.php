<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<title>Berita Acara {{ $u->jenis->label() }} {{ $s->mahasiswa->nim }}</title>
@include('pdf.partials.gaya')
<style>
    .hasil { margin-top: 14px; border: 1px solid #000; padding: 6px 8px; }
    .hasil .besar { font-size: 13pt; font-weight: bold; }
</style>
</head>
<body>
@include('pdf.partials.kop')

<h1>Rekap Nilai {{ $u->jenis->label() }}</h1>
<div class="sub">Jalur {{ $u->jalur->label() }}{{ $u->percobaan_ke > 1 ? ' · percobaan ke-'.$u->percobaan_ke : '' }}</div>

<table class="data">
    <tr><td class="k">Nama / NPM</td><td>: {{ $s->mahasiswa->nama }} / {{ $s->mahasiswa->nim }}</td></tr>
    <tr><td class="k">Judul</td><td>: <strong>{{ $u->judul }}</strong></td></tr>
    <tr><td class="k">Waktu</td><td>: {{ $u->jadwal_mulai?->translatedFormat('l, j F Y, H:i') }} WIB</td></tr>
    <tr><td class="k">Tempat</td><td>: {{ $u->ruang }}</td></tr>
    @if ($u->jenis !== \App\Enums\JenisUjian::Sidang)<tr><td class="k">Audiens</td><td>: {{ $audiens['total'] }} orang ({{ $audiens['belum_sempro'] }} belum Sempro, {{ $audiens['belum_semhas'] }} belum Semhas)</td></tr>@endif
</table>

<table class="garis">
    <tr>
        <th>Dosen</th><th style="width:13%">Kehadiran</th>
        @foreach ($rubrik as $i => $r)<th class="n" title="{{ $r['nama'] }}">K{{ $i + 1 }}<br><span class="kecil">{{ $r['bobot'] }}%</span></th>@endforeach
        <th class="n" style="width:10%">Nilai</th>
    </tr>
    @foreach ($u->dosen as $d)
        <tr>
            <td><strong>{{ $d->peranLabel() }}</strong><br>{{ $d->dosen->nama_lengkap }}</td>
            <td>{{ \App\Models\UjianDosen::KEHADIRAN[$d->kehadiran] ?? '-' }}</td>
            @foreach ($rubrik as $r)<td class="n">{{ isset($d->skor[$r['kode']]) ? (float) $d->skor[$r['kode']] : '-' }}</td>@endforeach
            <td class="n"><strong>{{ $d->nilai !== null ? number_format((float) $d->nilai, 2, ',', '.') : '-' }}</strong></td>
        </tr>
    @endforeach
</table>
<p class="kecil">
    @foreach ($rubrik as $i => $r)K{{ $i + 1 }} {{ $r['nama'] }}{{ $loop->last ? '.' : '; ' }}@endforeach
</p>

<div class="hasil">
    <table width="100%"><tr>
        <td>Nilai rata-rata<br><span class="besar">{{ number_format((float) $u->nilai, 2, ',', '.') }}</span></td>
        <td>Keputusan<br><span class="besar">{{ $u->hasil->label() }}</span></td>
        <td>Batas revisi<br><span class="besar">{{ $u->batas_revisi?->translatedFormat('j F Y') ?? '-' }}</span></td>
    </tr></table>
    @if ($u->catatan)<p style="margin:6px 0 0"><strong>Catatan:</strong> {{ $u->catatan }}</p>@endif
</div>

<table class="verif">
    <tr>
        <td width="100"><img src="{{ $qr }}" width="90" height="90" alt="QR verifikasi"></td>
        <td>
            <strong>Rekap nilai SIMTAMA</strong>, dikunci staf prodi berdasarkan berita acara bertanda tangan pada {{ $u->dikunci_at->translatedFormat('j F Y, H:i') }} WIB.<br>
            Pindai QR atau buka alamat di bawah untuk memeriksa keaslian.<br>
            <span class="kecil">{{ $url }}</span>
        </td>
    </tr>
</table>
</body>
</html>
