{{-- Ringkasan isian riwayat transisi. Butuh: $isi, $dosen, $berkasAda, $tahapPilihan --}}
@php
    $nama = fn ($id) => $id ? ($dosen->firstWhere('id', (int) $id)?->nama_lengkap ?? '–') : '–';
    $tgl = fn ($v) => $v ? \Carbon\Carbon::parse($v)->translatedFormat('j M Y') : '–';
    $tahap = $isi['tahap'] ?? null;
    $baris = [
        'Akademik' => [
            'SKS lulus' => $isi['sks_lulus'] ?? '–',
            'IPK' => $isi['ipk'] ?? '–',
            'Kompre' => ($isi['kompre'] ?? null) === 'lulus' ? 'Lulus '.$tgl($isi['kompre_tgl'] ?? null).' · nilai '.($isi['kompre_nilai'] ?? '–') : 'Belum lulus',
        ],
        'Skripsi' => [
            'Judul' => $isi['judul'] ?? '–',
            'KBK' => $isi['kbk'] ?? '–',
            'Jalur' => ucfirst($isi['jalur'] ?? '–'),
            'Mulai' => $tgl($isi['tgl_mulai'] ?? null),
            'PU' => $nama($isi['pu_id'] ?? null),
            'PP' => $nama($isi['pp_id'] ?? null),
        ],
        'Tahap terakhir' => ['Tahap' => $tahapPilihan[$tahap] ?? '–'] + ($tahap === 'proposal' ? ['Bimbingan' => ($isi['jumlah_bimbingan'] ?? '–').' kali'] : []),
    ];
    foreach (['sempro' => 'Sempro', 'semhas' => 'Semhas'] as $j => $l) {
        if (($j === 'sempro' && in_array($tahap, ['sempro', 'semhas'], true)) || ($j === 'semhas' && $tahap === 'semhas')) {
            $u = $isi[$j] ?? [];
            $baris['Tahap terakhir'][$l] = $tgl($u['tgl'] ?? null).' · nilai '.($u['nilai'] ?? '–').' · '.(($u['hasil'] ?? '') === 'major' ? 'Major' : 'Minor').' · revisi '.(($u['revisi'] ?? '') === 'belum' ? 'belum selesai' : 'selesai');
            $baris['Tahap terakhir']['Penguji '.$l] = $nama($u['ketua_id'] ?? null).' (ketua), '.$nama($u['anggota_id'] ?? null);
        }
    }
    if (($isi['jalur'] ?? null) === 'publikasi' && $tahap === 'sempro') {
        $a = $isi['artikel'] ?? [];
        $baris['Tahap terakhir']['Artikel'] = \App\Services\LayananTransisi::STATUS_ARTIKEL[$a['status'] ?? 'belum'] ?? '–';
        if (($a['status'] ?? 'belum') !== 'belum') {
            $baris['Tahap terakhir']['Jurnal'] = ($a['venue'] ?? '–').' · '.((pengaturan('publikasi.peringkat')[$a['peringkat'] ?? ''][0] ?? null) ?? '–');
        }
    }
@endphp
<div class="grid gap-3 lg:grid-cols-3">
    @foreach ($baris as $judul => $isiBaris)
        <div class="rounded-xl ring-1 ring-slate-200 p-3">
            <div class="card-title mb-1.5">{{ $judul }}</div>
            <dl class="text-[13px] space-y-1">
                @foreach ($isiBaris as $k => $v)
                    <div class="flex gap-2"><dt class="w-24 shrink-0 text-slate-500">{{ $k }}</dt><dd class="text-slate-800 min-w-0 break-words">{{ $v }}</dd></div>
                @endforeach
            </dl>
        </div>
    @endforeach
</div>
@if ($berkasAda->isNotEmpty())
    <div class="flex flex-wrap gap-1.5 mt-3">
        @foreach ($berkasAda as $kunci => $b)
            <a href="{{ route('berkas.show', $b) }}" target="_blank" class="btn btn-ghost btn-sm"><x-ikon n="file" size="14" />{{ \App\Services\LayananTransisi::BERKAS[$kunci] ?? $kunci }}</a>
        @endforeach
    </div>
@endif
