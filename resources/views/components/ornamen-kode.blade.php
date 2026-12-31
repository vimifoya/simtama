@props(['skala' => 1, 'tebal' => 10, 'warna' => '#FFD100', 'opacity' => 1])
{{-- Ornamen "</>" (ciri anak informatika) untuk dipakai di dalam <svg> berpusat di 0,0; lebar dasar ±80. --}}
<g transform="scale({{ $skala }})" fill="none" stroke="{{ $warna }}" stroke-width="{{ $tebal }}" stroke-linecap="round" stroke-linejoin="round" opacity="{{ $opacity }}" {{ $attributes }}>
    <polyline points="-34,-42 -78,0 -34,42"/>
    <polyline points="34,-42 78,0 34,42"/>
    <line x1="16" y1="-60" x2="-16" y2="60"/>
</g>
