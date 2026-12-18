@php use App\Enums\StatusJudul as J; @endphp
<div class="flex flex-col gap-3">
    <x-kepala>
        <div class="flex flex-wrap gap-2 w-full items-center">
            <div class="flex gap-1.5 overflow-x-auto -mx-4 px-4 sm:mx-0 sm:px-0 pb-0.5 max-w-full">
                @foreach (['diajukan' => 'Antrean', 'direview' => 'Direview', 'hasil_review' => 'Hasil review', 'revisi' => 'Revisi', 'disetujui' => 'Disetujui', 'ditolak' => 'Ditolak', '' => 'Semua'] as $k => $v)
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

            @php
                $pilihanDosen = function (string $f, string $peran) use ($dosen, $terpilih) {
                    return ['sesuai' => $dosen->filter(fn ($d) => $d['kbk'] === $terpilih->kbk), 'lain' => $dosen->filter(fn ($d) => $d['kbk'] !== $terpilih->kbk)];
                };
            @endphp

            @if ($terpilih->review->isNotEmpty())
                <div class="mt-4 pt-3 border-t border-slate-100">
                    <div class="text-[13px] font-bold text-navy mb-2 flex items-center gap-1.5"><x-ikon n="users" size="15" />Review calon pembimbing</div>
                    <div class="flex flex-col gap-2">
                        @foreach ($terpilih->review->sortByDesc('putaran')->groupBy('putaran') as $putaran => $daftar)
                            @foreach ($daftar as $r)
                                <div wire:key="rv{{ $r->id }}" @class(['rounded-lg ring-1 ring-inset px-3 py-2 text-[13px]', 'ring-slate-200' => $r->aktif, 'ring-slate-100 opacity-60' => ! $r->aktif])>
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <span class="font-semibold text-slate-800">{{ $r->dosen->nama_lengkap }}</span>
                                        <span class="chip chip-neutral">{{ \App\Models\ReviewJudul::PERAN[$r->peran_calon] }}</span>
                                        <span class="chip {{ $r->chip() }}">{{ $r->labelKeputusan() }}</span>
                                        @if ($terpilih->review->max('putaran') > 1)<span class="text-[11.5px] text-slate-400">kiriman ke-{{ $putaran }}</span>@endif
                                        @if (! $r->keputusan && $r->aktif)<span class="text-[11.5px] text-slate-400">tenggat {{ $r->tenggat?->translatedFormat('j M') }}</span>@endif
                                        @unless ($r->aktif)<span class="text-[11.5px] text-slate-400">diganti</span>@endunless
                                    </div>
                                    @if ($r->catatan)<p class="mt-1 text-slate-600 whitespace-pre-line">{{ $r->catatan }}</p>@endif
                                    @if ($r->berkas)<a href="{{ route('berkas.show', $r->berkas) }}" target="_blank" class="btn btn-ghost btn-sm mt-1"><x-ikon n="file" size="13" />Berkas coretan</a>@endif
                                    @if ($r->aktif && in_array($terpilih->status, [J::Direview, J::HasilReview], true) && (! $r->keputusan || $r->keputusan === 'tidak_bersedia'))
                                        <div class="flex flex-wrap gap-2 mt-2">
                                            <select wire:model="gantiDosen.{{ $r->id }}" class="field !w-auto max-w-full flex-1 min-w-[200px]">
                                                <option value="">Ganti dengan…</option>
                                                @foreach ($dosen as $d)
                                                    <option value="{{ $d['id'] }}" @disabled($d[$r->peran_calon] || $putaranIni->contains('dosen_id', $d['id']))>{{ $d['nama'] }} · {{ $d['teks'] }}{{ $d[$r->peran_calon] ? ' — '.$d[$r->peran_calon] : '' }}</option>
                                                @endforeach
                                            </select>
                                            <button wire:click="ganti({{ $r->id }})" class="btn btn-soft btn-sm"><x-ikon n="refresh" size="14" />Ganti reviewer</button>
                                        </div>
                                    @endif
                                </div>
                            @endforeach
                        @endforeach
                        @error('ganti')<p class="err">{{ $message }}</p>@enderror
                    </div>
                </div>
            @endif

            @if ($terpilih->status === J::Diajukan && $reviewerAktif)
                <div class="mt-4 pt-3 border-t border-slate-100">
                    <div class="text-[13px] font-bold text-navy mb-2 flex items-center gap-1.5"><x-ikon n="send" size="15" />Serahkan ke reviewer</div>
                    <div class="grid gap-3 sm:grid-cols-2">
                        @foreach (array_slice(['reviewerPu' => ['pu', 'Calon Pembimbing Utama'], 'reviewerPp' => ['pp', 'Calon Pembimbing Pendamping']], 0, $maksReviewer) as $f => [$peran, $label])
                            <div>
                                <label class="label">{{ $label }}@if ($peran === 'pp' && $maksReviewer > 1) <span class="text-slate-400 font-normal">(opsional)</span>@endif</label>
                                <select wire:model="{{ $f }}" class="field">
                                    <option value="">Pilih dosen</option>
                                    @foreach ($pilihanDosen($f, $peran) as $grup => $daftar)
                                        @if ($daftar->isNotEmpty())
                                            <optgroup label="{{ $grup === 'sesuai' ? 'KBK '.$terpilih->kbk : 'KBK lain' }}">
                                                @foreach ($daftar as $d)
                                                    <option value="{{ $d['id'] }}" @disabled($d[$peran])>{{ $d['nama'] }} · {{ $d['teks'] }}{{ $d[$peran] ? ' — '.$d[$peran] : '' }}</option>
                                                @endforeach
                                            </optgroup>
                                        @endif
                                    @endforeach
                                </select>
                                @error('reviewer_'.$peran)<p class="err">{{ $message }}</p>@enderror
                                <x-saran-dosen :saran="$saran[$peran]" :prop="$f" :pilih="$this->{$f}" />
                            </div>
                        @endforeach
                    </div>
                    <div class="flex flex-wrap gap-2 mt-3"><button wire:click="kirimReviewer" class="btn"><x-ikon n="send" size="15" />Kirim ke reviewer</button></div>
                    <details class="mt-3">
                        <summary class="text-[12.5px] font-semibold text-slate-500 cursor-pointer">Kembalikan tanpa review</summary>
                        <div class="mt-2"><textarea wire:model="catatan" rows="2" class="field" placeholder="Catatan untuk mahasiswa"></textarea>@error('catatan')<p class="err">{{ $message }}</p>@enderror</div>
                        <div class="flex flex-wrap gap-2 mt-2">
                            <button wire:click="putuskan('ditolak')" wire:confirm="Tolak pengajuan judul ini?" class="btn btn-danger btn-sm">Tolak</button>
                            <button wire:click="putuskan('revisi')" class="btn btn-ghost btn-sm" @disabled($hambatanRevisi)>Minta revisi</button>
                        </div>
                    </details>
                </div>
            @elseif ($terpilih->status === J::Direview && ! $bolehPutus)
                <p class="mt-3 text-[13px] text-slate-500">Menunggu keputusan reviewer. Anda bisa memutuskan sendiri bila review lewat tenggat.</p>
            @endif

            @if ($bolehPutus)
                <div class="mt-4 pt-3 border-t border-slate-100">
                    @if ($terpilih->status === J::Direview)<p class="text-[12.5px] text-rose-700 mb-2">Review lewat tenggat. Anda boleh mengganti reviewer atau memutuskan sekarang.</p>@endif
                    <div class="grid gap-3 sm:grid-cols-2">
                        @foreach (['pu' => 'Pembimbing Utama', 'pp' => 'Pembimbing Pendamping'] as $f => $label)
                            @php
                                $usul = $f === 'pu' ? $terpilih->usul_pu_id : $terpilih->usul_pp_id;
                                $dariReview = $putaranIni->where('keputusan', 'acc')->firstWhere('peran_calon', $f)?->dosen_id;
                            @endphp
                            <div>
                                <label class="label flex items-center gap-1.5">{{ $label }}
                                    @if ($dariReview && $dariReview === $this->{$f})<span class="chip chip-ok !text-[10px]">reviewer ACC</span>
                                    @elseif ($usul && $usul === $this->{$f})<span class="chip chip-navy !text-[10px]">usulan mahasiswa</span>@endif
                                </label>
                                <select wire:model.live="{{ $f }}" class="field">
                                    <option value="">Pilih dosen</option>
                                    @foreach ($pilihanDosen($f, $f) as $grup => $daftar)
                                        @if ($daftar->isNotEmpty())
                                            <optgroup label="{{ $grup === 'sesuai' ? 'KBK '.$terpilih->kbk : 'KBK lain' }}">
                                                @foreach ($daftar as $d)
                                                    <option value="{{ $d['id'] }}" @disabled($d[$f])>{{ $d['nama'] }} · {{ $d['teks'] }}{{ $d[$f] ? ' — '.$d[$f] : '' }}</option>
                                                @endforeach
                                            </optgroup>
                                        @endif
                                    @endforeach
                                </select>
                                @error($f)<p class="err">{{ $message }}</p>@enderror
                                <x-saran-dosen :saran="$saran[$f]" :prop="$f" :pilih="$this->{$f}" />
                            </div>
                        @endforeach
                        <div class="sm:col-span-2"><label class="label">Catatan untuk mahasiswa</label><textarea wire:model="catatan" rows="3" class="field" placeholder="Wajib bila meminta revisi atau menolak"></textarea>@error('catatan')<p class="err">{{ $message }}</p>@enderror</div>
                    </div>
                    <div class="flex flex-wrap gap-2 mt-3">
                        <button wire:click="putuskan('ditolak')" wire:confirm="Tolak pengajuan judul ini?" class="btn btn-danger">Tolak</button>
                        <button wire:click="putuskan('revisi')" class="btn btn-ghost" @disabled($hambatanRevisi) title="{{ $hambatanRevisi }}">Teruskan revisi</button>
                        <button wire:click="setujui" class="btn sm:ml-auto"><x-ikon n="check" size="15" />Setujui & tetapkan PU/PP</button>
                    </div>
                    @if ($hambatanRevisi)<p class="text-[12px] text-slate-500 mt-1.5">{{ $hambatanRevisi }}</p>@endif
                </div>
            @endif

            @if (! in_array($terpilih->status, J::berjalan(), true) && $terpilih->catatan)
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
                        @elseif ($p->reviewAktif->isNotEmpty() && in_array($p->status, [J::Direview, J::HasilReview], true))
                            <div class="text-slate-400">Reviewer:</div>
                            @foreach ($p->reviewAktif as $r)<div><span class="font-bold text-slate-400 text-[10.5px] uppercase">{{ $r->peran_calon }}</span> {{ $r->dosen->nama }} <span class="chip {{ $r->chip() }} !text-[10px] !py-0">{{ $r->keputusan ? \Illuminate\Support\Str::before($r->labelKeputusan(), ',') : ($r->lewatTenggat() ? 'lewat' : 'menunggu') }}</span></div>@endforeach
                        @elseif ($p->usulPu || $p->usulPp)
                            <div class="text-slate-400">Usulan:</div>
                            @if ($p->usulPu)<div><span class="font-bold text-slate-400 text-[10.5px]">PU</span> {{ $p->usulPu->nama }}</div>@endif
                            @if ($p->usulPp)<div><span class="font-bold text-slate-400 text-[10.5px]">PP</span> {{ $p->usulPp->nama }}</div>@endif
                        @else<span class="text-slate-300">-</span>@endif
                    </td>
                    <td data-label="Status"><x-status-chip :status="$p->status" /></td>
                    <td class="td-aksi"><div class="aksi">@php $perlu = in_array($p->status, [J::Diajukan, J::HasilReview], true); @endphp<button wire:click="pilih({{ $p->id }})" @class(['btn btn-sm', 'btn-ghost' => ! $perlu])><x-ikon :n="$perlu ? 'clipboard' : 'eye'" size="14" />{{ $perlu ? 'Periksa' : 'Lihat' }}</button></div></td>
                </tr>
            @empty
                <tr><td colspan="5"><x-kosong ikon="send" judul="Tidak ada pengajuan" pesan="Pengajuan judul mahasiswa akan muncul di sini." /></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
