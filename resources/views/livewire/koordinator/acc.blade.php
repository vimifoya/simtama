<div class="flex flex-col gap-3">
    <div class="flex gap-1.5 overflow-x-auto -mx-4 px-4 md:mx-0 md:px-0 pb-0.5">
        @foreach (['menunggu' => 'Menunggu Anda · '.$jumlahSiap, 'proses' => 'Belum giliran Anda', 'selesai' => 'Selesai'] as $k => $v)
            <button wire:click="$set('tab', '{{ $k }}')" @class(['tab shrink-0', 'tab-on' => $tab === $k])>{{ $v }}</button>
        @endforeach
    </div>
    <div class="grid gap-3 lg:grid-cols-2">
        @forelse ($rows as $p)
            @php $s = $p->skripsi; $ks = $p->persetujuan->firstWhere('peran', $peranAkhir); @endphp
            <article class="card" wire:key="p{{ $p->id }}">
                <div class="flex items-start gap-2.5">
                    <div class="min-w-0 flex-1">
                        <div class="text-[12px] text-slate-500"><span class="font-semibold text-slate-700">{{ $s->mahasiswa->nama }}</span> · <span class="font-mono">{{ $s->mahasiswa->nim }}</span> · {{ $p->created_at->translatedFormat('j M') }}</div>
                        <div class="font-bold text-navy leading-snug mt-0.5">{{ $s->judul }}</div>
                        <div class="text-[11.5px] font-semibold text-navy-400 mt-0.5">{{ $p->aturan()['judul'] }}</div>
                    </div>
                    <span class="chip {{ \App\Models\PermohonanAcc::STATUS[$p->status][1] }}">{{ \App\Models\PermohonanAcc::STATUS[$p->status][0] }}</span>
                </div>
                @if ($p->perubahan())<x-isi-perubahan :p="$p" class="mt-2.5" />@endif
                @if ($p->jenis === 'ganti_judul' && $p->status === 'menunggu' && $peranAkhir === 'koord' && $ks?->status === 'menunggu')
                    <div class="flex flex-wrap items-center gap-1.5 mt-2">
                        <span class="text-[12px] text-slate-500">Log setelah ganti judul:</span>
                        @foreach (['baru' => 'Log baru', 'lama' => 'Ikuti log lama'] as $k => $v)
                            <button wire:click="aturLog({{ $p->id }}, '{{ $k }}')" @class(['tab !h-7 !text-[12px]', 'tab-on' => ($p->data['log'] ?? 'baru') === $k])>{{ $v }}</button>
                        @endforeach
                    </div>
                @endif
                <x-acc-status :p="$p" class="mt-3" />
                <div class="flex flex-wrap gap-2 mt-3 pt-3 border-t border-slate-100">
                    @if ($p->berkas)<a href="{{ route('berkas.show', $p->berkas) }}" class="btn btn-ghost btn-sm"><x-ikon n="file" size="14" />{{ $p->perubahan() ? 'Lampiran' : 'Naskah' }}</a>@endif
                    @if ($p->status === 'disetujui')<a href="{{ route('acc.pdf', $p) }}" target="_blank" class="btn btn-ghost btn-sm"><x-ikon n="download" size="14" />Lembar persetujuan</a>@endif
                    @if ($tab === 'menunggu' && $ks)
                        @if ($tolakId === $ks->id)
                            <div class="w-full animate-muncul"><textarea wire:model="catatan" rows="2" class="field" placeholder="Alasan dikembalikan"></textarea>@error('catatan')<p class="err">{{ $message }}</p>@enderror
                                <div class="flex gap-2 mt-2"><button wire:click="putuskan({{ $ks->id }}, false)" class="btn btn-danger btn-sm">Kembalikan</button><button wire:click="$set('tolakId', null)" class="btn btn-ghost btn-sm">Batal</button></div></div>
                        @else
                            <button wire:click="$set('tolakId', {{ $ks->id }})" class="btn btn-ghost btn-sm ml-auto">Perlu perbaikan</button>
                            <button wire:click="putuskan({{ $ks->id }}, true)" wire:confirm="Setujui sebagai {{ \App\Models\Persetujuan::PERAN[$peranAkhir] }}?" class="btn btn-sm"><x-ikon n="check" size="14" />{{ $peranAkhir === 'koord' ? 'ACC' : 'Setujui' }}</button>
                        @endif
                    @endif
                </div>
            </article>
        @empty
            <div class="card lg:col-span-2"><x-kosong ikon="check-circle" judul="Tidak ada permohonan" pesan="Permohonan muncul di sini saat giliran Anda menyetujui." /></div>
        @endforelse
    </div>
</div>
