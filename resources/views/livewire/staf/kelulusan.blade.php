<div class="flex flex-col gap-3">
    <div class="flex gap-1.5 overflow-x-auto -mx-4 px-4 md:mx-0 md:px-0 pb-0.5">
        @foreach (['periksa' => 'Perlu diperiksa · '.$jumlah['periksa'], 'siap' => 'Siap disahkan · '.$jumlah['siap'], 'belum' => 'Belum/perbaikan', 'lulus' => 'Sudah lulus'] as $k => $v)
            <button wire:click="$set('tab', '{{ $k }}')" @class(['tab shrink-0', 'tab-on' => $tab === $k])>{{ $v }}</button>
        @endforeach
    </div>

    <div class="grid gap-3 xl:grid-cols-[minmax(0,1fr)_minmax(0,1.15fr)] items-start">
        <div class="card !p-0 overflow-hidden divide-y divide-slate-100">
            @forelse ($rows as $s)
                <button wire:click="pilih({{ $s->id }})" wire:key="s{{ $s->id }}" @class(['w-full text-left px-4 py-2.5 flex items-center gap-3 hover:bg-slate-50 transition', '!bg-navy-50/60' => $pilihId === $s->id])>
                    <span class="w-9 h-9 rounded-lg bg-navy text-gold flex items-center justify-center shrink-0"><x-ikon n="graduation" size="17" /></span>
                    <span class="min-w-0 flex-1">
                        <span class="block text-[13px] font-semibold text-slate-800 truncate">{{ $s->mahasiswa->nama }} <span class="font-mono text-[11.5px] text-slate-400">{{ $s->mahasiswa->nim }}</span></span>
                        <span class="block text-[12px] text-slate-500 truncate">{{ $s->judul }}</span>
                    </span>
                    @if ($s->tahap === \App\Enums\TahapSkripsi::Lulus)
                        <span class="text-right shrink-0"><span class="block font-extrabold text-navy tabular-nums">{{ $s->nilai_huruf }}</span><span class="block text-[11px] text-slate-400">{{ $s->tgl_lulus->translatedFormat('j M Y') }}</span></span>
                    @else
                        <span class="text-[11px] text-slate-400 shrink-0">{{ $s->akhir_diajukan_at?->translatedFormat('j M') }}</span>
                    @endif
                </button>
            @empty
                <x-kosong ikon="graduation" judul="Tidak ada mahasiswa" pesan="Mahasiswa muncul di sini setelah revisi sidang disetujui PU &amp; PP." class="!py-8" />
            @endforelse
        </div>

        @if ($terpilih)
            @php $lulus = $terpilih->tahap === \App\Enums\TahapSkripsi::Lulus; $m = $terpilih->mahasiswa; @endphp
            <section class="card xl:sticky xl:top-4 animate-muncul" wire:key="d{{ $terpilih->id }}">
                <div class="flex items-start gap-3 mb-3">
                    <div class="min-w-0 flex-1">
                        <h2 class="card-title">{{ $m->nama }} <span class="font-mono text-[12px] text-slate-400">{{ $m->nim }}</span></h2>
                        <p class="card-sub line-clamp-2">{{ $terpilih->judul }}</p>
                        <p class="text-[11.5px] text-slate-400 mt-0.5">{{ $terpilih->jalur->label() }} · @foreach ($terpilih->pembimbingAktif as $pb){{ strtoupper($pb->peran) }} {{ $pb->dosen->nama }}@if (! $loop->last), @endif @endforeach</p>
                    </div>
                    <button type="button" wire:click="$set('pilihId', null)" class="btn btn-ghost btn-icon" aria-label="Tutup"><x-ikon n="x" size="16" /></button>
                </div>

                {{-- Rincian nilai --}}
                <div class="rounded-xl ring-1 ring-inset ring-slate-200 overflow-hidden">
                    <table class="w-full text-[12.5px]">
                        <tbody class="divide-y divide-slate-100">
                        @foreach ($rincian['komponen'] as $k)
                            <tr>
                                <td class="px-3 py-1.5"><span class="font-semibold text-slate-700">{{ $k['nama'] }}</span>@if ($k['ket'])<span class="text-slate-400"> · {{ $k['ket'] }}</span>@endif</td>
                                <td class="px-2 py-1.5 text-right tabular-nums text-slate-500 whitespace-nowrap">{{ $k['nilai'] !== null ? number_format($k['nilai'], 2, ',', '.') : '—' }} × {{ $k['bobot'] }}%</td>
                                <td class="px-3 py-1.5 text-right tabular-nums font-semibold text-navy w-16">{{ $k['kontribusi'] !== null ? number_format($k['kontribusi'], 2, ',', '.') : '—' }}</td>
                            </tr>
                        @endforeach
                        </tbody>
                        <tfoot class="bg-navy text-white">
                            <tr><td class="px-3 py-2 font-semibold">Nilai akhir</td><td class="px-2 py-2 text-right"><span class="chip bg-gold text-navy">{{ $rincian['huruf'] ?? '—' }}</span></td><td class="px-3 py-2 text-right text-[15px] font-extrabold tabular-nums">{{ $rincian['total'] !== null ? number_format($rincian['total'], 2, ',', '.') : '—' }}</td></tr>
                        </tfoot>
                    </table>
                </div>

                {{-- Berkas akhir --}}
                @php $ubah = $bolehUbah && $terpilih->akhir_status === 'diajukan'; $byP = $terpilih->berkasAkhir->keyBy('persyaratan_id'); @endphp
                <div class="eyebrow mt-4 mb-1.5">Berkas administrasi akhir</div>
                <ul class="divide-y divide-slate-100 rounded-lg ring-1 ring-slate-200">
                    @foreach ($syarat as $p)
                        @php $b = $byP[$p->id] ?? null; @endphp
                        <li wire:key="b{{ $p->id }}" class="px-3 py-1.5 flex flex-wrap items-center gap-x-3 gap-y-1" x-data="{ tolak: {{ $b?->status === 'ditolak' || ($b && $errors->has('catatan.'.$b->id)) ? 'true' : 'false' }} }">
                            <div class="min-w-0 flex-1 basis-[200px]">
                                <div class="text-[13px] font-semibold text-slate-800 flex flex-wrap items-center gap-1.5">{{ $p->nama }}
                                    @unless ($p->wajib)<span class="chip chip-neutral !py-0">opsional</span>@endunless
                                    @if ($p->ttd_basah)<span class="chip chip-warn !py-0">cek asli TTD basah</span>@endif</div>
                                @if ($b?->berkas)<a href="{{ route('berkas.show', [$b->berkas, 'lihat' => 1]) }}" class="text-[12px] link truncate inline-block max-w-full">{{ $b->berkas->nama_asli }} · {{ $b->berkas->ukuranTerbaca() }}</a>
                                @else<span class="text-[12px] text-slate-400">belum diunggah</span>@endif
                            </div>
                            @if ($b && $ubah)
                                <div class="flex items-center gap-1">
                                    <button wire:click="tandai({{ $b->id }}, 'valid')" x-on:click="tolak = false" @class(['btn btn-sm', 'btn-ghost' => $b->status !== 'valid', '!bg-emerald-600 !text-white' => $b->status === 'valid'])><x-ikon n="check" size="14" />Valid</button>
                                    <button type="button" x-on:click="tolak = true; $nextTick(() => $refs.c{{ $b->id }}.focus())" @class(['btn btn-sm', 'btn-ghost' => $b->status !== 'ditolak', '!bg-rose-600 !text-white' => $b->status === 'ditolak'])><x-ikon n="x" size="14" />Tolak</button>
                                </div>
                                <form x-show="tolak" x-cloak wire:submit="tandai({{ $b->id }}, 'ditolak')" class="w-full flex gap-1.5">
                                    <input x-ref="c{{ $b->id }}" wire:model="catatan.{{ $b->id }}" class="field !h-8" placeholder="Alasan penolakan untuk mahasiswa">
                                    <button class="btn btn-sm !bg-rose-600 shrink-0">Simpan</button>
                                </form>
                                @error('catatan.'.$b->id)<p class="err w-full">{{ $message }}</p>@enderror
                            @elseif ($b)
                                <span class="chip {{ \App\Models\UjianBerkas::STATUS[$b->status][1] }}">{{ \App\Models\UjianBerkas::STATUS[$b->status][0] }}</span>
                                @if ($b->status === 'ditolak')<p class="w-full text-[12px] text-rose-700">{{ $b->catatan }}</p>@endif
                            @endif
                        </li>
                    @endforeach
                </ul>

                @if ($ubah)
                    @php $sisa = $terpilih->berkasAkhir->where('status', 'menunggu')->count(); @endphp
                    @error('periksa')<p class="err mt-2">{{ $message }}</p>@enderror
                    <div class="flex flex-wrap items-center gap-2 mt-3 pt-3 border-t border-slate-100">
                        <span class="muted">{{ $sisa ? $sisa.' berkas belum diperiksa' : 'Semua berkas sudah diperiksa' }}</span>
                        @if ($sisa)<button wire:click="validSisa" class="btn btn-ghost btn-sm"><x-ikon n="check" size="14" />Tandai sisanya valid</button>@endif
                        <button wire:click="selesai" class="btn ml-auto" @disabled($sisa > 0)><x-ikon n="check-circle" size="15" />Selesai memeriksa</button>
                    </div>
                @elseif ($lulus)
                    <div class="flex flex-wrap items-center gap-2 mt-3 pt-3 border-t border-slate-100">
                        <span class="muted">Disahkan {{ $terpilih->disahkan_at?->translatedFormat('j M Y H:i') }}</span>
                        @if ($bolehUbah)
                            <label class="pilihan !h-8"><input type="checkbox" class="cek" wire:click="arsip" @checked($terpilih->arsip_publik)>Tampil di arsip publik</label>
                        @endif
                        <a href="{{ route('kelulusan.pdf', $terpilih) }}" target="_blank" class="btn btn-gold btn-sm ml-auto"><x-ikon n="download" size="14" />Lembar nilai</a>
                    </div>
                @elseif ($bolehUbah)
                    <div class="mt-3 pt-3 border-t border-slate-100">
                        @if ($hambatan)
                            <ul class="space-y-1">@foreach ($hambatan as $h)<li class="text-[12.5px] text-slate-600 flex gap-1.5"><x-ikon n="info" size="14" class="text-navy-300 mt-0.5" />{{ $h }}</li>@endforeach</ul>
                        @else
                            <form wire:submit="sahkan" class="flex flex-wrap items-end gap-2">
                                <div><label class="label">Tanggal lulus</label><input wire:model="tanggal" type="date" max="{{ today()->toDateString() }}" class="field !w-44">@error('tanggal')<p class="err">{{ $message }}</p>@enderror</div>
                                <button class="btn btn-gold ml-auto" wire:confirm="Sahkan kelulusan {{ $m->nama }} dengan nilai {{ $rincian['huruf'] }}? Status mahasiswa menjadi lulus."><x-ikon n="award" size="15" />Sahkan kelulusan</button>
                            </form>
                            @error('sahkan')<p class="err mt-1">{{ $message }}</p>@enderror
                        @endif
                    </div>
                @endif
            </section>
        @else
            <div class="card hidden xl:block"><x-kosong ikon="graduation" judul="Pilih mahasiswa" pesan="Rincian nilai akhir dan berkas administrasi akhir tampil di sini." class="!py-8" /></div>
        @endif
    </div>
</div>
