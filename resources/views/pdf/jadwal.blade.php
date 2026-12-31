@php
    $latin = fn ($t) => strtr((string) $t, ['–' => '-', '—' => '-', '’' => "'", '‘' => "'", '“' => '"', '”' => '"', '…' => '...']);
    $kelompok = match ($per) {
        'hari' => $daftar->groupBy(fn ($u) => $u->jadwal_mulai->toDateString()),
        default => collect(['semua' => $daftar]),
    };
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $judul }}</title>
    @include('pdf.partials.gaya')
    <style>
        @page { margin: 1.2cm 1.4cm 1.4cm; }
        table.garis th, table.garis td { font-size: 9.5pt; padding: 3px 4px; }
        .ubah { font-style: italic; }
        .pisah { page-break-before: always; }
        .tgl { font-weight: bold; margin: 12px 0 0; font-size: 11pt; }
    </style>
</head>
<body>
@foreach ($kelompok as $kunci => $isi)
    <div @class(['pisah' => ! $loop->first])>
        @include('pdf.partials.kop')
        <h1>{{ $latin($judul) }}</h1>
        <div class="sub">@if ($per === 'hari'){{ \Carbon\Carbon::parse($kunci)->translatedFormat('l, j F Y') }} · @endif Dicetak {{ now()->translatedFormat('j F Y') }}</div>
        <table class="garis">
            <thead><tr>
                @if ($per !== 'hari')<th style="width: 13%">Hari/Tanggal</th>@endif
                <th style="width: 7%">Jam</th><th style="width: 10%">Ruang</th><th style="width: 6%">Jenis</th><th style="width: 8%">NPM</th><th style="width: 12%">Nama</th>
                <th>Judul</th><th style="width: 11%">PU</th><th style="width: 11%">PP</th><th style="width: 13%">Penguji</th>
            </tr></thead>
            <tbody>
            @forelse ($isi as $u)
                @php $d = \App\Http\Controllers\JadwalController::dosenPeran($u); @endphp
                <tr>
                    @if ($per !== 'hari')<td>{{ $u->jadwal_mulai->translatedFormat('l, j M Y') }}</td>@endif
                    <td>{{ $u->jadwal_mulai->format('H.i') }}-{{ $u->jadwal_selesai?->format('H.i') }}@if ($u->diubah_at)<br><span class="ubah">Jadwal diubah</span>@endif</td>
                    <td>{{ $latin($u->ruang) }}@if ($u->mode)<br>({{ $u->mode }})@endif</td>
                    <td>{{ $u->jenis->singkat() }}</td>
                    <td>{{ $u->skripsi->mahasiswa->nim }}</td>
                    <td>{{ $latin($u->skripsi->mahasiswa->nama) }}</td>
                    <td>{{ $latin($u->judul ?? $u->skripsi->judul) }}</td>
                    <td>{{ $latin($d['pu']) }}</td><td>{{ $latin($d['pp']) }}</td><td>{{ $latin($d['penguji']) }}</td>
                </tr>
            @empty
                <tr><td colspan="10" style="text-align: center">Belum ada jadwal.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
@endforeach
</body>
</html>
