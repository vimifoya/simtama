{{-- Administrasi akhir & kelulusan (dipakai di halaman Seminar & sidang mahasiswa). --}}
@php
    $lulus = $s->tahap === \App\Enums\TahapSkripsi::Lulus;
    $status = $s->akhir_status;
    $bisaKirim = ! $lulus && in_array($status, [null, 'diajukan', 'perbaikan'], true);
@endphp
<section @class(['card', 'border-t-[3px] border-gold' => $lulus])>
    <div class="card-head">
        <span class="card-ikon"><x-ikon n="graduation" size="16" /></span>
        <div class="min-w-0 flex-1">
            <div class="card-title">{{ $lulus ? 'Lulus skripsi' : 'Administrasi akhir' }}</div>
            <div class="card-sub">{{ $lulus ? 'Disahkan '.$s->tgl_lulus->translatedFormat('j F Y').'.' : 'Unggah berkas akhir; staf prodi memeriksa lalu mengesahkan kelulusan.' }}</div>
        </div>
        @if ($lulus)
            <span class="chip chip-ok">Lulus</span>
        @elseif ($status)
            <span class="chip {{ ['diajukan' => 'chip-warn', 'perbaikan' => 'chip-bad', 'valid' => 'chip-ok'][$status] }}">{{ ['diajukan' => 'Diperiksa staf', 'perbaikan' => 'Perlu perbaikan', 'valid' => 'Valid, menunggu pengesahan'][$status] }}</span>
        @endif
    </div>

    {{-- Rincian nilai akhir --}}
    @if ($rincian)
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
                    <tr><td class="px-3 py-2 font-semibold">Nilai akhir{{ $lulus ? '' : ' (perkiraan)' }}</td><td class="px-2 py-2 text-right"><span class="chip bg-gold text-navy">{{ $rincian['huruf'] ?? '—' }}</span></td><td class="px-3 py-2 text-right text-[15px] font-extrabold tabular-nums">{{ $rincian['total'] !== null ? number_format($rincian['total'], 2, ',', '.') : '—' }}</td></tr>
                </tfoot>
            </table>
        </div>
    @endif

    @if ($lulus)
        <div class="flex justify-end mt-3"><a href="{{ route('kelulusan.pdf', $s) }}" target="_blank" class="btn btn-gold btn-sm"><x-ikon n="download" size="14" />Lembar nilai ber-QR</a></div>
    @else
        {{-- Status berkas --}}
        @if ($berkasAkhir->isNotEmpty() && ! $formAkhir)
            <ul class="mt-3 divide-y divide-slate-100 rounded-lg ring-1 ring-inset ring-slate-200">
                @foreach ($syaratAkhir as $p)
                    @php $b = $berkasAkhir[$p->id] ?? null; @endphp
                    <li class="px-3 py-1.5 flex items-center gap-2 text-[12.5px]">
                        <span class="flex-1 min-w-0 truncate">{{ $p->nama }}@if ($b?->status === 'ditolak')<span class="block text-rose-700 text-[12px] whitespace-normal">{{ $b->catatan }}</span>@endif</span>
                        @if ($b?->berkas)<a href="{{ route('berkas.show', [$b->berkas, 'lihat' => 1]) }}" class="link shrink-0">lihat</a>@endif
                        @if ($b)<span class="chip {{ \App\Models\UjianBerkas::STATUS[$b->status][1] }} shrink-0">{{ \App\Models\UjianBerkas::STATUS[$b->status][0] }}</span>@else<span class="chip chip-neutral shrink-0">belum</span>@endif
                    </li>
                @endforeach
            </ul>
        @endif

        @if ($formAkhir)
            <form wire:submit="kirimAkhir" class="mt-3 animate-muncul">
                <ul class="divide-y divide-slate-100 -mx-1">
                    @foreach ($syaratAkhir as $p)
                        @php $b = $berkasAkhir[$p->id] ?? null; @endphp
                        <li wire:key="a{{ $p->id }}" class="px-1 py-2 flex flex-wrap items-center gap-x-3 gap-y-1.5">
                            <div class="min-w-0 flex-1 basis-[220px]">
                                <div class="text-[13px] font-semibold text-slate-800 flex flex-wrap items-center gap-1.5">{{ $p->nama }}
                                    @unless ($p->wajib)<span class="chip chip-neutral">opsional</span>@endunless
                                    @if ($p->ttd_basah)<span class="chip chip-warn">TTD basah</span>@endif</div>
                                <div class="text-[11.5px] text-slate-400">{{ strtoupper(str_replace(',', ', ', $p->tipe)) }} · maks {{ $p->maks_mb ?: pengaturan('penyimpanan.maks_mb') }} MB{{ $p->keterangan ? ' · '.$p->keterangan : '' }}
                                    @if ($p->template)· <a href="{{ route('berkas.show', $p->template) }}" class="link">unduh templat</a>@endif</div>
                                @error('akhir.'.$p->id)<p class="err">{{ $message }}</p>@enderror
                            </div>
                            @if ($b?->status === 'valid')
                                <span class="text-[12px] text-emerald-700 flex items-center gap-1"><x-ikon n="check-circle" size="14" />Sudah valid</span>
                            @else
                                <label class="btn btn-ghost btn-sm cursor-pointer max-w-full">
                                    <x-ikon n="upload" size="14" wire:loading.class="animate-pulse" wire:target="akhir.{{ $p->id }}" />
                                    <span class="truncate max-w-[170px]">{{ isset($akhir[$p->id]) && $akhir[$p->id] ? $akhir[$p->id]->getClientOriginalName() : ($b ? 'Ganti berkas' : 'Pilih berkas') }}</span>
                                    <input type="file" wire:model="akhir.{{ $p->id }}" class="sr-only" accept="{{ collect($p->ekstensi())->map(fn ($e) => '.'.$e)->implode(',') }}">
                                </label>
                            @endif
                        </li>
                    @endforeach
                </ul>
                <div class="mt-2">
                    <label class="label">Abstrak skripsi</label>
                    <textarea wire:model="abstrak" rows="5" class="field" placeholder="Tampil di arsip skripsi prodi bersama judul dan pembimbing."></textarea>
                    @error('abstrak')<p class="err">{{ $message }}</p>@enderror
                </div>
                <div class="flex gap-2 mt-3 pt-3 border-t border-slate-100">
                    <button class="btn" wire:loading.attr="disabled" wire:target="akhir,kirimAkhir"><x-ikon n="send" size="15" />Kirim ke staf prodi</button>
                    <button type="button" wire:click="$set('formAkhir', false)" class="btn btn-ghost">Batal</button>
                </div>
            </form>
        @elseif ($bisaKirim)
            <button wire:click="$set('formAkhir', true)" class="btn btn-gold w-full mt-3"><x-ikon n="upload" size="15" />{{ $status === 'perbaikan' ? 'Perbaiki berkas akhir' : ($status ? 'Ubah berkas akhir' : 'Unggah berkas administrasi akhir') }}</button>
        @endif
    @endif
</section>
