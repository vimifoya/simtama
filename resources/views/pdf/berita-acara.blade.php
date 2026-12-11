<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<title>Berita Acara {{ $u->jenis->label() }} {{ $s->mahasiswa->nim }}</title>
<style>
    @page { margin: 1.8cm 2cm 1.8cm; }
    body { font-family: DejaVu Sans, sans-serif; font-size: 10pt; color: #1e293b; line-height: 1.4; }
    .kop { border-bottom: 3px solid #151B54; padding-bottom: 8px; margin-bottom: 14px; }
    .kop .univ { font-size: 9pt; color: #475569; letter-spacing: .5px; text-transform: uppercase; }
    .kop .prodi { font-size: 13pt; font-weight: bold; color: #151B54; }
    h1 { font-size: 13pt; text-align: center; color: #151B54; margin: 0 0 2px; text-transform: uppercase; letter-spacing: .5px; }
    .sub { text-align: center; color: #64748b; font-size: 9.5pt; margin-bottom: 14px; }
    table.data td { padding: 2px 6px 2px 0; vertical-align: top; }
    table.data td.k { width: 26%; color: #475569; }
    table.g { width: 100%; border-collapse: collapse; margin-top: 12px; }
    table.g th, table.g td { border: 1px solid #cbd5e1; padding: 5px 6px; font-size: 9pt; }
    table.g th { background: #f1f5f9; color: #334155; text-align: left; }
    td.n, th.n { text-align: center; }
    .hasil { margin-top: 14px; border: 2px solid #151B54; padding: 8px 10px; }
    .hasil .besar { font-size: 13pt; font-weight: bold; color: #151B54; }
    .verif { margin-top: 18px; border: 1px solid #FFD100; background: #fffbea; padding: 8px; }
    .verif td { vertical-align: middle; }
    .kecil { font-size: 8pt; color: #64748b; }
</style>
</head>
<body>
<div class="kop">
    <div class="univ">{{ pengaturan('prodi.universitas') }} · {{ pengaturan('prodi.fakultas') }}</div>
    <div class="prodi">Program Studi {{ pengaturan('prodi.nama') }}</div>
</div>

<h1>Rekap Nilai {{ $u->jenis->label() }}</h1>
<div class="sub">Jalur {{ $u->jalur->label() }}{{ $u->percobaan_ke > 1 ? ' · percobaan ke-'.$u->percobaan_ke : '' }}</div>

<table class="data">
    <tr><td class="k">Nama / NPM</td><td>: {{ $s->mahasiswa->nama }} / {{ $s->mahasiswa->nim }}</td></tr>
    <tr><td class="k">Judul</td><td>: <strong>{{ $u->judul }}</strong></td></tr>
    <tr><td class="k">Waktu</td><td>: {{ $u->jadwal_mulai?->translatedFormat('l, j F Y, H:i') }} WIB</td></tr>
    <tr><td class="k">Tempat</td><td>: {{ $u->ruang }}</td></tr>
    @if ($u->jenis !== \App\Enums\JenisUjian::Sidang)<tr><td class="k">Audiens</td><td>: {{ $audiens['total'] }} orang ({{ $audiens['belum_sempro'] }} belum Sempro, {{ $audiens['belum_semhas'] }} belum Semhas)</td></tr>@endif
</table>

<table class="g">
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

<table class="verif" width="100%">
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
