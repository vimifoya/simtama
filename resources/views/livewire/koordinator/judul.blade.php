@php use App\Enums\StatusJudul as J; @endphp
<div class="flex flex-col gap-3">
    <x-kepala>
        <div class="flex flex-wrap gap-2 w-full items-center">
            <div class="flex gap-1.5 overflow-x-auto -mx-4 px-4 sm:mx-0 sm:px-0 pb-0.5 max-w-full">
                @foreach (['diajukan' => 'Antrean', 'revisi' => 'Revisi', 'disetujui' => 'Disetujui', 'ditolak' => 'Ditolak', '' => 'Semua'] as $k => $v)
                    <button wire:click="$set('status', '{{ $k }}')" @class(['tab shrink-0', 'tab-on' => $status === $k])>{{ $v }} <span class="ml-1 opacity-70 tabular-nums">{{ $k === '' ? $hitung->sum() : ($hitung[$k] ?? 0) }}</span></button>
                @endforeach
            </div>
            <div class="field-cari flex-1 min-w-[160px] sm:max-w-xs sm:ml-auto"><x-ikon n="search" size="15" /><input type="search" wire:model.live.debounce.300ms="cari" placeholder="Cari judul, nama, NIM" class="field"></div>
        </div>
    </x-kepala>

    @if ($terpilih)
        @php $m = $terpilih->mahasiswa; $lulusKompre = $m->kompre->first(); @endphp
        <div class="form-card" wire:key="pj-{{ $terpilih->id }}">
            <div class="flex items-start gap-2.5 mb-3">
                <span class="card-ikon !bg-gold-50 !text-gold-700 !ring-gold/30"><x-ikon n="send" size="16" /></span>
                <div class="flex-1 min-w-0">
                    <h2 class="card-title">{{ $m->nama }} <span class="font-mono font-medium text-slate-400 text-[13px]">{{ $m->nim }}</span></h2>
                    <div class="flex flex-wrap gap-1 mt-1">
                        <x-status-chip :status="$terpilih->status" />
                        <span class="chip chip-info">{{ $terpilih->kbk }}</span>
                        <span class="chip chip-neutral">Jalur {{ $terpilih->jalur->label() }}</span>
                        <span class="chip {{ $lulusKompre ? 'chip-ok' : 'chip-bad' }}">{{ $lulusKompre ? 'Lulus Kompre' : 'Belum lulus Kompre' }}</span>
                        <span class="chip chip-neutral">{{ $m->sks_lulus }} SKS · IPK {{ $m->ipk ?? '-' }}</span>
                    </div>
                </div>
                <button type="button" wire:click="tutup" class="btn btn-ghost btn-icon" aria-label="Tutup"><x-ikon n="x" size="16" /></button>
            </div>
            <h3 class="text-[15.5px] font-bold text-navy leading-snug">{{ $terpilih->judul }}</h3>
            <p class="text-[13px] text-slate-600 mt-1.5 whitespace-pre-line">{{ $terpilih->ringkasan }}</p>
            <x-judul-mirip :mirip="$mirip" nama />
            <div class="flex flex-wrap gap-2 mt-2">
                @if ($terpilih->proposal)<a href="{{ route('berkas.show', $terpilih->proposal) }}" class="btn btn-ghost btn-sm"><x-ikon n="file" size="14" />Draf proposal</a>@endif
                @if ($terpilih->alasan_usulan)<span class="text-[12.5px] text-slate-500 self-center"><strong>Alasan usulan:</strong> {{ $terpilih->alasan_usulan }}</span>@endif
            </div>

            @if ($terpilih->status === J::Diajukan)
                <div class="grid gap-3 sm:grid-cols-2 mt-4 pt-3 border-t border-slate-100">
                    @foreach (['pu' => 'Pembimbing Utama', 'pp' => 'Pembimbing Pendamping'] as $f => $label)
                        @php $usul = $f === 'pu' ? $terpilih->usul_pu_id : $terpilih->usul_pp_id; @endphp
                        <div>
                            <label class="label flex items-center gap-1.5">{{ $label }}@if ($usul)<span class="chip chip-navy !text-[10px]">usulan mahasiswa</span>@endif</label>
                            <select wire:model="{{ $f }}" class="field">
                                <option value="">Pilih dosen</option>
                                @foreach (['sesuai' => $dosen->filter(fn ($d) => $d['kbk'] === $terpilih->kbk), 'lain' => $dosen->filter(fn ($d) => $d['kbk'] !== $terpilih->kbk)] as $grup => $daftar)
                                    @if ($daftar->isNotEmpty())
                                        <optgroup label="{{ $grup === 'sesuai' ? 'KBK '.$terpilih->kbk : 'KBK lain' }}">
                                            @foreach ($daftar as $d)
                                                <option value="{{ $d['id'] }}" @disabled($d[$f])>{{ $d['nama'] }} · {{ $d['homebase'] ? $d['beban'].'/'.$kuota : 'luar, '.$d['beban'] }}{{ $d[$f] ? ' — '.$d[$f] : '' }}</option>
                                            @endforeach
                                        </optgroup>
                                    @endif
                                @endforeach
                            </select>
                            @error($f)<p class="err">{{ $message }}</p>@enderror
                            <x-saran-dosen :saran="$saran[$f]" :prop="$f" :pilih="$this->{$f}" />
                        </div>
                    @endforeach
                    <div class="sm:col-span-2"><label class="label">Catatan untuk mahasiswa</label><textarea wire:model="catatan" rows="2" class="field" placeholder="Wajib bila meminta revisi atau menolak"></textarea>@error('catatan')<p class="err">{{ $message }}</p>@enderror</div>
                </div>
                <div class="flex flex-wrap gap-2 mt-3">
                    <button wire:click="putuskan('ditolak')" wire:confirm="Tolak pengajuan judul ini?" class="btn btn-danger">Tolak</button>
                    <button wire:click="putuskan('revisi')" class="btn btn-ghost">Minta revisi</button>
                    <button wire:click="setujui" class="btn sm:ml-auto"><x-ikon n="check" size="15" />Setujui & tetapkan PU/PP</button>
                </div>
            @elseif ($terpilih->catatan)
                <p class="mt-3 text-[13px] text-slate-600"><strong>Catatan:</strong> {{ $terpilih->catatan }}</p>
            @endif
        </div>
    @endif

    <div class="tbl-wrap" wire:loading.class="opacity-60" wire:target="status,cari">
        <table class="tbl tbl-r">
            <thead><tr><th>Mahasiswa & judul</th><th>KBK</th><th>Pembimbing</th><th>Status</th><th></th></tr></thead>
            <tbody>
            @forelse ($rows as $p)
                <tr wire:key="p{{ $p->id }}" @class(['bg-gold-50/40' => $pilihId === $p->id])>
                    <td class="td-utama max-w-[420px]"><div class="text-[12px] text-slate-500"><span class="font-semibold text-slate-700">{{ $p->mahasiswa->nama }}</span> · <span class="font-mono">{{ $p->mahasiswa->nim }}</span> · {{ $p->created_at->translatedFormat('j M') }}</div><div class="font-semibold text-slate-800 leading-snug line-clamp-2">{{ $p->judul }}</div>@if ($p->tawaran_judul_id)<span class="chip chip-info mt-0.5">Dari tawaran dosen</span>@endif</td>
                    <td data-label="KBK" class="text-slate-600 text-[12.5px]">{{ $p->kbk }}</td>
                    <td data-label="Pembimbing" class="td-lebar text-[12.5px]">
                        @if ($p->skripsi)
                            @foreach ($p->skripsi->pembimbingAktif as $pb)<div><span class="font-bold text-navy-600 uppercase text-[10.5px]">{{ $pb->peran }}</span> {{ $pb->dosen->nama }}</div>@endforeach
                        @elseif ($p->usulPu || $p->usulPp)
                            <div class="text-slate-400">Usulan:</div>
                            @if ($p->usulPu)<div><span class="font-bold text-slate-400 text-[10.5px]">PU</span> {{ $p->usulPu->nama }}</div>@endif
                            @if ($p->usulPp)<div><span class="font-bold text-slate-400 text-[10.5px]">PP</span> {{ $p->usulPp->nama }}</div>@endif
                        @else<span class="text-slate-300">-</span>@endif
                    </td>
                    <td data-label="Status"><x-status-chip :status="$p->status" /></td>
                    <td class="td-aksi"><div class="aksi"><button wire:click="pilih({{ $p->id }})" @class(['btn btn-sm', 'btn-ghost' => $p->status !== J::Diajukan])><x-ikon :n="$p->status === J::Diajukan ? 'clipboard' : 'eye'" size="14" />{{ $p->status === J::Diajukan ? 'Periksa' : 'Lihat' }}</button></div></td>
                </tr>
            @empty
                <tr><td colspan="5"><x-kosong ikon="send" judul="Tidak ada pengajuan" pesan="Pengajuan judul mahasiswa akan muncul di sini." /></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
