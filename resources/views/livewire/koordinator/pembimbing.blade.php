<div class="grid gap-4 xl:grid-cols-[minmax(0,1.7fr)_minmax(0,1fr)] items-start">
    <div class="flex flex-col gap-3 min-w-0">
        <x-kepala>
            <div class="flex flex-wrap gap-2 w-full">
                <div class="field-cari flex-1 min-w-[180px]"><x-ikon n="search" size="15" /><input type="search" wire:model.live.debounce.300ms="cari" placeholder="Cari judul, nama, NIM" class="field"></div>
                @if ($dosen)<button wire:click="$set('dosen', null)" class="btn btn-soft"><x-ikon n="x" size="14" />{{ collect($ringkasan['homebase'])->merge($ringkasan['luar'])->firstWhere('id', $dosen)['nama'] ?? 'Filter dosen' }}</button>@endif
            </div>
        </x-kepala>

        @if ($terpilih)
            @php $lama = $terpilih->pembimbingAktif->firstWhere('peran', $peran); @endphp
            <x-form-panel wire:submit="simpan" :judul="'Ganti '.\App\Models\Pembimbing::PERAN[$peran]" ikon="switch" tutup="$set('gantiId', null)">
                <p class="text-[13px] text-slate-600 mb-3"><strong class="text-slate-800">{{ $terpilih->mahasiswa->nama }}</strong> · {{ \Illuminate\Support\Str::limit($terpilih->judul, 90) }}<br>Saat ini: <strong>{{ $lama?->dosen->nama_lengkap ?? '-' }}</strong></p>
                <div class="grid gap-3 sm:grid-cols-2">
                    <div><label class="label">Dosen pengganti</label>
                        <select wire:model="dosenBaru" class="field"><option value="">Pilih dosen</option>
                            @foreach ($pilihan as $d)<option value="{{ $d['id'] }}" @disabled($d['alasan'] || $d['id'] === $lama?->dosen_id)>{{ $d['nama'] }} · {{ $d['homebase'] ? $d['beban'].'/'.$ringkasan['kuota'] : 'luar' }}{{ $d['alasan'] ? ' — '.$d['alasan'] : '' }}</option>@endforeach
                        </select>@error('dosenBaru')<p class="err">{{ $message }}</p>@enderror</div>
                    <div><label class="label">Alasan</label><input wire:model="alasan" class="field" placeholder="mis. tugas belajar, permintaan dosen">@error('alasan')<p class="err">{{ $message }}</p>@enderror</div>
                </div>
                <div class="flex gap-2 mt-4 pt-3 border-t border-slate-100"><button class="btn"><x-ikon n="check" size="15" />Simpan & kabari</button></div>
            </x-form-panel>
        @endif

        <div class="tbl-wrap" wire:loading.class="opacity-60" wire:target="cari,dosen">
            <table class="tbl tbl-r">
                <thead><tr><th>Mahasiswa & judul</th><th>Tahap</th><th>PU</th><th>PP</th></tr></thead>
                <tbody>
                @forelse ($rows as $s)
                    <tr wire:key="s{{ $s->id }}">
                        <td class="td-penuh max-w-[380px]"><div class="text-[12px] text-slate-500"><span class="font-semibold text-slate-700">{{ $s->mahasiswa->nama }}</span> · <span class="font-mono">{{ $s->mahasiswa->nim }}</span> · {{ $s->jalur->label() }}</div><div class="font-semibold text-slate-800 leading-snug line-clamp-2">{{ $s->judul }}</div></td>
                        <td data-label="Tahap"><span class="chip chip-navy">{{ $s->tahap->label() }}</span></td>
                        @foreach (['pu', 'pp'] as $peran)
                            @php $pb = $s->pembimbingAktif->firstWhere('peran', $peran); @endphp
                            <td data-label="{{ strtoupper($peran) }}" class="text-[12.5px]">
                                <button wire:click="ganti({{ $s->id }}, '{{ $peran }}')" class="group text-left inline-flex items-center gap-1 hover:text-navy-600" title="Ganti {{ strtoupper($peran) }}">
                                    <span class="font-medium">{{ $pb?->dosen->nama ?? '-' }}</span><x-ikon n="switch" size="12" class="text-slate-300 group-hover:text-navy-600" />
                                </button>
                            </td>
                        @endforeach
                    </tr>
                @empty
                    <tr><td colspan="4"><x-kosong ikon="users" judul="Belum ada skripsi aktif" pesan="Skripsi muncul setelah judul disetujui." /></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <x-beban-bimbingan :data="$ringkasan" :klik="true" class="xl:sticky xl:top-4" />
</div>
