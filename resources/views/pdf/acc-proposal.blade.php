<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
@php
    [$judulDok, $subDok, $kalimat] = match ($p->jenis) {
        'acc_artikel' => ['Lembar Persetujuan Artikel Ilmiah', 'untuk Disubmit ke Jurnal/Prosiding', 'menyetujui artikel ilmiah mahasiswa berikut untuk dikirim ke jurnal/prosiding sesuai ketentuan jalur publikasi ilmiah.'],
        'rekomendasi_semhas' => ['Lembar Rekomendasi Seminar Hasil', 'Persetujuan Pembimbing', 'menyetujui laporan hasil penelitian mahasiswa berikut dan merekomendasikannya untuk mendaftar Seminar Hasil.'],
        'ganti_judul' => ['Halaman Perubahan Judul Skripsi', 'Persetujuan Pembimbing dan Koordinator Skripsi', 'menyetujui perubahan judul skripsi mahasiswa berikut. Mahasiswa mengulang Seminar Proposal dengan judul baru.'],
        'pindah_jalur' => ['Lembar Persetujuan Pindah Jalur Skripsi', 'Persetujuan Pembimbing dan Koordinator Skripsi', 'menyetujui perpindahan jalur penyelesaian skripsi mahasiswa berikut.'],
        'rekomendasi_sidang' => ['Lembar Persetujuan Naskah Skripsi', 'dan Rekomendasi Mengikuti Sidang Skripsi', 'menyetujui naskah skripsi mahasiswa berikut dan merekomendasikannya untuk mendaftar Sidang Skripsi.'],
        default => ['Lembar Persetujuan Proposal Skripsi', 'dan Rekomendasi Mengikuti Seminar Proposal', 'menyetujui proposal skripsi mahasiswa berikut untuk diajukan pada Seminar Proposal.'],
    };
@endphp
<title>{{ $judulDok }} {{ $s->mahasiswa->nim }}</title>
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
    table.ttd { width: 100%; border-collapse: collapse; margin-top: 18px; }
    table.ttd th, table.ttd td { border: 1px solid #cbd5e1; padding: 7px 8px; text-align: left; font-size: 9.5pt; }
    table.ttd th { background: #f1f5f9; color: #334155; }
    .ok { color: #047857; font-weight: bold; }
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

<h1>{{ $judulDok }}</h1>
<div class="sub">{{ $subDok }}</div>

<p>Yang bertanda tangan di bawah ini {{ $kalimat }}</p>

<table class="data">
    <tr><td class="k">Nama</td><td>: {{ $s->mahasiswa->nama }}</td></tr>
    <tr><td class="k">NPM</td><td>: {{ $s->mahasiswa->nim }}</td></tr>
    @if ($p->jenis === 'ganti_judul')
        <tr><td class="k">Judul lama</td><td>: {{ $p->data['judul_lama'] }}</td></tr>
        <tr><td class="k">Judul baru</td><td>: <strong>{{ $p->data['judul_baru'] }}</strong></td></tr>
    @else
        <tr><td class="k">Judul</td><td>: <strong>{{ $s->judul }}</strong></td></tr>
    @endif
    <tr><td class="k">KBK</td><td>: {{ $s->kbk }}</td></tr>
    @if ($p->jenis === 'pindah_jalur')
        <tr><td class="k">Jalur</td><td>: {{ \App\Enums\Jalur::from($p->data['jalur_lama'])->label() }} → <strong>{{ \App\Enums\Jalur::from($p->data['jalur_baru'])->label() }}</strong></td></tr>
    @else
        <tr><td class="k">Jalur</td><td>: {{ $s->jalur->label() }}</td></tr>
    @endif
    @if ($p->perubahan() && $p->catatan)
        <tr><td class="k">Alasan</td><td>: {{ $p->catatan }}</td></tr>
    @endif
</table>

<table class="ttd">
    <tr><th style="width:28%">Peran</th><th>Nama</th><th style="width:26%">Persetujuan</th></tr>
    @foreach ($p->persetujuan as $ps)
        <tr>
            <td>{{ \App\Models\Persetujuan::PERAN[$ps->peran] }}</td>
            <td>{{ $ps->dosen?->nama_lengkap ?? $ps->pemutus?->name }}@if ($ps->dosen?->nip)<br><span class="kecil">NIP {{ $ps->dosen->nip }}</span>@endif</td>
            <td><span class="ok">Disetujui</span><br><span class="kecil">{{ $ps->diputuskan_at?->translatedFormat('j F Y, H:i') }} WIB</span></td>
        </tr>
    @endforeach
</table>

<table class="verif" width="100%">
    <tr>
        <td width="110"><img src="{{ $qr }}" width="100" height="100" alt="QR verifikasi"></td>
        <td>
            <strong>Disetujui secara elektronik di SIMTAMA</strong><br>
            Dokumen ini sah tanpa tanda tangan basah. Pindai QR atau buka alamat di bawah untuk memeriksa keasliannya.<br>
            <span class="kecil">{{ $url }}</span><br>
            <span class="kecil">Kode: {{ $p->kode }}</span>
        </td>
    </tr>
</table>
</body>
</html>
