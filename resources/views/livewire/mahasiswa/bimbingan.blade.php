@php
    use App\Enums\FaseBimbingan as F;
    $persen = min(100, $min ? round($disetujui / $min * 100) : 100);
    $keliling = 2 * M_PI * 26;
@endphp
<div class="grid gap-4 xl:grid-cols-[minmax(0,1.65fr)_minmax(0,1fr)] items-start">
    <div class="flex flex-col gap-4 min-w-0">
        {{-- Ringkasan --}}
        <section class="card">
            <div class="flex items-center gap-4">
                <div class="relative w-[68px] h-[68px] shrink-0">
                    <svg viewBox="0 0 64 64" class="w-full h-full -rotate-90" aria-hidden="true">
                        <circle cx="32" cy="32" r="26" fill="none" stroke-width="7" class="stroke-slate-100" />
                        <circle cx="32" cy="32" r="26" fill="none" stroke-width="7" stroke-linecap="round" class="{{ $disetujui >= $min ? 'stroke-emerald-500' : 'stroke-gold' }} transition-all duration-700"
                                stroke-dasharray="{{ $keliling }}" stroke-dashoffset="{{ $keliling * (1 - $persen / 100) }}" />
                    </svg>
                    <span class="absolute inset-0 flex flex-col items-center justify-center leading-none"><span class="text-[18px] font-extrabold text-navy tabular-nums">{{ $disetujui }}</span><span class="text-[10px] text-slate-400 font-semibold">/{{ $min }}</span></span>
                </div>
                <div class="min-w-0 flex-1">
                    <div class="card-title">Log bimbingan {{ strtolower($faseLihat->label()) }}</div>
                    <div class="card-sub">{{ $disetujui >= $min ? 'Jumlah minimal sudah terpenuhi.' : 'Disetujui pembimbing. Perlu '.($min - $disetujui).' lagi.' }}</div>
                    <div class="flex flex-wrap gap-1 mt-1.5">
                        @foreach ($s->pembimbingAktif as $pb)
                            <span class="chip {{ $pb->peran === 'pu' ? 'chip-navy' : 'chip-neutral' }}">{{ strtoupper($pb->peran) }} · {{ $pb->dosen->nama }} · {{ $perDosen[$pb->dosen_id] ?? 0 }}</span>
                        @endforeach
                        @if ($faseLihat === F::Proposal && ($draf = $s->pengajuanJudul?->proposal))
                            <a href="{{ route('berkas.show', $draf) }}" target="_blank" class="chip chip-info hover:ring-sky-300"><x-ikon n="file" size="12" />Draf proposal awal</a>
                        @endif
                    </div>
                </div>
                @if ($faseLihat === $faseAktif && ! $form)
                    <button wire:click="baru" class="btn btn-gold hidden sm:inline-flex"><x-ikon n="plus" size="16" />Catat</button>
                @endif
            </div>
            @if ($faseLihat === $faseAktif && ! $form)
                <button wire:click="baru" class="btn btn-gold w-full mt-3 sm:hidden"><x-ikon n="plus" size="16" />Catat bimbingan</button>
            @endif
            <div class="flex gap-1.5 overflow-x-auto mt-3 pt-3 border-t border-slate-100 -mx-1 px-1">
                @foreach (F::cases() as $f)
                    @continue($f === F::Artikel && $s->jalur->value === 'reguler' || $f === F::Hasil && $s->jalur->value === 'publikasi')
                    <button wire:click="$set('fase', '{{ $f->value }}')" @class(['tab shrink-0 !h-7 !text-[12px]', 'tab-on' => $faseLihat === $f])>{{ $f->label() }}@if ($f === $faseAktif)<span class="ml-1 w-1.5 h-1.5 rounded-full bg-gold"></span>@endif</button>
                @endforeach
            </div>
        </section>

        @if ($form)
            <x-form-panel wire:submit="simpan" judul="Catat bimbingan" ikon="book">
                <div class="grid gap-3 grid-cols-2">
                    <div class="col-span-2 sm:col-span-1"><span class="label">Bimbingan dengan</span>
                        <div class="flex gap-1.5">
                            @foreach ($s->pembimbingAktif as $pb)
                                <label class="pilihan flex-1 min-w-0"><input type="radio" wire:model="dosenId" value="{{ $pb->dosen_id }}" class="text-navy focus:ring-navy-600"><span class="truncate"><strong>{{ strtoupper($pb->peran) }}</strong> {{ $pb->dosen->nama }}</span></label>
                            @endforeach
                        </div>@error('dosenId')<p class="err">{{ $message }}</p>@enderror</div>
                    <div class="col-span-2 sm:col-span-1"><label class="label">Tanggal bimbingan</label><input wire:model="tanggal" type="date" max="{{ today()->toDateString() }}" class="field">@error('tanggal')<p class="err">{{ $message }}</p>@enderror</div>
                    <div class="col-span-2"><label class="label">Topik</label><input wire:model="topik" class="field" placeholder="mis. Revisi Bab 2 tinjauan pustaka">@error('topik')<p class="err">{{ $message }}</p>@enderror</div>
                    <div class="col-span-2"><label class="label">Uraian & hasil bimbingan (opsional)</label><textarea wire:model="uraian" rows="3" class="field" placeholder="Apa yang dibahas, masukan pembimbing, rencana berikutnya"></textarea></div>
                    <div class="col-span-2">
                        <label class="flex items-center gap-3 rounded-xl border-2 border-dashed border-slate-300 bg-slate-50 px-3 py-2.5 cursor-pointer hover:border-navy-300 hover:bg-navy-50/40">
                            <span class="w-8 h-8 rounded-lg bg-white ring-1 ring-slate-200 text-navy-300 flex items-center justify-center"><x-ikon n="upload" size="16" /></span>
                            <span class="min-w-0"><span class="block text-[13px] font-semibold text-navy truncate">{{ $berkas ? $berkas->getClientOriginalName() : 'Lampiran (opsional)' }}</span><span class="block text-[11.5px] text-slate-400">Draf, PPT, atau foto coretan · maks {{ $maksMb }} MB</span></span>
                            <input type="file" wire:model="berkas" class="sr-only">
                        </label>@error('berkas')<p class="err">{{ $message }}</p>@enderror
                    </div>
                </div>
                <div class="flex gap-2 mt-4 pt-3 border-t border-slate-100">
                    <button class="btn" wire:loading.attr="disabled" wire:target="berkas,simpan"><x-ikon n="send" size="15" />Kirim ke pembimbing</button>
                    <button type="button" wire:click="$set('form', false)" class="btn btn-ghost">Batal</button>
                </div>
            </x-form-panel>
        @endif

        <section class="flex flex-col gap-2">
            @forelse ($logs as $i => $log)
                @php [$lbl, $chip] = \App\Models\BimbinganLog::STATUS[$log->status]; @endphp
                <article class="card !py-3 flex gap-3" wire:key="l{{ $log->id }}">
                    <div class="flex flex-col items-center w-11 shrink-0 text-center">
                        <span class="text-[18px] font-extrabold text-navy leading-none tabular-nums">{{ $log->tanggal->format('d') }}</span>
                        <span class="text-[10.5px] font-bold uppercase text-slate-400">{{ $log->tanggal->translatedFormat('M y') }}</span>
                    </div>
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-1.5">
                            <span class="font-semibold text-slate-800 text-[13.5px] leading-snug">{{ $log->topik }}</span>
                            <span class="chip {{ $chip }}">{{ $lbl }}</span>
                        </div>
                        <div class="text-[11.5px] text-slate-500 mt-0.5">{{ strtoupper($s->peranDosen($log->dosen) ?? '') }} {{ $log->dosen->nama }}@if ($log->berkas) · <a href="{{ route('berkas.show', $log->berkas) }}" class="text-navy-600 hover:underline">{{ \Illuminate\Support\Str::limit($log->berkas->nama_asli, 28) }}</a>@endif</div>
                        @if ($log->uraian)<p class="text-[12.5px] text-slate-600 mt-1 line-clamp-3">{{ $log->uraian }}</p>@endif
                        @if ($log->tanggapan)<p class="text-[12.5px] mt-1.5 rounded-md bg-navy-50/70 px-2.5 py-1.5 text-navy-700"><strong>Tanggapan:</strong> {{ $log->tanggapan }}</p>@endif
                    </div>
                    @if ($log->status === 'menunggu')
                        <button wire:click="hapus({{ $log->id }})" wire:confirm="Batalkan log ini?" class="btn btn-ghost btn-icon self-start" title="Batalkan"><x-ikon n="trash" size="14" /></button>
                    @endif
                </article>
            @empty
                <div class="card"><x-kosong ikon="book" judul="Belum ada log {{ strtolower($faseLihat->label()) }}" pesan="Catat setiap bimbingan dengan PU atau PP. Log yang disetujui menggantikan tanda tangan kartu bimbingan." class="!py-5" /></div>
            @endforelse
        </section>
    </div>

    <div class="flex flex-col gap-4 min-w-0">
        <section class="card">
            <div class="card-head !mb-2.5">
                <span class="card-ikon"><x-ikon n="check-circle" size="16" /></span>
                <div class="min-w-0 flex-1"><div class="card-title">{{ $aturanAcc['judul'] }}</div><div class="card-sub">{{ $aturanAcc['akhir'] ? 'PU, PP, lalu '.\App\Models\Persetujuan::PERAN[$aturanAcc['akhir']] : 'Disetujui PU dan PP' }}</div></div>
                @if ($acc)<span class="chip {{ \App\Models\PermohonanAcc::STATUS[$acc->status][1] }}">{{ \App\Models\PermohonanAcc::STATUS[$acc->status][0] }}</span>@endif
            </div>
            @if ($acc)
                <x-acc-status :p="$acc" />
                <div class="flex flex-wrap gap-2 mt-3">
                    @if ($acc->berkas)<a href="{{ route('berkas.show', $acc->berkas) }}" class="btn btn-ghost btn-sm"><x-ikon n="file" size="14" />Naskah</a>@endif
                    @if ($acc->status === 'disetujui')<a href="{{ route('acc.pdf', $acc) }}" target="_blank" class="btn btn-gold btn-sm ml-auto"><x-ikon n="download" size="14" />Lembar ber-QR</a>@endif
                </div>
            @endif

            @if (! $hambatanAcc)
                @if ($formAcc)
                    <form wire:submit="ajukanAcc" class="mt-3 pt-3 border-t border-slate-100 animate-muncul">
                        <label class="flex items-center gap-3 rounded-xl border-2 border-dashed border-slate-300 bg-slate-50 px-3 py-2.5 cursor-pointer hover:border-navy-300">
                            <span class="w-8 h-8 rounded-lg bg-white ring-1 ring-slate-200 text-navy-300 flex items-center justify-center"><x-ikon n="upload" size="16" /></span>
                            <span class="min-w-0"><span class="block text-[13px] font-semibold text-navy truncate">{{ $naskah ? $naskah->getClientOriginalName() : $aturanAcc['naskah'].' (PDF)' }}</span><span class="block text-[11.5px] text-slate-400">maks {{ $maksAcc }} MB</span></span>
                            <input type="file" wire:model="naskah" accept="application/pdf" class="sr-only">
                        </label>@error('naskah')<p class="err">{{ $message }}</p>@enderror
                        <input wire:model="catatanAcc" class="field mt-2" placeholder="Catatan untuk pembimbing (opsional)">
                        @error('acc')<p class="err">{{ $message }}</p>@enderror
                        <div class="flex gap-2 mt-2"><button class="btn btn-sm" wire:loading.attr="disabled" wire:target="naskah,ajukanAcc"><x-ikon n="send" size="14" />Kirim permohonan</button><button type="button" wire:click="$set('formAcc', false)" class="btn btn-ghost btn-sm">Batal</button></div>
                    </form>
                @else
                    <button wire:click="$set('formAcc', true)" class="btn btn-gold w-full mt-3"><x-ikon n="send" size="15" />{{ $acc?->status === 'ditolak' ? 'Ajukan ulang' : 'Minta '.lcfirst($aturanAcc['judul']) }}</button>
                @endif
            @elseif (! $acc || $acc->status === 'ditolak')
                <ul class="mt-3 pt-3 border-t border-slate-100 space-y-1">
                    @foreach ($hambatanAcc as $h)<li class="text-[12.5px] text-slate-600 flex gap-1.5"><x-ikon n="info" size="14" class="text-navy-300 mt-0.5" />{{ $h }}</li>@endforeach
                </ul>
            @endif
            @if ($riwayatAcc->isNotEmpty())
                <p class="text-[11.5px] text-slate-400 mt-3">{{ $riwayatAcc->count() }} permohonan sebelumnya dikembalikan.</p>
            @endif
        </section>

        <section class="card !py-3">
            <p class="text-[12.5px] text-slate-600 leading-snug flex gap-2"><x-ikon n="info" size="15" class="text-navy-300 mt-0.5" />Log disetujui di sistem menggantikan tanda tangan di kartu bimbingan. Minimal {{ $min }} log per tahap (gabungan PU dan PP).</p>
        </section>
    </div>
</div>
