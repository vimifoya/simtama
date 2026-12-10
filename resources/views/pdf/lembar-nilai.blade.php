<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<title>Lembar Nilai Skripsi {{ $s->mahasiswa->nim }}</title>
<style>
    @page { margin: 2.2cm 2.2cm 2cm; }
    body { font-family: DejaVu Sans, sans-serif; font-size: 10.5pt; color: #1e293b; line-height: 1.45; }
    .kop { border-bottom: 3px solid #151B54; padding-bottom: 8px; margin-bottom: 18px; }
    .kop .univ { font-size: 9pt; color: #475569; letter-spacing: .5px; text-transform: uppercase; }
    .kop .prodi { font-size: 13pt; font-weight: bold; color: #151B54; }
    h1 { font-size: 13pt; text-align: center; color: #151B54; margin: 0 0 4px; text-transform: uppercase; letter-spacing: .5px; }
    .sub { text-align: center; color: #64748b; font-size: 9.5pt; margin-bottom: 18px; }
    table.data td { padding: 3px 6px 3px 0; vertical-align: top; }
    table.data td.k { width: 30%; color: #475569; }
    table.nilai { width: 100%; border-collapse: collapse; margin-top: 16px; }
    table.nilai th, table.nilai td { border: 1px solid #cbd5e1; padding: 7px 8px; font-size: 9.5pt; }
    table.nilai th { background: #f1f5f9; color: #334155; text-align: left; }
    table.nilai td.n { text-align: right; width: 16%; }
    table.nilai tr.total td { font-weight: bold; background: #f8fafc; color: #151B54; }
    .huruf { font-size: 22pt; font-weight: bold; color: #151B54; }
    .verif { margin-top: 26px; border: 1px solid #FFD100; background: #fffbea; padding: 10px; }
    .verif td { vertical-align: middle; }
    .kecil { font-size: 8.5pt; color: #64748b; }
</style>
</head>
<body>
<div class="kop">
    <div class="univ">{{ pengaturan('prodi.universitas') }} · {{ pengaturan('prodi.fakultas') }}</div>
    <div class="prodi">Program Studi {{ pengaturan('prodi.nama') }}</div>
</div>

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

<table class="nilai">
    <tr><th>Komponen</th><th>Keterangan</th><th class="n">Nilai</th><th class="n">Bobot</th><th class="n">Nilai × bobot</th></tr>
    @foreach ($r['komponen'] as $k)
        <tr>
            <td>{{ $k['nama'] }}</td>
            <td class="kecil">{{ $k['ket'] }}</td>
            <td class="n">{{ number_format((float) $k['nilai'], 2, ',', '.') }}</td>
            <td class="n">{{ $k['bobot'] }}%</td>
            <td class="n">{{ number_format((float) $k['kontribusi'], 2, ',', '.') }}</td>
        </tr>
    @endforeach
    <tr class="total"><td colspan="4">Nilai akhir</td><td class="n">{{ number_format((float) $s->nilai_akhir, 2, ',', '.') }}</td></tr>
</table>

<p style="margin-top:14px">Nilai huruf: <span class="huruf">{{ $s->nilai_huruf }}</span></p>
<p class="kecil">Nilai seminar & sidang adalah rata-rata nilai rubrik dosen yang hadir. Skor durasi dihitung dari tanggal Seminar Proposal sampai Sidang Skripsi.</p>

<table class="verif" width="100%">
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
