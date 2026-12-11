@php
    $m = $s->mahasiswa;
    $j = $u->jenis;
    $judulBa = match ($j) {
        \App\Enums\JenisUjian::Sempro => 'BERITA ACARA SEMINAR PROPOSAL SKRIPSI',
        \App\Enums\JenisUjian::Semhas => 'BERITA ACARA UJIAN / SEMINAR HASIL SKRIPSI',
        \App\Enums\JenisUjian::Sidang => 'BERITA ACARA SIDANG SKRIPSI',
    };
    $kegiatan = match ($j) {
        \App\Enums\JenisUjian::Sempro => 'Seminar Proposal Skripsi',
        \App\Enums\JenisUjian::Semhas => 'Seminar Hasil Skripsi',
        \App\Enums\JenisUjian::Sidang => 'Sidang Skripsi',
    };
    $urut = ['pu' => 'Pembimbing Utama', 'pp' => 'Pembimbing Pendamping', 'ketua' => 'Ketua Penguji', 'anggota' => 'Penguji'];
    $dosen = collect($urut)->map(fn ($l, $p) => $u->dosen->firstWhere('peran', $p))->filter();
    $pu = $u->dosen->firstWhere('peran', 'pu')?->dosen;
    $pp = $u->dosen->firstWhere('peran', 'pp')?->dosen;
    $titik = fn ($n) => str_repeat('.', $n);
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<title>{{ $judulBa }} {{ $m->nim }}</title>
<style>
    @page { margin: 1.4cm 2cm 1.6cm; }
    body { font-family: "Times New Roman", times, serif; font-size: 11.5pt; color: #000; line-height: 1.35; }
    .kop { width: 100%; border-bottom: 2.5px solid #000; padding-bottom: 4px; }
    .kop td { vertical-align: middle; }
    .kop .t { text-align: center; line-height: 1.2; }
    .kop .t1 { font-size: 12.5pt; }
    .kop .t2 { font-size: 14pt; font-weight: bold; }
    .kop .t3 { font-size: 8.5pt; }
    .garis2 { border-top: 1px solid #000; margin-top: 2px; }
    h1 { text-align: center; font-size: 12pt; margin: 26px 0 18px; font-weight: bold; }
    table.data { margin-left: 34px; }
    table.data td { padding: 1px 4px 1px 0; vertical-align: top; }
    table.data td.k { width: 160px; }
    .ttd { width: 100%; border-collapse: collapse; margin-top: 18px; }
    .ttd th, .ttd td { border: 1px solid #000; padding: 6px 8px; font-size: 10.5pt; }
    .ttd td { height: 26px; }
    .titik { letter-spacing: 1px; color: #333; }
    .kanan { width: 46%; margin-left: 54%; margin-top: 26px; }
    .pisah { page-break-before: always; }
    table.nilai { width: 100%; border-collapse: collapse; margin-top: 10px; }
    table.nilai th, table.nilai td { border: 1px solid #000; padding: 6px 8px; font-size: 10.5pt; }
    table.nilai td.n { width: 70px; }
    .kecil { font-size: 9.5pt; }
    .baris { border-bottom: 1px dotted #000; height: 20px; }
</style>
</head>
<body>
@foreach (array_merge(['ba'], $dosen->keys()->all()) as $halaman)
    @if (! $loop->first)<div class="pisah"></div>@endif
    <table class="kop">
        <tr>
            <td style="width:90px">@if ($logo)<img src="{{ $logo }}" style="width:80px">@endif</td>
            <td class="t">
                <div class="t1">{{ mb_strtoupper(pengaturan('prodi.kementerian')) }}</div>
                <div class="t1">{{ mb_strtoupper(pengaturan('prodi.universitas')) }}</div>
                <div class="t1">{{ mb_strtoupper(pengaturan('prodi.fakultas')) }}</div>
                <div class="t2">PROGRAM STUDI S1 {{ mb_strtoupper(pengaturan('prodi.nama')) }}</div>
                <div class="t3">{{ pengaturan('prodi.alamat') }}{{ pengaturan('prodi.telepon') ? ', Telp '.pengaturan('prodi.telepon') : '' }}</div>
            </td>
            <td style="width:10px"></td>
        </tr>
    </table>
    <div class="garis2"></div>

    @if ($halaman === 'ba')
        <h1>{{ $judulBa }}</h1>
        <p>Pada hari ini {{ $u->jadwal_mulai?->translatedFormat('l') }} Tanggal {{ $u->jadwal_mulai?->translatedFormat('j F Y') }} Pukul {{ $u->jadwal_mulai?->format('H.i') }} WIB s.d. <span class="titik">{{ $titik(10) }}</span> WIB bertempat di {{ $u->ruang }} telah dilaksanakan {{ $kegiatan }} :</p>
        <table class="data">
            <tr><td class="k">Nama Mahasiswa</td><td>: <strong>{{ mb_strtoupper($m->nama) }}</strong></td></tr>
            <tr><td class="k">NPM</td><td>: {{ $m->nim }}</td></tr>
            <tr><td class="k">Program Studi / Jurusan</td><td>: {{ mb_strtoupper(pengaturan('prodi.nama')) }}</td></tr>
            <tr><td class="k">Fakultas</td><td>: {{ mb_strtoupper(preg_replace('/^Fakultas\s+/i', '', pengaturan('prodi.fakultas'))) }}</td></tr>
            <tr><td class="k">Judul</td><td>: <em>"{{ $u->judul }}"</em></td></tr>
            <tr><td class="k">Pembimbing Utama</td><td>: {{ $pu?->nama_lengkap }}</td></tr>
            <tr><td class="k">Pembimbing Pendamping</td><td>: {{ $pp?->nama_lengkap }}</td></tr>
        </table>
        <p style="margin-top:16px">Berdasarkan penilaian yang telah dilakukan oleh tim penguji, mahasiswa yang bersangkutan dinyatakan<br>
            <strong>LULUS / TIDAK LULUS</strong> dengan nilai : <span class="titik">{{ $titik(7) }}</span> (<span class="titik">{{ $titik(8) }}</span>).<br>
            *Dokumen penilaian terlampir.</p>
        <p style="margin:12px 0 0">Catatan / rekomendasi lain :</p>
        <div class="baris"></div><div class="baris"></div>
        <table class="ttd">
            <tr><th style="width:34%">JABATAN</th><th>NAMA LENGKAP</th><th style="width:26%">TANDA TANGAN</th></tr>
            @foreach ($dosen as $p => $d)
                <tr><td>{{ $urut[$p] }}</td><td>{{ $d->dosen->nama_lengkap }}</td><td></td></tr>
            @endforeach
        </table>
        <div class="kanan">
            Koordinator Program Studi,<br><br><br><br><br>
            @php($kp = \App\Support\KoordinatorProdi::penandaTangan())
            {{ $kp['nama'] ?? $titik(50) }}<br>
            NIP. {{ ($kp['nip'] ?? null) ?: $titik(36) }}
        </div>
    @else
        @php($d = $dosen[$halaman])
        <h1 style="margin-bottom:10px">LEMBAR PENILAIAN {{ mb_strtoupper($kegiatan) }}</h1>
        <table class="data" style="margin-left:0">
            <tr><td class="k">Nama / NPM</td><td>: {{ $m->nama }} / {{ $m->nim }}</td></tr>
            <tr><td class="k">Judul</td><td>: <em>"{{ $u->judul }}"</em></td></tr>
            <tr><td class="k">Hari / Tanggal</td><td>: {{ $u->jadwal_mulai?->translatedFormat('l, j F Y') }}</td></tr>
            <tr><td class="k">Penilai</td><td>: {{ $d->dosen->nama_lengkap }} ({{ $urut[$halaman] }})</td></tr>
        </table>
        <table class="nilai">
            <tr><th style="width:30px">No</th><th>Aspek penilaian</th><th style="width:60px">Bobot</th><th class="n">Nilai (1–100)</th></tr>
            @foreach ($rubrik as $i => $r)
                <tr><td style="text-align:center">{{ $i + 1 }}</td><td>{{ $r['nama'] }}</td><td style="text-align:center">{{ $r['bobot'] }}%</td><td></td></tr>
            @endforeach
            @if ($rubrikArtikel)
                <tr><th colspan="4" style="text-align:left">Publikasi ilmiah</th></tr>
                @foreach ($rubrikArtikel as $i => $r)
                    <tr><td style="text-align:center">{{ $i + 1 }}</td><td>{{ $r['nama'] }}</td><td style="text-align:center">{{ $r['bobot'] }}%</td><td></td></tr>
                @endforeach
            @endif
            <tr><td colspan="3" style="text-align:right"><strong>Nilai akhir (rata-rata berbobot)</strong></td><td></td></tr>
        </table>
        <p style="margin:14px 0 0">Catatan / bagian yang perlu direvisi :</p>
        @for ($i = 0; $i < 6; $i++)<div class="baris"></div>@endfor
        <div class="kanan">
            Bengkulu, {{ $u->jadwal_mulai?->translatedFormat('j F Y') }}<br>
            {{ $urut[$halaman] }},<br><br><br><br><br>
            {{ $d->dosen->nama_lengkap }}<br>
            NIP. {{ $d->dosen->nip ?: $titik(36) }}
        </div>
    @endif
@endforeach
</body>
</html>
