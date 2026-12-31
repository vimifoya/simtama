<div class="flex flex-col gap-3">
    <x-kepala sub="Lengkapi riwayat skripsi yang sudah berjalan sebelum SIMTAMA. Isian bisa disimpan sebagai draf." />

    <section class="card">
        <div class="flex flex-wrap items-center gap-2">
            <span class="chip {{ $r->statusChip() }}"><span class="dot"></span>{{ $r->status === 'dikirim' ? 'Menunggu verifikasi riwayat' : $r->statusLabel() }}</span>
            @if ($r->status === 'sah')
                <span class="muted text-[12.5px]">oleh {{ $r->verifikator?->name ?? '–' }}, {{ $r->diverifikasi_at?->translatedFormat('j M Y') }}</span>
                <a href="{{ route('mahasiswa.skripsi') }}" wire:navigate class="btn btn-gold btn-sm ml-auto"><x-ikon n="book" size="14" />Ke skripsi saya</a>
            @elseif ($r->status === 'dikirim')
                <span class="muted text-[12.5px]">dikirim {{ $r->dikirim_at?->translatedFormat('j M Y H.i') }} · belum bisa mendaftar ujian sampai diverifikasi</span>
            @endif
        </div>
        @if ($r->status === 'ditolak' && $r->catatan)
            <div class="mt-3 rounded-lg bg-rose-50 ring-1 ring-inset ring-rose-200 px-3 py-2 text-[13px] text-rose-800 flex gap-2"><x-ikon n="alert" size="15" class="mt-0.5 shrink-0" /><span><b>Catatan verifikator:</b> {{ $r->catatan }}</span></div>
        @endif
        @if ($bisaUbah)
            <ol class="mt-3 grid grid-cols-4 gap-1.5">
                @foreach ($langkahLabel as $n => $l)
                    <li>
                        <button type="button" wire:click="ke({{ $n }})" @disabled($n > $r->langkah) @class([
                            'w-full rounded-lg px-2 py-1.5 text-left text-[12px] ring-1 ring-inset',
                            'bg-navy text-white ring-navy' => $langkah === $n,
                            'bg-white text-navy ring-slate-200 hover:bg-navy-50' => $langkah !== $n && $n <= $r->langkah,
                            'bg-slate-50 text-slate-400 ring-slate-100 cursor-not-allowed' => $n > $r->langkah,
                        ])><span class="font-bold">{{ $n }}</span> <span class="hidden sm:inline">{{ $l }}</span></button>
                    </li>
                @endforeach
            </ol>
        @endif
    </section>

    @if ($bisaUbah && $langkah < 5)
        <form wire:submit="lanjut" class="card">
            <div class="card-title mb-3">{{ $langkah }}. {{ $langkahLabel[$langkah] }}</div>
            @include('livewire.transisi.langkah-'.$langkah)
            <div class="flex flex-wrap gap-2 mt-4 pt-3 border-t border-slate-100">
                @if ($langkah > 2)<button type="button" wire:click="kembali" class="btn btn-ghost"><x-ikon n="arrow-left" size="15" />Kembali</button>@endif
                <button type="button" wire:click="simpanDraf" class="btn btn-ghost" wire:loading.attr="disabled">Simpan draf</button>
                <button class="btn ml-auto" wire:loading.attr="disabled">Lanjut <x-ikon n="arrow-right" size="15" /></button>
            </div>
        </form>
    @else
        <section class="card">
            <div class="card-title mb-3">{{ $bisaUbah ? '5. Ringkasan' : 'Riwayat yang dikirim' }}</div>
            @include('livewire.transisi.ringkasan')
            @if ($bisaUbah)
                @if ($galat)
                    <div class="mt-3 rounded-lg bg-amber-50 ring-1 ring-inset ring-amber-200 px-3 py-2 text-[13px] text-amber-800">
                        <b>Masih ada yang belum lengkap:</b>
                        <ul class="list-disc ml-5">@foreach (array_slice($galat, 0, 6) as $p)<li>{{ $p[0] }}</li>@endforeach</ul>
                    </div>
                @endif
                <label class="mt-3 flex gap-2 items-start rounded-lg bg-gold-50/60 ring-1 ring-inset ring-gold/30 px-3 py-2.5 text-[13px] text-slate-700 cursor-pointer">
                    <input type="checkbox" wire:model="pernyataan" class="cek mt-0.5">
                    <span>Saya menyatakan data dan berkas yang saya isi <strong>benar</strong> dan sesuai arsip prodi.</span>
                </label>
                @error('pernyataan')<p class="err">{{ $message }}</p>@enderror
                @error('kirim')<p class="err">{{ $message }}</p>@enderror
                <div class="flex gap-2 mt-4 pt-3 border-t border-slate-100">
                    <button type="button" wire:click="kembali" class="btn btn-ghost"><x-ikon n="arrow-left" size="15" />Kembali</button>
                    <button type="button" wire:click="kirim" class="btn btn-gold ml-auto" @disabled($galat)><x-ikon n="send" size="15" />Kirim untuk verifikasi</button>
                </div>
            @endif
        </section>
    @endif
</div>
