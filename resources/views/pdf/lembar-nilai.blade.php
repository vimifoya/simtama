<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<title>Lembar Nilai Skripsi {{ $s->mahasiswa->nim }}</title>
@include('pdf.partials.gaya')
<style>
    .huruf { font-size: 18pt; font-weight: bold; }
    table.garis tr.total td { font-weight: bold; }
</style>
</head>
<body>
@include('pdf.partials.kop')

<h1>Lembar Nilai Akhir Skripsi</h1>
<div class="sub">Jalur {{ $s->jalur->label() }}</div>

<table class="data">
    <tr><td class="k">Nama</td><td>: {{ $s->mahasiswa->nama }}</td></tr>
    <tr><td class="k">NPM</td><td>: {{ $s->mahasiswa->nim }}</td></tr>
    <tr><td class="k">Judul</td><td>: <strong>{{ $s->judul }}</strong></td></tr>
    @foreach ($s->pembimbingAktif as $pb)
        <tr><td class="k">{{ $pb->peran === 'pu' ? 'Pembimbing Utama' : 'Pembimbing Pendamping' }}</td><td>: {{ $pb->dosen->nama_lengkap }}</td></tr>
    @endforeach
    <tr><td class="k">Tanggal lulus</td><td>: {{ $s->tgl_lulus->translatedFormat('j F Y') }}</td></tr>
</table>

<table class="garis">
    <tr><th>KOMPONEN</th><th>KETERANGAN</th><th class="n">NILAI</th><th class="n">BOBOT</th><th class="n">NILAI × BOBOT</th></tr>
    @foreach ($r['komponen'] as $k)
        <tr>
            <td>{{ $k['nama'] }}</td>
            <td class="kecil">{{ $k['ket'] }}</td>
            <td class="kanan-angka">{{ number_format((float) $k['nilai'], 2, ',', '.') }}</td>
            <td class="kanan-angka">{{ $k['bobot'] }}%</td>
            <td class="kanan-angka">{{ number_format((float) $k['kontribusi'], 2, ',', '.') }}</td>
        </tr>
    @endforeach
    <tr class="total"><td colspan="4">Nilai akhir</td><td class="kanan-angka">{{ number_format((float) $s->nilai_akhir, 2, ',', '.') }}</td></tr>
</table>

<p style="margin-top:14px">Nilai huruf: <span class="huruf">{{ $s->nilai_huruf }}</span></p>
<p class="kecil">Nilai seminar & sidang adalah rata-rata nilai rubrik dosen yang hadir. Skor durasi dihitung dari tanggal Seminar Proposal sampai Sidang Skripsi.</p>

<table class="verif">
    <tr>
        <td width="110"><img src="{{ $qr }}" width="100" height="100" alt="QR verifikasi"></td>
        <td>
            <strong>Disahkan secara elektronik di SIMTAMA</strong><br>
            Oleh {{ $s->pengesah?->name ?? 'Staf Program Studi' }}, {{ $s->disahkan_at?->translatedFormat('j F Y, H:i') }} WIB.
            Pindai QR atau buka alamat di bawah untuk memeriksa keasliannya.<br>
            <span class="kecil">{{ $url }}</span><br>
            <span class="kecil">Kode: {{ $s->kode_lulus }}</span>
        </td>
    </tr>
</table>
</body>
</html>
