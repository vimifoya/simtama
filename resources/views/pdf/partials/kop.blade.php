{{-- Kop surat resmi prodi (sama untuk semua dokumen). Gaya di pdf.partials.gaya. --}}
@php($logoKop = \App\Support\KopSurat::logo())
<table class="kop">
    <tr>
        <td class="kop-logo">@if ($logoKop)<img src="{{ $logoKop }}" alt="Logo">@endif</td>
        <td class="kop-teks">
            @foreach (\App\Support\KopSurat::baris() as [$teks, $kelas])
                <div class="{{ $kelas }}">{{ $teks }}</div>
            @endforeach
        </td>
        <td class="kop-logo"></td>
    </tr>
</table>
<div class="kop-garis"></div>
